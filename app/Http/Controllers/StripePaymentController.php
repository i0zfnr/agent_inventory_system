<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\Services\StripeGateway;
use App\Services\AgentCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response;

class StripePaymentController extends Controller
{
    public function setupIntent(StripeGateway $stripe): JsonResponse
    {
        abort_unless($stripe->configured(), 503, 'Stripe test keys are not configured.');
        $intent = $stripe->createSetupIntent((int) auth()->id());

        return response()->json(['client_secret' => $intent->client_secret]);
    }

    public function saveCard(Request $request, StripeGateway $stripe): JsonResponse
    {
        abort_unless($stripe->configured(), 503, 'Stripe test keys are not configured.');
        $data = $request->validate(['setup_intent_id' => ['required', 'string', 'regex:/^seti_[A-Za-z0-9]+$/']]);
        $card = $stripe->saveSetupIntent((int) auth()->id(), $data['setup_intent_id']);

        return response()->json([
            'id' => $card->id,
            'brand' => ucfirst($card->card_brand),
            'last4' => $card->card_last_four,
            'exp_month' => $card->card_exp_month,
            'exp_year' => $card->card_exp_year,
        ]);
    }

    public function setDefaultCard(int $id, StripeGateway $stripe): \Illuminate\Http\RedirectResponse
    {
        abort_unless($stripe->configured(), 503, 'Saved card management is unavailable until Stripe is configured.');
        $stripe->setDefaultPaymentMethod((int) auth()->id(), $id);
        return back()->with('success', 'Default card updated.');
    }

    public function removeCard(int $id, StripeGateway $stripe): \Illuminate\Http\RedirectResponse
    {
        abort_unless($stripe->configured(), 503, 'Saved card management is unavailable until Stripe is configured.');
        $stripe->removePaymentMethod((int) auth()->id(), $id);
        return back()->with('success', 'Saved card removed.');
    }

    public function confirmPayment(Request $request, StripeGateway $stripe): JsonResponse
    {
        abort_unless($stripe->configured(), 503, 'Stripe test keys are not configured.');
        $data = $request->validate(['payment_intent_id' => ['required', 'string', 'regex:/^pi_[A-Za-z0-9]+$/']]);
        $intent = $stripe->client()->paymentIntents->retrieve($data['payment_intent_id']);
        abort_unless((string) ($intent->metadata->local_user_id ?? '') === (string) auth()->id(), 404);
        abort_unless($intent->status === 'succeeded', 422, 'Stripe has not confirmed this payment.');
        $this->confirmSuccessfulPayment($intent);

        return response()->json(['success' => true]);
    }

    public function webhook(Request $request): Response
    {
        $secret = config('services.stripe.webhook_secret');
        abort_unless(filled($secret), 503, 'Stripe webhook is not configured.');
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (\UnexpectedValueException|SignatureVerificationException) {
            return response('Invalid Stripe webhook signature.', 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            $this->confirmSuccessfulPayment($event->data->object);
        }

        return response('Webhook received.', 200);
    }

    private function confirmSuccessfulPayment(object $intent): void
    {
        $orderId = (int) ($intent->metadata->order_id ?? 0);
        $payment = DB::table('payments')->where('provider_payment_intent_id', $intent->id)->first();
        if (! $payment) {
            return;
        }
        $order = DB::table('orders')->where('id', $payment->order_id)->first(['id', 'user_id']);
        if (! $order || (int) $payment->order_id !== $orderId || (int) $order->user_id !== (int) ($intent->metadata->local_user_id ?? 0)
            || (int) round($payment->amount * 100) !== (int) $intent->amount
            || (int) $intent->amount_received !== (int) $intent->amount) {
            throw ValidationException::withMessages(['payment' => 'Stripe payment does not match the saved order.']);
        }

        DB::transaction(function () use ($payment, $intent): void {
            $order = DB::table('orders')->where('id', $payment->order_id)->lockForUpdate()->first();
            $currentPayment = DB::table('payments')->where('id', $payment->id)->lockForUpdate()->first();
            abort_unless($order && $currentPayment, 404);
            if ($currentPayment->status === 'confirmed') {
                return;
            }
            abort_unless($currentPayment->status === 'pending', 422, 'Stripe payment was already reviewed.');

            DB::table('payments')->where('id', $currentPayment->id)->update([
                'status' => 'confirmed', 'review_note' => 'Confirmed by Stripe.',
                'reviewed_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('orders')->where('id', $order->id)->update(['payment_status' => 'paid', 'updated_at' => now()]);

            if (! DB::table('receipts')->where('payment_id', $currentPayment->id)->exists()) {
                $agent = DB::table('users')->find($order->user_id);
                $items = DB::table('order_items')->where('order_id', $order->id)
                    ->get(['product_name', 'quantity', 'unit_price', 'subtotal']);
                DB::table('receipts')->insert([
                    'payment_id' => $currentPayment->id,
                    'number' => 'RCPT-'.str_pad((string) $currentPayment->id, 8, '0', STR_PAD_LEFT),
                    'snapshot' => json_encode([
                        'agent_name' => $agent->name, 'agent_email' => $agent->email,
                        'address' => $order->delivery_address ?? $agent->address,
                        'order_id' => $order->id, 'amount' => $currentPayment->amount, 'method' => 'card',
                        'order_total' => $order->total_amount, 'paid_total' => $order->total_amount,
                        'outstanding' => 0, 'confirmed_at' => now()->toDateTimeString(),
                        'confirmed_by' => 'Stripe', 'stripe_payment_intent' => $intent->id, 'items' => $items->all(),
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            ActivityAlerts::send("Stripe payment for order #{$order->id} confirmed.", $order->user_id, $order->id);
            app(AgentCategoryService::class)->evaluate((int) $order->user_id);
        });
    }
}
