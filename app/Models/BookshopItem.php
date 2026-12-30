<?php

namespace App\Models;

use App\Enums\BookshopCategory;
use App\Enums\BookshopGender;
use App\Enums\BookshopShoeQuality;
use App\Enums\BookshopUniformType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookshopItem extends Model
{
    /** Common school uniform / sweater sizes. Staff can still type another size. */
    public const SIZE_OPTIONS = [
        '22', '24', '26', '28', '30', '32', '34', '36', '38', '40',
        'S', 'M', 'L', 'XL', 'XXL',
    ];

    protected $fillable = [
        'name',
        'category',
        'details',
        'size',
        'gender',
        'uniform_type',
        'quality',
        'school',
        'bookshop_school_id',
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
            'gender' => BookshopGender::class,
            'uniform_type' => BookshopUniformType::class,
            'quality' => BookshopShoeQuality::class,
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

    public function schoolRecord(): BelongsTo
    {
        return $this->belongsTo(BookshopSchool::class, 'bookshop_school_id');
    }

    public static function sweaterName(): string
    {
        return 'Sweater';
    }

    public static function uniformName(?BookshopUniformType $type): string
    {
        return $type?->label() ?? 'Uniform';
    }

    public static function shoesName(): string
    {
        return 'Shoes';
    }

    public function hasImage(): bool
    {
        return filled($this->image_path);
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    public function usesApparelSpecs(): bool
    {
        return $this->category?->usesApparelSpecs() ?? false;
    }

    public function usesShoeSpecs(): bool
    {
        return $this->category?->usesShoeSpecs() ?? false;
    }

    /** Size / gender / school for uniform, sweater and shoes; otherwise the free-text details. */
    public function specSummary(): ?string
    {
        if ($this->usesApparelSpecs() || $this->usesShoeSpecs()) {
            $parts = array_filter([
                filled($this->size) ? 'Size '.$this->size : null,
                $this->gender?->label(),
                $this->quality?->label(),
                $this->school,
            ]);

            if ($parts !== []) {
                return implode(' · ', $parts);
            }
        }

        return filled($this->details) ? $this->details : null;
    }
}
