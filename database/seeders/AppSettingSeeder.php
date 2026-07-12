<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['group' => 'company', 'key' => 'company_name', 'value' => 'IS LAUNDRY', 'type' => 'string', 'is_public' => true],
            ['group' => 'company', 'key' => 'company_address', 'value' => 'Jln. Antasura Darmasaba, Badung', 'type' => 'string', 'is_public' => true],
            ['group' => 'company', 'key' => 'company_phone', 'value' => '0859-2557-7677', 'type' => 'string', 'is_public' => true],
            ['group' => 'company', 'key' => 'company_tagline', 'value' => 'Bersih, Cepat, Rapi', 'type' => 'string', 'is_public' => true],
            ['group' => 'member', 'key' => 'member_reward_points_threshold', 'value' => '8', 'type' => 'integer', 'is_public' => false],
            ['group' => 'member', 'key' => 'member_reward_free_qty', 'value' => '3', 'type' => 'decimal', 'is_public' => false],
        ];

        foreach ($settings as $setting) {
            AppSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }
}
