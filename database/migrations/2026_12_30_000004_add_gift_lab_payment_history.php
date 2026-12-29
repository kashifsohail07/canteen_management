<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gift_lab_orders', function (Blueprint $table) {
            $table->decimal('paid_amount', 14, 2)->default(0)->after('advance_amount');
        });

        Schema::create('gift_lab_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_lab_order_id')->constrained('gift_lab_orders')->cascadeOnDelete();
            $table->string('entry_type'); // advance, received
            $table->decimal('amount', 14, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['gift_lab_order_id', 'recorded_at']);
        });

        $this->repairInflatedAdvances();
        $this->backfillPaymentRows();
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_lab_payments');

        Schema::table('gift_lab_orders', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });
    }

    private function repairInflatedAdvances(): void
    {
        // Later receipts were previously added into advance. Restore the original booking advance
        // for live orders that were already settled that way.
        $fixes = [
            ['total' => '3000.00', 'advance' => '3000.00', 'remaining' => '0.00', 'original_advance' => '500.00'],
            ['total' => '5000.00', 'advance' => '5000.00', 'remaining' => '0.00', 'original_advance' => '1000.00'],
        ];

        foreach ($fixes as $fix) {
            $orders = DB::table('gift_lab_orders')
                ->where('total_amount', $fix['total'])
                ->where('advance_amount', $fix['advance'])
                ->where('remaining_amount', $fix['remaining'])
                ->get(['id']);

            foreach ($orders as $order) {
                $paid = bcsub($fix['total'], $fix['original_advance'], 2);
                DB::table('gift_lab_orders')->where('id', $order->id)->update([
                    'advance_amount' => $fix['original_advance'],
                    'paid_amount' => $paid,
                ]);
            }
        }
    }

    private function backfillPaymentRows(): void
    {
        $now = now();

        foreach (DB::table('gift_lab_orders')->orderBy('id')->get() as $order) {
            if (bccomp((string) $order->advance_amount, '0', 2) > 0) {
                DB::table('gift_lab_payments')->insert([
                    'gift_lab_order_id' => $order->id,
                    'entry_type' => 'advance',
                    'amount' => $order->advance_amount,
                    'created_by' => $order->created_by,
                    'recorded_at' => $order->created_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (bccomp((string) $order->paid_amount, '0', 2) > 0) {
                DB::table('gift_lab_payments')->insert([
                    'gift_lab_order_id' => $order->id,
                    'entry_type' => 'received',
                    'amount' => $order->paid_amount,
                    'created_by' => $order->created_by,
                    'recorded_at' => $order->updated_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
