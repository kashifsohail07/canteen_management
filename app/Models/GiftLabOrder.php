<?php

namespace App\Models;

use App\Enums\GiftLabOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class GiftLabOrder extends Model
{
    protected $fillable = [
        'order_date',
        'customer_name',
        'phone',
        'details',
        'total_amount',
        'advance_amount',
        'paid_amount',
        'remaining_amount',
        'delivery_date',
        'delivery_time',
        'status',
        'notes',
        'image_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'delivery_date' => 'date',
            'total_amount' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'status' => GiftLabOrderStatus::class,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(GiftLabPayment::class)->orderBy('recorded_at')->orderBy('id');
    }

    public function isPending(): bool
    {
        return $this->status === GiftLabOrderStatus::Pending;
    }

    public function isDelivered(): bool
    {
        return $this->status === GiftLabOrderStatus::Delivered;
    }

    public function hasImage(): bool
    {
        return filled($this->image_path);
    }

    public function deliveryTimeLabel(): ?string
    {
        if (! $this->delivery_time) {
            return null;
        }

        return Carbon::parse($this->delivery_time)->format('h:i A');
    }

    public function deliveryLabel(): string
    {
        $label = $this->delivery_date->format('d M Y');
        $time = $this->deliveryTimeLabel();

        return $time ? $label.' · '.$time : $label;
    }

    public static function todayPendingAlerts(): Builder
    {
        return static::query()
            ->where('status', GiftLabOrderStatus::Pending)
            ->whereDate('delivery_date', now()->toDateString())
            ->orderBy('delivery_time')
            ->orderBy('customer_name');
    }
}
