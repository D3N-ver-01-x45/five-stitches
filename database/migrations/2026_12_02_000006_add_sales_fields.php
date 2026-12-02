<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // When the order was released to the customer. Sales are counted in this month.
            $table->timestamp('shipped_at')->nullable()->index()->after('status');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Copied from the product at order time, for "sales by category".
            $table->string('category', 20)->nullable()->after('product_name');
        });

        // Orders that were already shipped: use their last update as the ship date.
        DB::table('orders')->where('status', 'shipped')->whereNull('shipped_at')->update(['shipped_at' => DB::raw('updated_at')]);

        // Existing items: take the category from a product with the same name, else guess from the name.
        $categories = DB::table('products')->pluck('category', 'name');
        DB::table('order_items')->whereNull('category')->orderBy('id')->each(function ($item) use ($categories) {
            DB::table('order_items')->where('id', $item->id)->update([
                'category' => $categories[$item->product_name] ?? self::guess($item->product_name),
            ]);
        });
    }

    public static function guess(string $name): ?string
    {
        $name = strtolower($name);

        return match (true) {
            str_contains($name, 'bag'), str_contains($name, 'tote'), str_contains($name, 'sling') => 'bags',
            str_contains($name, 'pouch'), str_contains($name, 'purse') => 'pouches',
            str_contains($name, 'keychain') => 'keychains',
            str_contains($name, 'flower'), str_contains($name, 'tulip'), str_contains($name, 'rose'),
            str_contains($name, 'sunflower'), str_contains($name, 'bouquet') => 'flowers',
            default => null,
        };
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('category'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['shipped_at']);
            $table->dropColumn('shipped_at');
        });
    }
};
