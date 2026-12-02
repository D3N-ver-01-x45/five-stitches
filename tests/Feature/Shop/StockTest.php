<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private Product $daisy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->daisy = Product::where('slug', 'daisy-keychain')->sole();
        $this->daisy->update(['track_stock' => true, 'stock' => 3]);
    }

    private function checkout(): TestResponse
    {
        return $this->post('/checkout', [
            'customer_name' => 'Ana Reyes',
            'customer_contact' => '09123456789',
            'release_method' => 'pickup',
            'payment_method' => 'cash',
        ]);
    }

    public function test_shop_shows_stock_left(): void
    {
        $this->get('/')->assertSee('Only 3 left');
        $this->get(route('products.show', $this->daisy))->assertSee('Only 3 left')->assertSee('max="3"', false);
    }

    public function test_cart_cannot_hold_more_than_the_stock(): void
    {
        $this->post('/cart', ['product_id' => $this->daisy->id, 'quantity' => 10])
            ->assertSessionHas('cart_added', 'Only 3 left — 3 × Daisy Keychain added to your cart.');

        $this->get('/cart')->assertSeeInOrder(['Items', '3']);
    }

    public function test_ordering_takes_pieces_out_of_stock(): void
    {
        $this->post('/cart', ['product_id' => $this->daisy->id, 'quantity' => 2]);
        $this->checkout()->assertRedirect();

        $this->assertSame(1, $this->daisy->fresh()->stock);
    }

    public function test_made_to_order_products_are_not_limited(): void
    {
        $tote = Product::where('slug', 'tote-bag')->sole();
        $this->post('/cart', ['product_id' => $tote->id, 'quantity' => 20]);
        $this->checkout();

        $this->assertSame(20, Order::sole()->items->sole()->quantity);
        $this->assertSame(0, $tote->fresh()->stock);
    }

    public function test_sold_out_items_cannot_be_added(): void
    {
        $this->daisy->update(['stock' => 0]);

        $this->get('/')->assertSee('Sold out');
        $this->get(route('products.show', $this->daisy))->assertSee('Sold out for now')->assertDontSee('Add to cart</button>', false);
        $this->post('/cart', ['product_id' => $this->daisy->id])->assertSessionHasErrors('product_id');
    }

    public function test_if_someone_else_buys_the_last_pieces_first_nothing_is_saved(): void
    {
        $this->post('/cart', ['product_id' => $this->daisy->id, 'quantity' => 3]);

        // another customer buys 2 between "add to cart" and "place order"
        $this->daisy->update(['stock' => 1]);

        // the cart now offers only 1, so the order goes through for 1
        $this->checkout()->assertRedirect();
        $this->assertSame(1, Order::sole()->items->sole()->quantity);
        $this->assertSame(0, $this->daisy->fresh()->stock);
    }
}
