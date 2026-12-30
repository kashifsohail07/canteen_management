<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookshop_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('bookshop_items', function (Blueprint $table) {
            $table->foreignId('bookshop_school_id')->nullable()->after('school')->constrained('bookshop_schools')->nullOnDelete();
        });

        $names = DB::table('bookshop_items')
            ->whereNotNull('school')
            ->where('school', '!=', '')
            ->distinct()
            ->pluck('school');

        foreach ($names as $name) {
            $id = DB::table('bookshop_schools')->insertGetId([
                'name' => $name,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('bookshop_items')->where('school', $name)->update(['bookshop_school_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('bookshop_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bookshop_school_id');
        });
        Schema::dropIfExists('bookshop_schools');
    }
};
