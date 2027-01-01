<?php

namespace App\Enums;

enum BookshopShoeSizeGroup: string
{
    case Kids = 'kids';
    case Adult = 'adult';

    public function label(): string
    {
        return match ($this) {
            self::Kids => 'Kids',
            self::Adult => 'Adult',
        };
    }
}
