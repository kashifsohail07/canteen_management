<?php

namespace App\Enums;

enum BookshopCategory: string
{
    case Books = 'books';
    case Copies = 'copies';
    case Uniform = 'uniform';
    case Shoes = 'shoes';
    case Stationery = 'stationery';

    public function label(): string
    {
        return match ($this) {
            self::Books => 'Books',
            self::Copies => 'Copies',
            self::Uniform => 'Uniform',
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
            self::Shoes => 'bi-bag-fill',
            self::Stationery => 'bi-pencil-fill',
        };
    }
}
