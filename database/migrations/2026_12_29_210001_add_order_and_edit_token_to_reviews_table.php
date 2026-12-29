<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (! Schema::hasColumn('reviews', 'order_id')) {
                $table->foreignId('order_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('orders')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('reviews', 'order_code')) {
                $table->string('order_code', 32)
                    ->nullable()
                    ->after('order_id')
                    ->index();
            }

            if (! Schema::hasColumn('reviews', 'customer_phone')) {
                $table->string('customer_phone', 32)
                    ->nullable()
                    ->after('customer_name')
                    ->index();
            }

            if (! Schema::hasColumn('reviews', 'edit_token')) {
                $table->string('edit_token', 64)
                    ->nullable()
                    ->unique()
                    ->after('display_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (Schema::hasColumn('reviews', 'edit_token')) {
                $table->dropUnique(['edit_token']);
                $table->dropColumn('edit_token');
            }
            if (Schema::hasColumn('reviews', 'customer_phone')) {
                $table->dropIndex(['customer_phone']);
                $table->dropColumn('customer_phone');
            }
            if (Schema::hasColumn('reviews', 'order_code')) {
                $table->dropIndex(['order_code']);
                $table->dropColumn('order_code');
            }
            if (Schema::hasColumn('reviews', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
        });
    }
};
