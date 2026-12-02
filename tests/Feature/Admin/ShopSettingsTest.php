<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use App\Support\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['shop.gcash.name' => null, 'shop.gcash.number' => null, 'shop.gcash.qr' => null, 'shop.gcash.payment_link' => null]);
    }

    public function test_only_admins_can_change_settings(): void
    {
        $this->actingAs(User::factory()->seller()->create())->get('/admin/settings')->assertForbidden();
        $this->actingAs(User::factory()->seller()->create())->put('/admin/settings', ['gcash_number' => '09170000000'])->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')
            ->assertOk()->assertSee('GCash payment')->assertSee('No QR code yet');
    }

    public function test_admin_saves_gcash_details_and_they_show_after_checkout(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', [
                'shop_address' => 'Rawis, Legazpi City',
                'shop_contact' => 'fb.com/fivestitches',
                'gcash_name' => 'Kyle D.',
                'gcash_number' => '0917 123 4567',
                'gcash_payment_link' => 'https://pm.link/fivestitches/abc',
                'gcash_qr' => UploadedFile::fake()->image('qr.png', 400, 400),
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHas('status', 'Shop settings saved.');

        $this->assertSame('0917 123 4567', ShopSettings::get('gcash_number'));
        Storage::disk('public')->assertExists(ShopSettings::uploadedGcashQr());

        $order = Order::factory()->create(['payment_method' => 'gcash', 'total' => 100]);

        $this->get(route('orders.thanks', $order->access_token))
            ->assertSee('Kyle D.')
            ->assertSee('0917 123 4567')
            ->assertSee('https://pm.link/fivestitches/abc')
            ->assertSee('/storage/settings/gcash-qr-', false);

        $this->get(route('orders.receipt', $order->access_token))->assertSee('Rawis, Legazpi City')->assertSee('fb.com/fivestitches');
        $this->get('/')->assertSee('Rawis, Legazpi City');
    }

    public function test_bad_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', [
                'gcash_number' => 'call me',
                'gcash_payment_link' => 'javascript:alert(1)',
                'gcash_qr' => UploadedFile::fake()->create('qr.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['gcash_number', 'gcash_payment_link', 'gcash_qr']);
    }

    public function test_removing_the_qr_deletes_the_file(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put('/admin/settings', ['gcash_qr' => UploadedFile::fake()->image('qr.png', 400, 400)]);
        $path = ShopSettings::uploadedGcashQr();

        $this->put('/admin/settings', ['remove_gcash_qr' => '1']);

        Storage::disk('public')->assertMissing($path);
        $this->assertNull(ShopSettings::gcashQrUrl());
    }
}
