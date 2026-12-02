<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SubmitPaymentRequest;
use App\Models\Order;
use App\Support\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Buyer's own order pages. They are reached only through the secret link
 * /order/<access_token>, never by order number.
 */
class OrderController extends Controller
{
    /** Figma B5 · Order confirmed ("Thank you, Juan!") + GCash payment */
    public function thanks(Order $order): View
    {
        return view('shop.thanks', [
            'order' => $order->load('items'),
            'gcash' => ShopSettings::gcash(),
        ]);
    }

    public function submitPayment(SubmitPaymentRequest $request, Order $order): RedirectResponse
    {
        abort_unless($order->payment_method === PaymentMethod::GCash, 404);

        if ($order->down_payment_paid) {
            return back()->with('status', 'Your down payment is already confirmed. Thank you!');
        }

        $order->payment_reference = $request->validated('payment_reference');
        $order->payment_reference_at = now();
        $order->save();

        Log::info('GCash reference submitted', ['order' => $order->order_number]);

        return redirect()
            ->route('orders.thanks', $order->access_token)
            ->with('status', 'Thank you! We got your GCash reference number and will confirm your payment soon.');
    }

    /** POS-style receipt (80 mm), printable. */
    public function receipt(Order $order): View
    {
        return view('shop.receipt', ['order' => $order->load('items')]);
    }
}
