<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * LOCAL DEVELOPMENT ONLY. The demo accounts below have a public password,
     * so never run this seeder on the live site.
     */
    public function run(): void
    {
        foreach ([
            ['admin@fivestitches.test', 'Five Stitches Admin', UserRole::Admin],
            ['seller@fivestitches.test', 'Five Stitches Seller', UserRole::Seller],
            ['buyer@fivestitches.test', 'Demo Buyer', UserRole::Buyer],
        ] as [$email, $name, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password')],
            );
            // role and email_verified_at are not mass-assignable, so set them directly.
            $user->forceFill(['role' => $role, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        }

        $this->call(ProductSeeder::class);

        // Demo inventory: keychains are ready-made and sold from stock.
        Product::where('slug', 'daisy-keychain')->where('track_stock', false)->update(['track_stock' => true, 'stock' => 8]);

        if (Order::count() === 0) {
            // A year of demo sales for the Sales page: a few shipped orders every month, growing.
            foreach (range(12, 1) as $monthsAgo) {
                $month = now()->subMonthsNoOverflow($monthsAgo);
                $count = max(2, 9 - (int) ceil($monthsAgo / 2)) + fake()->numberBetween(0, 2);

                for ($i = 0; $i < $count; $i++) {
                    $shipped = $month->copy()->startOfMonth()->addDays(fake()->numberBetween(0, $month->daysInMonth - 1))->setTime(14, 0);
                    Order::factory()->status(OrderStatus::Shipped)->create([
                        'created_at' => $shipped->copy()->subDays(fake()->numberBetween(2, 7)),
                        'shipped_at' => $shipped,
                    ]);
                }
            }

            Order::factory()->count(6)->status(OrderStatus::Shipped)->create(['created_at' => now()->subDays(12), 'shipped_at' => now()->subDays(fake()->numberBetween(0, min(10, now()->day - 1)))]);
            Order::factory()->count(5)->status(OrderStatus::BeingCrocheted)->create(['created_at' => now()->subDays(4)]);
            Order::factory()->count(4)->create(['created_at' => now()->subDay()]);
        }
    }
}
