<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\StripeClient;

class StripeGateway
{
    public function configured(): bool
    {
        return filled(config('services.stripe.secret')) && filled(config('services.stripe.key'));
    }

    public function client(): StripeClient
    {
        $secret = config('services.stripe.secret');
        if (! filled($secret)) {
            throw ValidationException::withMessages(['payment_method' => 'Stripe is not configured yet. Add your Stripe test keys to the local .env file.']);
        }

        return new StripeClient($secret);
    }

    public function customerId(int $userId): string
    {
        $user = DB::table('users')->where('id', $userId)->first(['id', 'name', 'email', 'stripe_customer_id']);
        if ($user->stripe_customer_id) {
            return $user->stripe_customer_id;
        }

        $customer = $this->client()->customers->create([
            'name' => $user->name,
            'email' => $user->email,
            'metadata' => ['local_user_id' => (string) $userId],
        ], ['idempotency_key' => 'ais-customer-'.$userId]);
        DB::table('users')->where('id', $userId)->update(['stripe_customer_id' => $customer->id, 'updated_at' => now()]);

        return $customer->id;
    }

    public function createSetupIntent(int $userId): object
    {
        return $this->client()->setupIntents->create([
            'customer' => $this->customerId($userId),
            'usage' => 'on_session',
            'payment_method_types' => ['card'],
            'metadata' => ['local_user_id' => (string) $userId],
        ]);
    }

    public function saveSetupIntent(int $userId, string $setupIntentId): object
    {
        $client = $this->client();
        $intent = $client->setupIntents->retrieve($setupIntentId);
        $customerId = $this->customerId($userId);
        if ($intent->status !== 'succeeded' || $intent->customer !== $customerId || (string) ($intent->metadata->local_user_id ?? '') !== (string) $userId) {
            throw ValidationException::withMessages(['card' => 'Stripe could not verify this saved card. Please try again.']);
        }
        $paymentMethodId = is_string($intent->payment_method) ? $intent->payment_method : $intent->payment_method->id;
        $paymentMethod = $client->paymentMethods->retrieve($paymentMethodId);
        if ($paymentMethod->customer !== $customerId || $paymentMethod->type !== 'card' || ! $paymentMethod->card) {
            throw ValidationException::withMessages(['card' => 'The verified payment method is not a card for this account.']);
        }

        $hasDefault = DB::table('user_payment_methods')->where('user_id', $userId)->where('is_default', true)->exists();
        DB::table('user_payment_methods')->updateOrInsert(
            ['stripe_payment_method_id' => $paymentMethod->id],
            [
                'user_id' => $userId,
                'card_brand' => (string) $paymentMethod->card->brand,
                'card_last_four' => (string) $paymentMethod->card->last4,
                'card_exp_month' => (int) $paymentMethod->card->exp_month,
                'card_exp_year' => (int) $paymentMethod->card->exp_year,
                'is_default' => ! $hasDefault,
                'created_at' => now(), 'updated_at' => now(),
            ],
        );

        return DB::table('user_payment_methods')->where('stripe_payment_method_id', $paymentMethod->id)->first();
    }

    public function setDefaultPaymentMethod(int $userId, int $savedMethodId): void
    {
        $saved = DB::table('user_payment_methods')->where('id', $savedMethodId)->where('user_id', $userId)->first();
        abort_unless($saved, 404);
        $customerId = $this->customerId($userId);
        $method = $this->client()->paymentMethods->retrieve($saved->stripe_payment_method_id);
        if ($method->customer !== $customerId || $method->type !== 'card') {
            DB::table('user_payment_methods')->where('id', $savedMethodId)->delete();
            throw ValidationException::withMessages(['card' => 'That saved card is no longer available.']);
        }
        $this->client()->customers->update($customerId, ['invoice_settings' => ['default_payment_method' => $method->id]]);
        DB::transaction(function () use ($userId, $savedMethodId): void {
            DB::table('user_payment_methods')->where('user_id', $userId)->update(['is_default' => false, 'updated_at' => now()]);
            DB::table('user_payment_methods')->where('user_id', $userId)->where('id', $savedMethodId)->update(['is_default' => true, 'updated_at' => now()]);
        });
    }

    public function removePaymentMethod(int $userId, int $savedMethodId): void
    {
        $saved = DB::table('user_payment_methods')->where('id', $savedMethodId)->where('user_id', $userId)->first();
        abort_unless($saved, 404);
        $client = $this->client();
        try {
            $method = $client->paymentMethods->retrieve($saved->stripe_payment_method_id);
            if ($method->customer) {
                abort_unless($method->customer === $this->customerId($userId), 404);
                $client->paymentMethods->detach($method->id);
            }
        } catch (\Stripe\Exception\InvalidRequestException) {
            // Stripe already removed this method; clear the stale local reference below.
        }
        DB::transaction(function () use ($userId, $savedMethodId, $saved): void {
            DB::table('user_payment_methods')->where('id', $savedMethodId)->where('user_id', $userId)->delete();
            if ($saved->is_default) {
                $next = DB::table('user_payment_methods')->where('user_id', $userId)->orderByDesc('id')->first();
                if ($next) {
                    DB::table('user_payment_methods')->where('id', $next->id)->update(['is_default' => true, 'updated_at' => now()]);
                }
            }
        });
    }

    public function createPaymentIntent(int $userId, int $orderId, string $checkoutToken, int $amountCents, ?string $paymentMethodId): object
    {
        $params = [
            'amount' => $amountCents,
            'currency' => 'myr',
            'customer' => $this->customerId($userId),
            'payment_method_types' => ['card'],
            'metadata' => [
                'order_id' => (string) $orderId,
                'local_user_id' => (string) $userId,
                'checkout_token' => $checkoutToken,
            ],
        ];
        if ($paymentMethodId) {
            $params['payment_method'] = $paymentMethodId;
        }

        return $this->client()->paymentIntents->create($params, ['idempotency_key' => 'ais-order-'.$orderId]);
    }
}
