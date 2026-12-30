<?php

namespace App\Services;

use App\Models\BookshopItem;
use App\Models\BookshopSale;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookshopSaleService
{
    /**
     * @param  array{notes?: ?string, items: list<array{bookshop_item_id: int, quantity: int, rate?: mixed}>}  $data
     */
    public function record(array $data, User $user): BookshopSale
    {
        return DB::transaction(function () use ($data, $user) {
            $sale = BookshopSale::create([
                'business_date' => now()->toDateString(),
                'total_amount' => '0.00',
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $total = '0.00';

            foreach ($data['items'] as $index => $line) {
                $item = BookshopItem::query()->lockForUpdate()->find($line['bookshop_item_id']);

                if (! $item || ! $item->is_active) {
                    throw ValidationException::withMessages([
                        "items.$index.bookshop_item_id" => 'Yeh item inventory mein nahi mila.',
                    ]);
                }

                $qty = (int) $line['quantity'];
                if ($qty < 1) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => 'Quantity 1 ya us se zyada honi chahiye.',
                    ]);
                }

                if ($item->quantity < $qty) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => "{$item->name} ki stock sirf {$item->quantity} hai.",
                    ]);
                }

                $rate = isset($line['rate']) && $line['rate'] !== '' && $line['rate'] !== null
                    ? Money::of($line['rate'])
                    : Money::of($item->sale_price ?? 0);

                $lineTotal = Money::mul($rate, (string) $qty);
                $total = Money::add($total, $lineTotal);

                $item->decrement('quantity', $qty);

                $sale->items()->create([
                    'bookshop_item_id' => $item->id,
                    'item_name' => $item->specSummary() ? $item->name.' · '.$item->specSummary() : $item->name,
                    'quantity' => $qty,
                    'rate' => $rate,
                    'line_total' => $lineTotal,
                ]);
            }

            $sale->update(['total_amount' => $total]);

            return $sale->fresh('items');
        });
    }
}
