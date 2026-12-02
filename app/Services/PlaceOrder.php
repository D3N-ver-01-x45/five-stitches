<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReleaseMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns the session cart into an order. Prices come from the database
 * (through Cart::lines()), never from the form.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  array<string, mixed>  $details  validated PlaceOrderRequest data
     *
     * @throws EmptyCartException
     * @throws OutOfStockException (nothing is saved)
     */
    public function handle(array $details, ?User $buyer = null): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new EmptyCartException;
        }

        $order = DB::transaction(function () use ($details, $buyer, $lines) {
            $order = new Order([
                'customer_name' => $details['customer_name'],
                'customer_contact' => $details['customer_contact'],
                'date_needed' => $details['date_needed'] ?? null,
                'release_method' => $details['release_method'],
                'delivery_address' => $details['release_method'] === ReleaseMethod::Delivery->value
                    ? $details['delivery_address']
                    : null,
                'notes' => $details['notes'] ?? null,
                'payment_method' => $details['payment_method'],
                'status' => OrderStatus::New,
                'total' => $lines->sum('total'),
            ]);
            $order->user_id = $buyer?->id;
            $order->save();

            foreach ($lines as $line) {
                if ($line->product->track_stock) {
                    // Only succeeds if there is still enough stock (safe if two people
                    // buy the last piece at the same time).
                    $taken = Product::whereKey($line->product->id)
                        ->where('stock', '>=', $line->quantity)
                        ->decrement('stock', $line->quantity);

                    if (! $taken) {
                        throw new OutOfStockException($line->product->name);
                    }
                }

                $order->items()->create([
                    'product_name' => $line->product->name,
                    'category' => $line->product->category,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->product->base_price,
                ]);
            }

            return $order;
        });

        $this->cart->clear();

        Log::info('Order placed', ['order' => $order->order_number, 'total' => $order->total]);

        return $order;
    }
}
