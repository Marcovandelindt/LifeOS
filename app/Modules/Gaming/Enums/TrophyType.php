<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum TrophyType: string
{
    case Platinum = 'platinum';
    case Gold = 'gold';
    case Silver = 'silver';
    case Bronze = 'bronze';

    public function label(): string
    {
        return match ($this) {
            TrophyType::Platinum => 'Platinum',
            TrophyType::Gold => 'Gold',
            TrophyType::Silver => 'Silver',
            TrophyType::Bronze => 'Bronze',
        };
    }

    public function sortOrder(): int
    {
        return match ($this) {
            TrophyType::Platinum => 0,
            TrophyType::Gold => 1,
            TrophyType::Silver => 2,
            TrophyType::Bronze => 3,
        };
    }
}
