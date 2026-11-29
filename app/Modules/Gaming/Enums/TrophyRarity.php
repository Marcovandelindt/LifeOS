<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum TrophyRarity: int
{
    case UltraRare = 0;
    case VeryRare = 1;
    case Rare = 2;
    case Uncommon = 3;
    case Common = 4;

    public function label(): string
    {
        return match ($this) {
            TrophyRarity::UltraRare => 'Ultra Rare',
            TrophyRarity::VeryRare => 'Very Rare',
            TrophyRarity::Rare => 'Rare',
            TrophyRarity::Uncommon => 'Uncommon',
            TrophyRarity::Common => 'Common',
        };
    }
}
