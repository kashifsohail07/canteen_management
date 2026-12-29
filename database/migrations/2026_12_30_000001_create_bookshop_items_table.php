<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookshop_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category'); // books, copies, uniform, shoes, stationery
            $table->string('details')->nullable(); // class, size, pages, colour…
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('cost_price', 14, 2)->nullable();
            $table->decimal('sale_price', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
            $table->index('category');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookshop_items');
    }
};
