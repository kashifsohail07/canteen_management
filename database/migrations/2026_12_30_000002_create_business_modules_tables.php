<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookshop_sales', function (Blueprint $table) {
            $table->id();
            $table->date('business_date');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('business_date');
        });

        Schema::create('bookshop_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bookshop_sale_id')->constrained('bookshop_sales')->cascadeOnDelete();
            $table->foreignId('bookshop_item_id')->nullable()->constrained('bookshop_items')->nullOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('gift_lab_orders', function (Blueprint $table) {
            $table->id();
            $table->date('order_date');
            $table->string('customer_name');
            $table->string('phone')->nullable();
            $table->string('details')->nullable();
            $table->decimal('total_amount', 14, 2);
            $table->decimal('advance_amount', 14, 2)->default(0);
            $table->decimal('remaining_amount', 14, 2)->default(0);
            $table->date('delivery_date');
            $table->string('status')->default('pending'); // pending, delivered, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('order_date');
            $table->index('delivery_date');
            $table->index('status');
        });

        Schema::create('iads_students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('class_name')->nullable();
            $table->decimal('monthly_fee', 14, 2)->default(0);
            $table->decimal('current_balance', 14, 2)->default(0); // positive = fees remaining
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('iads_fee_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iads_student_id')->constrained('iads_students')->cascadeOnDelete();
            $table->string('entry_type'); // charge, payment
            $table->string('fee_month')->nullable(); // YYYY-MM
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['iads_student_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iads_fee_entries');
        Schema::dropIfExists('iads_students');
        Schema::dropIfExists('gift_lab_orders');
        Schema::dropIfExists('bookshop_sale_items');
        Schema::dropIfExists('bookshop_sales');
    }
};
