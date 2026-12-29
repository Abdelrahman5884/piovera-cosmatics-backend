<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_settings')) {
            return;
        }

        $now = now();

        DB::table('store_settings')->updateOrInsert(
            ['key' => 'instapay_handle'],
            [
                'group' => 'payment',
                'value' => 'mon33em2025@instapay',
                'type' => 'string',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        DB::table('store_settings')->updateOrInsert(
            ['key' => 'instapay_link'],
            [
                'group' => 'payment',
                'value' => 'https://ipn.eg/S/mon33em2025/instapay/5gD3sZ',
                'type' => 'string',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        DB::table('store_settings')
            ->where('key', 'instapay_number')
            ->where('value', '01028491560')
            ->update([
                'value' => '',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        // Non-destructive data migration; previous placeholder values are not restored.
    }
};
