<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['group' => 'shipping', 'key' => 'free_shipping_threshold', 'value' => '1200', 'type' => 'float'],
            ['group' => 'payment', 'key' => 'vodafone_cash_number', 'value' => '01028491560', 'type' => 'string'],
            ['group' => 'payment', 'key' => 'vodafone_cash_name', 'value' => 'PIOVERA — محفظة بيوفيرا', 'type' => 'string'],
            ['group' => 'payment', 'key' => 'instapay_handle', 'value' => 'piovera.cosmatics@instapay', 'type' => 'string'],
            ['group' => 'payment', 'key' => 'instapay_number', 'value' => '01028491560', 'type' => 'string'],
            ['group' => 'payment', 'key' => 'instapay_name', 'value' => 'PIOVERA Maison de Soin', 'type' => 'string'],
            ['group' => 'payment', 'key' => 'instapay_link', 'value' => 'https://ipn.eg/S/piovera.cosmatics/instapay', 'type' => 'string'],
        ];

        foreach ($settings as $setting) {
            StoreSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
