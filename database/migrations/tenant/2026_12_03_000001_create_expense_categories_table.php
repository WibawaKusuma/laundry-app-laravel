<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $defaults = [
            'Operasional',
            'Deterjen & Plastik',
            'Pewangi & Kimia',
            'Listrik & Air',
            'Gaji & Bonus',
            'Perawatan Mesin',
            'Lain-lain',
        ];

        $now = now();
        foreach ($defaults as $name) {
            DB::table('expense_categories')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
