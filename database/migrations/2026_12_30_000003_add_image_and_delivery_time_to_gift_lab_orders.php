<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gift_lab_orders', function (Blueprint $table) {
            $table->time('delivery_time')->nullable()->after('delivery_date');
            $table->string('image_path')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('gift_lab_orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_time', 'image_path']);
        });
    }
};
