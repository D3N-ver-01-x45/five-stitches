<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Fixed "today": Dec 15, 2026, 10:00 in Manila.
        $this->travelTo(CarbonImmutable::create(2026, 12, 15, 10, 0, 0, 'Asia/Manila'));
    }

    /** A shipped order with one item, shipped at a Manila date/time. */
    private function sale(float $amount, string $shippedManila, string $product = 'Tote Bag', string $category = 'bags', string $payment = 'gcash'): Order
    {
        $order = Order::factory()->status(OrderStatus::Shipped)->create([
            'total' => $amount,
            'payment_method' => $payment,
            'shipped_at' => CarbonImmutable::parse($shippedManila, 'Asia/Manila')->utc(),
        ]);
        $order->items()->delete();
        $order->items()->create(['product_name' => $product, 'category' => $category, 'quantity' => 1, 'unit_price' => $amount]);
        $order->updateQuietly(['total' => $amount]);

        return $order;
    }

    public function test_only_staff_see_sales(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/sales/export')->assertForbidden();

        $this->actingAs(User::factory()->seller()->create())->get('/admin')->assertOk()->assertSee('Monthly sales, 2026');
    }

    public function test_empty_shop_shows_a_friendly_message(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertOk()
            ->assertSee('No sales in 2026 yet');
    }

    public function test_this_month_vs_last_month(): void
    {
        $this->sale(1000, '2026-11-10 12:00');
        $this->sale(750, '2026-12-02 12:00');
        $this->sale(750, '2026-12-14 12:00');
        Order::factory()->create(['total' => 500]); // not shipped: not a sale

        $summary = app(SalesReport::class)->summary();
        $this->assertSame(1500.0, $summary['sales']);
        $this->assertSame(1000.0, $summary['last_sales']);
        $this->assertSame(50.0, $summary['change']);
        $this->assertSame(2, $summary['orders']);
        $this->assertSame(750.0, $summary['average']);
        $this->assertSame(1, $summary['in_progress_count']);

        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertSee('Sales in December so far')
            ->assertSee('₱1,500')
            ->assertSee('+50.0%')
            ->assertSee('vs all of November');
    }

    public function test_months_use_philippine_time(): void
    {
        // 11:30 PM Nov 30 in Manila is still November, even though in UTC it's Nov 30 15:30.
        $this->sale(400, '2026-11-30 23:30');
        // 12:30 AM Dec 1 in Manila is November 30 in UTC, but it belongs to December here.
        $this->sale(600, '2026-12-01 00:30');

        $rows = app(SalesReport::class)->monthly(2026);
        $this->assertSame(400.0, $rows[10]['sales']);
        $this->assertSame(600.0, $rows[11]['sales']);
    }

    public function test_monthly_tally_shares_and_changes(): void
    {
        $this->sale(1000, '2026-01-05 10:00', payment: 'cash');
        $this->sale(3000, '2026-02-05 10:00', 'Coin Purse', 'pouches');
        $this->sale(1000, '2025-12-20 10:00');

        $rows = app(SalesReport::class)->monthly(2026);
        $this->assertSame(25.0, $rows[0]['share']);
        $this->assertSame(75.0, $rows[1]['share']);
        $this->assertSame(0.0, $rows[0]['change']);   // same as Dec 2025
        $this->assertSame(200.0, $rows[1]['change']); // 1,000 → 3,000
        $this->assertSame(1000.0, $rows[0]['cash']);
        $this->assertSame(3000.0, $rows[1]['gcash']);

        $this->actingAs(User::factory()->admin()->create())->get('/admin')
            ->assertSee('Monthly tally, 2026')
            ->assertSee('25.0%')
            ->assertSee('75.0%')
            ->assertSee('+200.0%')
            ->assertSeeInOrder(['Sales by category', 'Pouches', '75.0%', 'Bags', '25.0%'])
            ->assertSeeInOrder(['Best sellers', 'Coin Purse', 'Tote Bag'])
            ->assertSee('vs 2025');
    }

    public function test_year_picker_and_unknown_years(): void
    {
        $this->sale(800, '2025-06-01 10:00');
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin?year=2025')->assertOk()->assertSee('Monthly sales, 2025')->assertSee('₱800');
        $this->get('/admin?year=1999')->assertOk()->assertSee('Monthly sales, 2026');
    }

    public function test_csv_export(): void
    {
        $this->sale(1234.5, '2026-03-03 10:00');

        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/sales/export?year=2026');

        $response->assertOk()->assertDownload('five-stitches-sales-2026.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Month,Orders,Pieces,"Sales (PHP)"', $csv);
        $this->assertStringContainsString('"March 2026",1,1,1234.50,1234.50,0.00,100.0,', $csv);
        $this->assertStringContainsString('"Total 2026",1,1,1234.50', $csv);
    }

    public function test_new_orders_record_their_category(): void
    {
        $this->seed(ProductSeeder::class);
        $daisy = Product::where('slug', 'daisy-keychain')->sole();

        $this->post('/cart', ['product_id' => $daisy->id]);
        $this->post('/checkout', [
            'customer_name' => 'Ana', 'customer_contact' => '0912', 'release_method' => 'pickup', 'payment_method' => 'cash',
        ]);

        $this->assertSame('keychains', Order::sole()->items->sole()->category->value);
    }
}
