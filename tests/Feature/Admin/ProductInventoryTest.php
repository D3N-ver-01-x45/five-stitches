<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->seller = User::factory()->seller()->create();
        Storage::fake('public');
    }

    private function validProduct(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sunflower Bouquet',
            'category' => 'flowers',
            'description' => 'Three crochet sunflowers wrapped in kraft paper.',
            'options' => 'Number of stems, wrapping',
            'base_price' => '180',
            'ready_min_days' => 2,
            'ready_max_days' => 3,
            'track_stock' => '0',
            'stock' => '',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_only_staff_can_open_inventory(): void
    {
        $this->get('/admin/products')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/products')->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/admin/products', $this->validProduct())->assertForbidden();

        $this->actingAs($this->seller)->get('/admin/products')
            ->assertOk()
            ->assertSee('Product &amp; price', false)
            ->assertSee('Tote Bag')
            ->assertSee('Made to order')
            ->assertSee('Add product');
    }

    public function test_sidebar_has_real_links_not_soon(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/orders')
            ->assertSee(route('admin.products.index'))
            ->assertSee(route('admin.settings.edit'))
            ->assertDontSee('Soon');

        // sellers manage products but not shop settings
        $this->actingAs($this->seller)->get('/admin/orders')
            ->assertSee(route('admin.products.index'))
            ->assertDontSee(route('admin.settings.edit'));
    }

    public function test_staff_can_add_a_product_with_a_photo(): void
    {
        $photo = UploadedFile::fake()->image('sunflower.jpg', 800, 800);

        $this->actingAs($this->seller)
            ->post('/admin/products', $this->validProduct(['image' => $photo]))
            ->assertRedirect('/admin/products')
            ->assertSessionHas('status', 'Sunflower Bouquet was added to the shop.');

        $product = Product::where('slug', 'sunflower-bouquet')->sole();
        $this->assertSame('180.00', $product->base_price);
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->track_stock);
        $this->assertStringStartsWith('products/sunflower-bouquet-', $product->image);
        Storage::disk('public')->assertExists($product->image);
        $this->assertStringContainsString('/storage/products/', $product->imageUrl());

        // it shows up in the shop
        $this->get('/')->assertSee('Sunflower Bouquet')->assertSee('from ₱180');
    }

    public function test_same_name_gets_a_new_link(): void
    {
        $this->actingAs($this->seller)->post('/admin/products', $this->validProduct(['name' => 'Tote Bag']));

        $this->assertTrue(Product::where('slug', 'tote-bag-2')->exists());
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->actingAs($this->seller)
            ->post('/admin/products', $this->validProduct([
                'name' => '',
                'category' => 'shoes',
                'base_price' => '0',
                'ready_min_days' => 5,
                'ready_max_days' => 2,
                'track_stock' => '1',
                'stock' => '',
                'image' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
            ]))
            ->assertSessionHasErrors(['name', 'category', 'base_price', 'ready_max_days', 'stock', 'image']);

        $this->assertSame(4, Product::count());
    }

    public function test_photo_too_big_for_php_gets_a_clear_message(): void
    {
        // What PHP hands Laravel when a photo is over upload_max_filesize (2 MB by default).
        $tooBig = new UploadedFile(__FILE__, 'phone-photo.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $this->actingAs($this->seller)
            ->from('/admin/products/create')
            ->post('/admin/products', $this->validProduct(['image' => $tooBig]))
            ->assertRedirect('/admin/products/create')
            ->assertSessionHasErrors(['image' => 'The photo didn’t upload — it’s probably too big for the server ('.ini_get('upload_max_filesize').'B max). Try a smaller photo.']);

        $this->assertFalse(Product::where('slug', 'sunflower-bouquet')->exists());
    }

    public function test_whole_form_too_big_goes_back_with_a_message_instead_of_an_error_page(): void
    {
        $this->actingAs($this->seller);

        // Over post_max_size: PHP drops the form, Laravel throws PostTooLargeException.
        $this->call('POST', '/admin/products', [], [], [], [
            'CONTENT_LENGTH' => 50 * 1024 * 1024,
            'HTTP_REFERER' => url('/admin/products/create'),
        ])->assertRedirect(url('/admin/products/create').'?upload=too-big');

        $this->get('/admin/products/create?upload=too-big')
            ->assertOk()
            ->assertSee('Nothing was saved — that file was too big to upload.');
    }

    public function test_form_shrinks_photos_in_the_browser(): void
    {
        $this->actingAs($this->seller)->get('/admin/products/create')
            ->assertSee('$shrinkInto($event.target)', false)
            ->assertSee('Big phone photos are made smaller automatically.');
    }

    public function test_tiny_photos_are_rejected(): void
    {
        $this->actingAs($this->seller)
            ->post('/admin/products', $this->validProduct(['image' => UploadedFile::fake()->image('small.png', 100, 100)]))
            ->assertSessionHasErrors('image');
    }

    public function test_editing_changes_price_and_stock_but_not_old_orders(): void
    {
        $tote = Product::where('slug', 'tote-bag')->sole();
        $order = Order::factory()->create(['total' => 250]);
        $item = $order->items()->create(['product_name' => 'Tote Bag', 'quantity' => 1, 'unit_price' => 250]);

        $this->actingAs($this->seller)
            ->put(route('admin.products.update', $tote), $this->validProduct([
                'name' => 'Tote Bag', 'category' => 'bags', 'base_price' => '280', 'track_stock' => '1', 'stock' => '5',
            ]))
            ->assertRedirect('/admin/products');

        $tote->refresh();
        $this->assertSame('280.00', $tote->base_price);
        $this->assertTrue($tote->track_stock);
        $this->assertSame(5, $tote->stock);
        $this->assertSame('tote-bag', $tote->slug); // link stays the same
        $this->assertSame('images/products/tote-bag.webp', $tote->image); // photo kept
        $this->assertSame('250.00', $item->fresh()->unit_price);
    }

    public function test_replacing_a_photo_deletes_the_old_upload(): void
    {
        $this->actingAs($this->seller)->post('/admin/products', $this->validProduct(['image' => UploadedFile::fake()->image('a.jpg', 600, 600)]));
        $product = Product::where('slug', 'sunflower-bouquet')->sole();
        $old = $product->image;

        $this->put(route('admin.products.update', $product), $this->validProduct(['image' => UploadedFile::fake()->image('b.jpg', 600, 600)]));

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($product->fresh()->image);

        $this->put(route('admin.products.update', $product), $this->validProduct(['remove_image' => '1']));
        $this->assertNull($product->fresh()->image);
    }

    public function test_quick_price_and_stock_update_from_the_table(): void
    {
        $daisy = Product::where('slug', 'daisy-keychain')->sole();
        $daisy->update(['track_stock' => true, 'stock' => 2]);

        $this->actingAs($this->seller)->get('/admin/products')->assertSee('Only 2 left');

        $this->from('/admin/products')
            ->patch(route('admin.products.quick', $daisy), ['base_price' => '55', 'stock' => '20'])
            ->assertRedirect('/admin/products');

        $daisy->refresh();
        $this->assertSame('55.00', $daisy->base_price);
        $this->assertSame(20, $daisy->stock);

        $this->from('/admin/products')
            ->patch(route('admin.products.quick', $daisy), ['base_price' => '-5'])
            ->assertSessionHasErrorsIn('quick', 'base_price');
    }

    public function test_hide_archive_and_restore(): void
    {
        $tulip = Product::where('slug', 'crochet-tulip')->sole();
        $this->actingAs($this->seller);

        $this->patch(route('admin.products.visibility', $tulip));
        $this->assertFalse($tulip->fresh()->is_active);
        $this->get('/')->assertDontSee('Crochet Tulip');
        $this->get('/admin/products?view=hidden')->assertSee('Crochet Tulip')->assertDontSee('Tote Bag');

        $this->delete(route('admin.products.destroy', $tulip))->assertRedirect('/admin/products');
        $this->assertSoftDeleted($tulip);
        $this->get('/admin/products?view=archived')->assertSee('Crochet Tulip')->assertSee('Restore'); // also clears the flash message
        $this->get('/admin/products')->assertDontSee('Crochet Tulip');

        $this->patch(route('admin.products.restore', $tulip))->assertRedirect();
        $this->assertNotSoftDeleted($tulip);
    }

    public function test_low_stock_filter_and_search(): void
    {
        Product::where('slug', 'daisy-keychain')->update(['track_stock' => true, 'stock' => 1]);
        $this->actingAs($this->seller);

        $this->get('/admin/products?view=low')->assertSee('Daisy Keychain')->assertDontSee('Coin Purse');
        $this->get('/admin/products?q=purse')->assertSee('Coin Purse')->assertDontSee('Tote Bag');
        $this->get('/admin/products?category=flowers')->assertSee('Crochet Tulip')->assertDontSee('Tote Bag');
    }
}
