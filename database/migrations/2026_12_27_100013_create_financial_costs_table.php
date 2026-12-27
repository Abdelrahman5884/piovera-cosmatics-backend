<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_costs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('title', 200);
            $table->string('category', 40)->default('other')->index();
            $table->decimal('amount', 12, 2);
            $table->date('cost_date')->index();
            $table->boolean('is_recurring')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'cost_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_costs');
    }
};
