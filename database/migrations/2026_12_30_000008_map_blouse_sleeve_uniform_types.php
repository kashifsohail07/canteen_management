<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bookshop_items')->where('uniform_type', 'blouse')->update([
            'uniform_type' => 'blouse_full_sleeves',
            'name' => 'Blouse Full Sleeves',
        ]);
        DB::table('bookshop_items')->where('uniform_type', 'full_sleeves')->update([
            'uniform_type' => 'blouse_full_sleeves',
            'name' => 'Blouse Full Sleeves',
        ]);
        DB::table('bookshop_items')->where('uniform_type', 'half_sleeves')->update([
            'uniform_type' => 'blouse_half_sleeves',
            'name' => 'Blouse Half Sleeves',
        ]);
    }

    public function down(): void
    {
        DB::table('bookshop_items')->where('uniform_type', 'blouse_full_sleeves')->update([
            'uniform_type' => 'full_sleeves',
            'name' => 'Full Sleeves',
        ]);
        DB::table('bookshop_items')->where('uniform_type', 'blouse_half_sleeves')->update([
            'uniform_type' => 'half_sleeves',
            'name' => 'Half Sleeves',
        ]);
    }
};
