<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftLabPayment extends Model
{
    protected $fillable = [
        'gift_lab_order_id',
        'entry_type',
        'amount',
        'created_by',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(GiftLabOrder::class, 'gift_lab_order_id');
    }

    public function label(): string
    {
        return $this->entry_type === 'advance' ? 'Advance' : 'Received';
    }
}
