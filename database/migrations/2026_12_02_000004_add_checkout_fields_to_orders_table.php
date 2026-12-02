<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Secret part of the buyer's order link (/order/<token>), so guests can
            // see their own order without anyone guessing FS-001, FS-002…
            $table->string('access_token', 40)->nullable()->unique()->after('order_number');
            // GCash reference number the buyer typed after paying.
            $table->string('payment_reference', 40)->nullable()->after('down_payment_paid');
            $table->timestamp('payment_reference_at')->nullable()->after('payment_reference');
        });

        // Orders made before this migration get a token too.
        DB::table('orders')->whereNull('access_token')->orderBy('id')->each(function ($order) {
            DB::table('orders')->where('id', $order->id)->update(['access_token' => Str::random(32)]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['access_token']);
            $table->dropColumn(['access_token', 'payment_reference', 'payment_reference_at']);
        });
    }
};
