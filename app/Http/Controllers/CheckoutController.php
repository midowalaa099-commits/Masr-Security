<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Exceptions\CartEmptyException;
use App\Exceptions\CartPriceChangedException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\PaymentGatewayException;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CartItemValue;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
        private readonly PaymentService $payments,
    ) {}

    public function index()
    {
        $rawEntries = $this->cart->rawEntries();
        $items = $this->cart->items();

        if (count($rawEntries) !== $items->count()) {
            return redirect()->route('cart.index')->with('error', __('store.some_items_unavailable'));
        }

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', __('store.cart_empty'));
        }

        if ($items->contains(fn (CartItemValue $item): bool => $item->model->requiresQuote())) {
            return redirect()->route('cart.index')->with('error', __('store.quote_required'));
        }

        if ($items->contains(fn (CartItemValue $item): bool => ! $item->model->isAvailable())) {
            return redirect()->route('cart.index')->with('error', __('store.some_items_unavailable'));
        }

        if ($this->cart->pricesNeedReview($items)) {
            session()->now('error', __('store.cart_prices_changed'));
        }

        $this->cart->rememberReviewedPrices($items);
        $subtotal = $this->cart->subtotal($items);

        return view('store.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingFee' => '0.00',
            'total' => $subtotal,
            'paymentMethods' => collect(PaymentMethod::cases())
                ->filter(fn (PaymentMethod $method): bool => ! $method->requiresGateway() || $this->payments->gateway()->supportsMethod($method)),
            'preset' => [
                'name' => auth()->user()?->name,
                'email' => auth()->user()?->email,
                'phone' => auth()->user()?->phone,
            ],
        ]);
    }

    public function store(CheckoutRequest $request)
    {
        $method = PaymentMethod::from($request->validated('payment_method'));

        if ($method->requiresGateway() && ! $this->payments->gateway()->supportsMethod($method)) {
            return back()->with('error', __('payments.method_unavailable'))->withInput();
        }

        try {
            $order = $this->checkout->placeOrder($request->safe([
                'customer_name',
                'phone',
                'email',
                'governorate',
                'city',
                'address_line',
                'notes',
                'payment_method',
            ]));
        } catch (CartEmptyException) {
            return redirect()->route('cart.index')->with('error', __('store.cart_empty'));
        } catch (CartPriceChangedException) {
            return redirect()->route('checkout.index')
                ->with('error', __('store.cart_prices_changed'))->withInput();
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        session([
            'recent_order_numbers' => collect((array) session('recent_order_numbers', []))
                ->push($order->order_number)
                ->unique()
                ->take(-5)
                ->values()
                ->all(),
        ]);

        if (! $method->requiresGateway()) {
            return redirect()->route('checkout.success', $order)
                ->with('success', __('payments.cash_on_delivery_confirmed'));
        }

        $payment = $this->payments->startPayment($order, $method);

        try {
            $result = $this->payments->redirect($payment, $method);
        } catch (PaymentGatewayException $e) {
            Log::warning('checkout.gateway_redirect_failed', ['order' => $order->id]);

            return redirect()->route('checkout.return', $payment)->with('error', __('payments.gateway_unavailable'));
        }

        return redirect()->away($result['redirect_url']);
    }

    public function return(Payment $payment)
    {
        // Let the (HMAC authenticated) redirect or webhook update payment state.
        if (request()->query->count() > 0) {
            $this->payments->handleRedirect(request()->query());
        }

        $order = $payment->order;

        return redirect()->route('checkout.success', $order);
    }

    public function success(Order $order)
    {
        $order->load(['items', 'payments' => fn ($query) => $query->latest()]);

        $allowed = auth()->check() && auth()->id() === $order->user_id
            || in_array($order->order_number, (array) session('recent_order_numbers', []), true);

        abort_unless($allowed, 404);

        $payment = $order->payments->first();

        return view('store.checkout-success', compact('order', 'payment'));
    }
}
