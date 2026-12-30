<?php

namespace App\Enums;

enum BookshopGender: string
{
    case Boys = 'boys';
    case Girls = 'girls';

    public function label(): string
    {
        return match ($this) {
            self::Boys => 'Boys',
            self::Girls => 'Girls',
        };
    }
}
