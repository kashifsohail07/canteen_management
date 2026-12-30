<?php

namespace App\Enums;

enum BookshopUniformType: string
{
    case Shirt = 'shirt';
    case Pant = 'pant';
    case Skirt = 'skirt';
    case BlouseFullSleeves = 'blouse_full_sleeves';
    case BlouseHalfSleeves = 'blouse_half_sleeves';
    case Shalwar = 'shalwar';
    case ScarfSmall = 'scarf_small';
    case ScarfLarge = 'scarf_large';
    case Dupatta = 'dupatta';
    case DupattaPiping = 'dupatta_piping';

    public function label(): string
    {
        return match ($this) {
            self::Shirt => 'Shirt',
            self::Pant => 'Pant',
            self::Skirt => 'Skirt',
            self::BlouseFullSleeves => 'Blouse Full Sleeves',
            self::BlouseHalfSleeves => 'Blouse Half Sleeves',
            self::Shalwar => 'Shalwar',
            self::ScarfSmall => 'Scarf Small',
            self::ScarfLarge => 'Scarf Large',
            self::Dupatta => 'Dupatta',
            self::DupattaPiping => 'Dupatta Piping',
        };
    }

    public function gender(): BookshopGender
    {
        return match ($this) {
            self::Shirt, self::Pant => BookshopGender::Boys,
            self::Skirt,
            self::BlouseFullSleeves,
            self::BlouseHalfSleeves,
            self::Shalwar,
            self::ScarfSmall,
            self::ScarfLarge,
            self::Dupatta,
            self::DupattaPiping => BookshopGender::Girls,
        };
    }

    /** @return list<self> */
    public static function forGender(?BookshopGender $gender): array
    {
        if ($gender === null) {
            return [];
        }

        return array_values(array_filter(
            self::cases(),
            fn (self $type) => $type->gender() === $gender,
        ));
    }
}
