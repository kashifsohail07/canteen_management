<?php

namespace App\Enums;

enum BookshopCategory: string
{
    case Books = 'books';
    case Copies = 'copies';
    case Uniform = 'uniform';
    case Sweater = 'sweater';
    case Shoes = 'shoes';
    case Stationery = 'stationery';

    public function label(): string
    {
        return match ($this) {
            self::Books => 'Books',
            self::Copies => 'Copies',
            self::Uniform => 'Uniform',
            self::Sweater => 'Sweater',
            self::Shoes => 'Shoes',
            self::Stationery => 'Stationery',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Books => 'bi-journal-bookmark-fill',
            self::Copies => 'bi-journals',
            self::Uniform => 'bi-person-badge-fill',
            self::Sweater => 'bi-layers-fill',
            self::Shoes => 'bi-bag-fill',
            self::Stationery => 'bi-pencil-fill',
        };
    }

    /** Uniform and sweater are tracked by size, gender and school — not class. */
    public function usesApparelSpecs(): bool
    {
        return $this === self::Uniform || $this === self::Sweater;
    }

    public function usesShoeSpecs(): bool
    {
        return $this === self::Shoes;
    }

    public function usesGender(): bool
    {
        return $this->usesApparelSpecs() || $this->usesShoeSpecs();
    }

    public function usesSize(): bool
    {
        return $this->usesApparelSpecs() || $this->usesShoeSpecs();
    }

    public function hidesName(): bool
    {
        return $this === self::Uniform || $this === self::Sweater || $this === self::Shoes;
    }

    public function usesClass(): bool
    {
        return $this === self::Books;
    }
}
