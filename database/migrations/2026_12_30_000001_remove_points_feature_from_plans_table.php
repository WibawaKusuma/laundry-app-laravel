<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plans')) {
            return;
        }

        $plans = DB::table('plans')->get(['id', 'allowed_features']);
        foreach ($plans as $plan) {
            $features = json_decode((string) $plan->allowed_features, true);
            if (!is_array($features)) {
                continue;
            }

            $filtered = array_values(array_filter($features, fn ($f) => $f !== 'points'));
            if (count($filtered) !== count($features)) {
                DB::table('plans')->where('id', $plan->id)->update([
                    'allowed_features' => json_encode($filtered),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('plans')) {
            return;
        }

        $enterprise = DB::table('plans')->where('code', 'enterprise')->first(['id', 'allowed_features']);
        if (!$enterprise) {
            return;
        }

        $features = json_decode((string) $enterprise->allowed_features, true);
        if (!is_array($features)) {
            $features = [];
        }

        if (!in_array('points', $features, true)) {
            $features[] = 'points';
            DB::table('plans')->where('id', $enterprise->id)->update([
                'allowed_features' => json_encode(array_values($features)),
                'updated_at' => now(),
            ]);
        }
    }
};
