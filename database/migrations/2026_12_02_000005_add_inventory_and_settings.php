<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // false = made to order (always orderable); true = ready-made pieces, sold from stock
            $table->boolean('track_stock')->default(false)->after('ready_max_days');
            $table->unsignedInteger('stock')->default(0)->after('track_stock');
        });

        // Shop settings the owner can change in the admin (GCash, address…).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['track_stock', 'stock']);
        });
    }
};
