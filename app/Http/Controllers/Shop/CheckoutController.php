<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Services\Cart;
use App\Services\EmptyCartException;
use App\Services\OutOfStockException;
use App\Services\PlaceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /** Figma B4 · Order form */
    public function create(Request $request, Cart $cart): View|RedirectResponse
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty — add something first.');
        }

        $total = (float) $lines->sum('total');

        return view('shop.checkout', [
            'lines' => $lines,
            'total' => $total,
            'downPayment' => $total / 2,
            'user' => $request->user(),
        ]);
    }

    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        try {
            $order = $placeOrder->handle($request->validated(), $request->user());
        } catch (OutOfStockException $e) {
            return redirect()->route('cart.index')
                ->with('status', "Sorry, {$e->productName} just sold out or has fewer pieces left. Please check your cart.");
        } catch (EmptyCartException) {
            // e.g. the Place order button was pressed twice
            return redirect()->route('cart.index')->with('status', 'Your cart is empty — add something first.');
        }

        return redirect()->route('orders.thanks', $order->access_token);
    }
}
