<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AppSettingSeeder::class,
            LaundryMasterSeeder::class,
            ExpenseCategorySeeder::class,
            PromotionRuleSeeder::class,
        ]);

        $users = [
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'email' => 'admin@islaundry.local',
                'role' => 'admin',
                'password' => 'admin12345',
            ],
            [
                'name' => 'Staff Kasir',
                'username' => 'kasir',
                'email' => 'kasir@islaundry.local',
                'role' => 'kasir',
                'password' => 'kasir12345',
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['username' => $user['username']],
                [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'is_active' => true,
                    'password' => Hash::make($user['password']),
                ],
            );
        }
    }
}
