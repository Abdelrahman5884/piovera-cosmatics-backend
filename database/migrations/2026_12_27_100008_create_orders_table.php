<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->boolean('stock_deducted')->default(false);

            // Customer & shipping info
            $table->string('customer_name', 180);
            $table->string('customer_phone', 20)->index();
            $table->string('customer_backup_phone', 20)->nullable();
            $table->foreignId('shipping_zone_id')->nullable()->constrained('shipping_zones')->nullOnDelete();
            $table->string('governorate', 120)->index();
            $table->string('city', 150);
            $table->text('address');
            $table->text('notes')->nullable();

            // Pricing snapshot
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 64)->nullable();
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            // Payment verification info
            $table->string('payment_method', 32)->index();
            $table->string('payment_sender_identifier', 180);
            $table->longText('payment_receipt_path')->nullable();
            $table->string('payment_receipt_name', 255)->nullable();

            // Fulfillment timeline & delivery feedback
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedTinyInteger('delivery_rating')->nullable();
            $table->text('delivery_note')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['payment_method', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained('bundles')->nullOnDelete();
            $table->string('item_code', 64)->nullable();
            $table->string('name', 220);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->string('image', 500)->nullable();
            $table->boolean('is_bundle')->default(false);
            $table->json('bundle_product_ids')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
