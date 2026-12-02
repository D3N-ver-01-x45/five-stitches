<?php

namespace Tests\Feature\Shop;

use App\Models\User;
use App\Support\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_video_ad_files_are_in_the_repo(): void
    {
        $this->assertFileExists(public_path(ShopSettings::HOME_VIDEO));
        $this->assertFileExists(public_path(ShopSettings::HOME_VIDEO_POSTER));
        $this->assertLessThan(3 * 1024 * 1024, filesize(public_path(ShopSettings::HOME_VIDEO)), 'Keep the ad small for mobile data');
    }

    public function test_homepage_plays_the_ad_muted_with_controls(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('videos/five-stitches-ad.mp4')
            ->assertSee('videos/five-stitches-ad-poster.webp')
            ->assertSee('muted loop playsinline', false)
            ->assertSee('Sound on')
            ->assertSee('Pause video')
            ->assertSee('prefers-reduced-motion', false);
    }

    public function test_not_shown_on_search_or_category_results(): void
    {
        $this->get('/?q=tote')->assertOk()->assertDontSee('five-stitches-ad.mp4');
        $this->get('/?category=bags')->assertOk()->assertDontSee('five-stitches-ad.mp4');
    }

    public function test_admin_can_switch_it_off_and_on(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings')->assertSee('Show the video ad on the homepage');

        $this->put('/admin/settings', ['show_home_video' => '0'])->assertRedirect('/admin/settings');
        $this->get('/')->assertDontSee('five-stitches-ad.mp4');

        // Saving other settings without the switch keeps it as it was.
        $this->put('/admin/settings', ['shop_contact' => 'fb.com/fivestitches']);
        $this->get('/')->assertDontSee('five-stitches-ad.mp4');

        $this->put('/admin/settings', ['show_home_video' => '1']);
        $this->get('/')->assertSee('five-stitches-ad.mp4');
    }
}
