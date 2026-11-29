<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum PlayMode: string
{
    case SinglePlayer = 'single_player';
    case Multiplayer = 'multiplayer';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            PlayMode::SinglePlayer => 'Single player',
            PlayMode::Multiplayer => 'Multiplayer',
            PlayMode::Both => 'Both',
        };
    }
}
