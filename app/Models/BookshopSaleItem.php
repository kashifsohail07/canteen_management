<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookshopSaleItem extends Model
{
    protected $fillable = [
        'bookshop_sale_id',
        'bookshop_item_id',
        'item_name',
        'quantity',
        'rate',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'rate' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(BookshopSale::class, 'bookshop_sale_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BookshopItem::class, 'bookshop_item_id');
    }
}
