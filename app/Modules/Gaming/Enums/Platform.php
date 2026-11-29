<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum Platform: string
{
    case PS4 = 'PS4';
    case PS5 = 'PS5';
    case Steam = 'Steam';
    case Switch = 'Switch';

    public function label(): string
    {
        return match ($this) {
            Platform::PS4 => 'PlayStation 4',
            Platform::PS5 => 'PlayStation 5',
            Platform::Steam => 'Steam',
            Platform::Switch => 'Nintendo Switch',
        };
    }

    public function isPlayStation(): bool
    {
        return match ($this) {
            Platform::PS4, Platform::PS5 => true,
            default => false,
        };
    }
}
