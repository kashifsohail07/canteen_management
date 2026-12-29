<?php

namespace App\Models;

use App\Enums\BookshopCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookshopItem extends Model
{
    protected $fillable = [
        'name',
        'category',
        'details',
        'quantity',
        'cost_price',
        'sale_price',
        'notes',
        'image_path',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => BookshopCategory::class,
            'quantity' => 'integer',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasImage(): bool
    {
        return filled($this->image_path);
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }
}
