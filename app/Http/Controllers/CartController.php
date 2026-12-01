<?php

namespace App\Http\Controllers;

use App\OrderCheckout;
use App\Services\StripeGateway;
use App\Services\PayLaterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function catalogue(Request $request): View
    {
        $query = DB::table('products')->where('status', 'active');
        if ($request->boolean('favourites')) {
            $query->whereIn('id', DB::table('favourites')->where('user_id', auth()->id())->select('product_id'));
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search').'%');
        }

        return view('agent.catalogue', [
            'products' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'favourites' => DB::table('favourites')->where('user_id', auth()->id())->pluck('product_id')->all(),
        ]);
    }

    public function showProduct(int $id): RedirectResponse
    {
        $product = DB::table('products')->where('id', $id)->where('status', 'active')->first();
        abort_unless($product, 404);

        return redirect()->route('agent.catalogue', ['product' => $id]);
    }

    public function favourite(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['favourite' => 'required|boolean']);
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
        $keys = ['user_id' => auth()->id(), 'product_id' => $id];
        if ($data['favourite']) {
            DB::table('favourites')->insertOrIgnore($keys + ['created_at' => now(), 'updated_at' => now()]);
        } else {
            DB::table('favourites')->where($keys)->delete();
        }

        return back()->with('success', 'Favourites updated.');
    }

    public function index(): View
    {
        $items = DB::table('cart_items')->join('products', 'products.id', '=', 'cart_items.product_id')
            ->where('cart_items.user_id', auth()->id())
            ->select('cart_items.*', 'products.name', 'products.price', 'products.stock', 'products.status', 'products.image_path')->get();

        return view('agent.cart', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:100000']);
        $this->saveQuantity((int) $data['product_id'], (int) $data['quantity'], true);

        return back()->with('success', 'Product added to cart.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:100000']);
        $this->saveQuantity($id, (int) $data['quantity'], false);

        return back()->with('success', 'Cart quantity updated.');
    }

    private function saveQuantity(int $productId, int $quantity, bool $add): void
    {
        DB::transaction(function () use ($productId, $quantity, $add): void {
            DB::table('users')->where('id', auth()->id())->lockForUpdate()->first();
            $keys = ['user_id' => auth()->id(), 'product_id' => $productId];
            $current = DB::table('cart_items')->where($keys)->first();
            abort_if(! $add && ! $current, 404);
            $quantity += $add ? ($current->quantity ?? 0) : 0;
            $product = DB::table('products')->where('id', $productId)->lockForUpdate()->first();
            if (! $product || $product->status !== 'active' || $quantity > $product->stock) {
                throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
            }
            DB::table('cart_items')->updateOrInsert($keys, ['quantity' => $quantity, 'created_at' => $current->created_at ?? now(), 'updated_at' => now()]);
        });
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::transaction(function () use ($id): void {
            DB::table('users')->where('id', auth()->id())->lockForUpdate()->first();
            DB::table('cart_items')->where('user_id', auth()->id())->where('product_id', $id)->delete();
        });

        return back()->with('success', 'Item removed.');
    }

    public function showCheckout(Request $request): View|RedirectResponse
    {
        $selectedProductIds = null;
        if ($request->has('selection_submitted')) {
            $selection = $request->validate([
                'selection_submitted' => 'required|in:1',
                'selected_products' => 'required|array|min:1',
                'selected_products.*' => 'required|integer|min:1|distinct',
            ]);
            $selectedProductIds = array_map('intval', $selection['selected_products']);
        }

        $itemsQuery = DB::table('cart_items')->join('products', 'products.id', '=', 'cart_items.product_id')
            ->where('cart_items.user_id', auth()->id())
            ->select('cart_items.*', 'products.name', 'products.price', 'products.stock', 'products.status', 'products.image_path');
        if ($selectedProductIds !== null) {
            $itemsQuery->whereIn('cart_items.product_id', $selectedProductIds);
        }
        $items = $itemsQuery->get();
        if ($selectedProductIds !== null && $items->count() !== count($selectedProductIds)) {
            return redirect()->route('agent.cart')->withErrors(['cart' => 'Some selected products are no longer in your cart. Review your cart and try again.']);
        }
        if ($items->isEmpty()) {
            return redirect()->route('agent.cart')->withErrors(['cart' => 'Your cart is empty.']);
        }
        $token = $request->session()->get('checkout_token');
        if (! $token || DB::table('orders')->where('checkout_token', $token)->exists()) {
            $token = (string) Str::uuid();
            $request->session()->put('checkout_token', $token);
        }
        $couriers = config('checkout.couriers');
        $subtotal = $items->sum(fn ($item) => (int) round($item->price * 100) * $item->quantity) / 100;
        $paylaterLimitCents = app(PayLaterService::class)->availableCreditCents((int) auth()->id());

        $selectedProductIds = $items->pluck('product_id')->map(fn ($id) => (int) $id)->all();
        $savedCards = DB::table('user_payment_methods')->where('user_id', auth()->id())->orderByDesc('is_default')->orderByDesc('id')->get();
        $stripePublishableKey = config('services.stripe.key');

        $trackingAvailability = collect(array_keys($couriers))->mapWithKeys(fn ($courier) => [$courier => app(\App\Services\CourierTrackingService::class)->synchronizationAvailability($courier)])->all();
        return view('agent.checkout', compact('items', 'token', 'couriers', 'subtotal', 'selectedProductIds', 'paylaterLimitCents', 'savedCards', 'stripePublishableKey', 'trackingAvailability'));
    }

    public function checkout(Request $request, OrderCheckout $checkout, StripeGateway $stripe): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9() .-]{6,30}$/'],
            'delivery_address' => 'required|string|max:2000',
            'delivery_city' => 'required|string|max:100',
            'delivery_postcode' => ['required', 'string', 'regex:/^\\d{5}$/'],
            'delivery_state' => ['required', Rule::in(['Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Pulau Pinang', 'Perak', 'Perlis', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'])],
            'delivery_latitude' => 'required|numeric|between:-90,90',
            'delivery_longitude' => 'required|numeric|between:-180,180',
            'courier' => ['required', Rule::in(array_keys(config('checkout.couriers')))],
            'payment_method' => 'required|in:bank_transfer,cash,online,paylater,card',
            'paylater_months' => 'required_if:payment_method,paylater|nullable|integer|in:3,6',
            'saved_payment_method_id' => 'nullable|integer',
            'checkout_token' => 'required|uuid',
            'selected_products' => 'sometimes|required|array|min:1',
            'selected_products.*' => 'required|integer|min:1|distinct',
        ]);
        if ($data['payment_method'] === 'card' && ! $stripe->configured()) {
            throw ValidationException::withMessages(['payment_method' => 'Stripe test keys are not configured. Add STRIPE_PUBLISHABLE_KEY and STRIPE_SECRET_KEY to .env.']);
        }
        $stripeClientSecret = null;
        $orderId = DB::transaction(function () use ($request, $data, $checkout, $stripe, &$stripeClientSecret): int {
            DB::table('users')->where('id', auth()->id())->lockForUpdate()->first();
            $existing = DB::table('orders')->where('user_id', auth()->id())->where('checkout_token', $data['checkout_token'])->first();
            if ($existing) {
                if ($data['payment_method'] === 'card' && $existing->payment_method === 'card') {
                    $existingPayment = DB::table('payments')->where('order_id', $existing->id)->where('provider', 'stripe')->first();
                    if ($existingPayment) {
                        $intent = $stripe->client()->paymentIntents->retrieve($existingPayment->provider_payment_intent_id);
                        $stripeClientSecret = $intent->client_secret;
                    }
                }

                return $existing->id;
            }
            if ($data['checkout_token'] !== $request->session()->get('checkout_token')) {
                throw ValidationException::withMessages(['checkout_token' => 'Please reopen checkout and try again.']);
            }
            $cartQuery = DB::table('cart_items')->where('user_id', auth()->id());
            if (isset($data['selected_products'])) {
                $selectedIds = array_map('intval', $data['selected_products']);
                $cartQuery->whereIn('product_id', $selectedIds);
            }
            $quantities = $cartQuery->pluck('quantity', 'product_id')->all();
            if (isset($data['selected_products']) && count($quantities) !== count($data['selected_products'])) {
                throw ValidationException::withMessages(['selected_products' => 'Some selected products are no longer in your cart. Review your cart and try again.']);
            }
            $orderedProductIds = array_map('intval', array_keys($quantities));
            $orderId = $checkout->place(auth()->id(), $quantities, $data['payment_method'], [
                'delivery_name' => $data['full_name'], 'delivery_phone' => $data['phone'],
                'delivery_address' => $data['delivery_address'], 'courier' => $data['courier'],
                'delivery_city' => $data['delivery_city'], 'delivery_postcode' => $data['delivery_postcode'],
                'delivery_state' => $data['delivery_state'], 'delivery_latitude' => $data['delivery_latitude'],
                'delivery_longitude' => $data['delivery_longitude'],
                'delivery_fee' => max(0, round((float) config('checkout.couriers.'.$data['courier'].'.fee'), 2)),
                'checkout_token' => $data['checkout_token'],
                'paylater_months' => $data['paylater_months'] ?? null,
            ]);
            if ($data['payment_method'] === 'card') {
                $savedCard = null;
                if (! empty($data['saved_payment_method_id'])) {
                    $savedCard = DB::table('user_payment_methods')->where('id', $data['saved_payment_method_id'])
                        ->where('user_id', auth()->id())->first();
                    if (! $savedCard) {
                        throw ValidationException::withMessages(['saved_payment_method_id' => 'Choose a saved card belonging to your account.']);
                    }
                }
                $order = DB::table('orders')->where('id', $orderId)->first(['total_amount']);
                $intent = $stripe->createPaymentIntent(
                    (int) auth()->id(), $orderId, $data['checkout_token'], (int) round($order->total_amount * 100),
                    $savedCard?->stripe_payment_method_id,
                );
                $stripeClientSecret = $intent->client_secret;
                DB::table('payments')->insert([
                    'order_id' => $orderId, 'amount' => $order->total_amount, 'method' => 'online',
                    'status' => 'pending', 'provider' => 'stripe', 'provider_payment_intent_id' => $intent->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('cart_items')->where('user_id', auth()->id())->whereIn('product_id', $orderedProductIds)->delete();

            return $orderId;
        }, 3);

        if ($data['payment_method'] === 'card') {
            return response()->json(['order_id' => $orderId, 'client_secret' => $stripeClientSecret]);
        }

        return redirect()->route('agent.orders', ['search' => $orderId])
            ->with('success', 'Order #'.$orderId.' placed.'.($data['payment_method'] === 'paylater' ? ' PayLater is awaiting review.' : ' Continue to payment when you are ready.'))
            ->with('checkout_payment', ['order_id' => $orderId, 'method' => $data['payment_method']]);
    }

}
