<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookshop_items', function (Blueprint $table) {
            $table->string('size', 40)->nullable()->after('details');
            $table->string('gender', 20)->nullable()->after('size');
            $table->string('school', 120)->nullable()->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('bookshop_items', function (Blueprint $table) {
            $table->dropColumn(['size', 'gender', 'school']);
        });
    }
};
