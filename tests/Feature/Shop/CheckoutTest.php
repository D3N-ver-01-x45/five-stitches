<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $tote;

    private Product $daisy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->tote = Product::where('slug', 'tote-bag')->first();
        $this->daisy = Product::where('slug', 'daisy-keychain')->first();

        config([
            'shop.gcash.name' => 'Five Stitches',
            'shop.gcash.number' => '0917 000 0000',
            'shop.gcash.qr' => null,
            'shop.gcash.payment_link' => null,
        ]);
    }

    private function fillCart(): void
    {
        // Figma example: 1 × Tote Bag + 2 × Daisy Keychain = ₱350
        $this->post('/cart', ['product_id' => $this->tote->id]);
        $this->post('/cart', ['product_id' => $this->daisy->id, 'quantity' => 2]);
    }

    private function validForm(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Juan Dela Cruz',
            'customer_contact' => '0912 345 6789',
            'date_needed' => today()->addWeek()->toDateString(),
            'release_method' => 'pickup',
            'notes' => 'Tote in cream and sage, with lining',
            'payment_method' => 'gcash',
        ], $overrides);
    }

    private function placeOrder(array $overrides = []): Order
    {
        $this->fillCart();
        $this->post('/checkout', $this->validForm($overrides));

        return Order::latest('id')->firstOrFail();
    }

    public function test_cart_check_out_button_opens_the_order_form(): void
    {
        $this->fillCart();

        $this->get('/cart')->assertSee(route('checkout.create'));
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('Order form')
            ->assertSee('1 × Tote Bag')
            ->assertSee('2 × Daisy Keychain')
            ->assertSeeInOrder(['Estimated total', '₱350', '50% down payment', '₱175'])
            ->assertSee('Place order');
    }

    public function test_empty_cart_cannot_check_out(): void
    {
        $this->get('/checkout')->assertRedirect('/cart');
        $this->post('/checkout', $this->validForm())->assertRedirect('/cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_placing_an_order_saves_it_clears_the_cart_and_says_thank_you(): void
    {
        $this->fillCart();

        $response = $this->post('/checkout', $this->validForm());

        $order = Order::with('items')->sole();
        $response->assertRedirect(route('orders.thanks', $order->access_token));

        $this->assertSame('FS-001', $order->order_number);
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame('350.00', $order->total);
        $this->assertCount(2, $order->items);
        $this->assertSame(32, strlen($order->access_token));
        $this->assertNull($order->delivery_address);

        $this->get('/cart')->assertSee('Your cart is empty');

        $this->get(route('orders.thanks', $order->access_token))
            ->assertOk()
            ->assertSee('Thank you, Juan!')
            ->assertSee('Your order number is')
            ->assertSee('FS-001')
            ->assertSee('Down payment (GCash)')
            ->assertSee('₱175')
            ->assertSee('Pay the down payment with GCash')
            ->assertSee('0917 000 0000')
            ->assertSee('Print receipt');
    }

    public function test_prices_come_from_the_database_not_the_form(): void
    {
        $this->fillCart();
        $this->post('/checkout', $this->validForm(['total' => 1, 'unit_price' => 1]));

        $this->assertSame('350.00', Order::sole()->total);
    }

    public function test_logged_in_buyer_is_linked_to_the_order(): void
    {
        $buyer = User::factory()->create(['name' => 'Maria Santos']);
        $this->actingAs($buyer);
        $this->fillCart();

        $this->get('/checkout')->assertSee('value="Maria Santos"', false);
        $this->post('/checkout', $this->validForm());

        $this->assertSame($buyer->id, Order::sole()->user_id);
    }

    public function test_required_fields_and_past_dates_are_rejected(): void
    {
        $this->fillCart();

        $this->from('/checkout')
            ->post('/checkout', $this->validForm([
                'customer_name' => '  ',
                'customer_contact' => '',
                'date_needed' => today()->subDay()->toDateString(),
                'release_method' => 'teleport',
                'payment_method' => 'bitcoin',
            ]))
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['customer_name', 'customer_contact', 'date_needed', 'release_method', 'payment_method']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_delivery_needs_an_address(): void
    {
        $this->fillCart();

        $this->post('/checkout', $this->validForm(['release_method' => 'delivery']))
            ->assertSessionHasErrors('delivery_address');

        $this->post('/checkout', $this->validForm(['release_method' => 'delivery', 'delivery_address' => 'Brgy. 1, Legazpi City']));
        $this->assertSame('Brgy. 1, Legazpi City', Order::sole()->delivery_address);
    }

    public function test_order_pages_need_the_secret_link_not_the_order_number(): void
    {
        $order = $this->placeOrder();

        $this->get('/order/FS-001')->assertNotFound();
        $this->get('/order/'.str_repeat('x', 32))->assertNotFound();
        $this->get('/order/'.str_repeat('x', 32).'/receipt')->assertNotFound();
        $this->assertArrayNotHasKey('access_token', $order->toArray());
    }

    public function test_buyer_can_send_a_gcash_reference_number(): void
    {
        $order = $this->placeOrder();

        $this->post(route('orders.payment', $order->access_token), ['payment_reference' => 'Ref No. 1234 567 890123'])
            ->assertRedirect(route('orders.thanks', $order->access_token));

        $order->refresh();
        $this->assertSame('1234567890123', $order->payment_reference);
        $this->assertNotNull($order->payment_reference_at);
        $this->assertFalse($order->down_payment_paid); // staff still has to check it

        $this->get(route('orders.thanks', $order->access_token))
            ->assertSee('GCash payment sent — being checked');

        $this->post(route('orders.payment', $order->access_token), ['payment_reference' => '12'])
            ->assertSessionHasErrors('payment_reference');
    }

    public function test_cash_orders_have_no_gcash_box(): void
    {
        $order = $this->placeOrder(['payment_method' => 'cash']);

        $this->get(route('orders.thanks', $order->access_token))
            ->assertOk()
            ->assertSee('Down payment (Cash)')
            ->assertDontSee('Pay the down payment with GCash');

        $this->post(route('orders.payment', $order->access_token), ['payment_reference' => '1234567890123'])
            ->assertNotFound();
    }

    public function test_payment_link_and_qr_show_when_set(): void
    {
        config(['shop.gcash.payment_link' => 'https://pm.link/five-stitches/test', 'shop.gcash.qr' => 'images/five-stitches-logo.png']);
        $order = $this->placeOrder();

        $this->get(route('orders.thanks', $order->access_token))
            ->assertSee('Pay with GCash')
            ->assertSee('https://pm.link/five-stitches/test')
            ->assertSee('GCash QR code for Five Stitches');
    }

    public function test_receipt_is_printable_and_says_thank_you(): void
    {
        $order = $this->placeOrder();

        $this->get(route('orders.receipt', $order->access_token).'?print=1')
            ->assertOk()
            ->assertSee('FIVE STITCHES')
            ->assertSee('FS-001')
            ->assertSee('Tote Bag')
            ->assertSee('2 x ₱50.00')
            ->assertSeeInOrder(['TOTAL', '₱350.00', '50% down payment', '₱175.00', 'Balance on release', '₱175.00'])
            ->assertSee('UNPAID')
            ->assertSee('THANK YOU FOR ORDERING!')
            ->assertSee('NOT AN OFFICIAL RECEIPT')
            ->assertSee('window.print()', false);
    }

    public function test_staff_can_print_the_receipt_and_see_the_reference_but_buyers_cannot(): void
    {
        $order = $this->placeOrder();
        $this->post(route('orders.payment', $order->access_token), ['payment_reference' => '1234567890123']);

        $this->actingAs(User::factory()->seller()->create());
        $this->get(route('admin.orders.show', $order))
            ->assertSee('Print receipt')
            ->assertSee('1234567890123');
        $this->get(route('admin.orders.receipt', $order))
            ->assertOk()
            ->assertSee('GCash ref.')
            ->assertSee('THANK YOU FOR ORDERING!');

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.orders.receipt', $order))->assertForbidden();
    }
}
