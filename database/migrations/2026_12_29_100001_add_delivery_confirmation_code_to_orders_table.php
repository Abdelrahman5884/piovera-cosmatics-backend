<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('delivery_confirmation_code', 32)
                ->nullable()
                ->after('order_code')
                ->index();
        });

        // Backfill existing orders with a unique 6-digit confirmation code
        DB::table('orders')
            ->whereNull('delivery_confirmation_code')
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['delivery_confirmation_code' => $code]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['delivery_confirmation_code']);
            $table->dropColumn('delivery_confirmation_code');
        });
    }
};
