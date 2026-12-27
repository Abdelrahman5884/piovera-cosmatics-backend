<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 200);
            $table->string('english_name', 200)->nullable();
            $table->string('slug', 220)->unique();
            $table->text('short_description')->nullable();
            $table->longText('full_description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('old_price', 10, 2)->nullable();
            $table->unsignedInteger('stock')->default(0)->index();
            $table->string('size', 80)->nullable();
            $table->string('hair_type', 255)->nullable();
            $table->json('ingredients')->nullable();
            $table->json('usage_steps')->nullable();
            $table->string('image', 500)->nullable();
            $table->json('gallery')->nullable();
            $table->string('badge', 120)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('featured')->default(false)->index();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'featured']);
            $table->index(['category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
