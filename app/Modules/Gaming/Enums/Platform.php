<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum Platform: string
{
    case PS3 = 'PS3';
    case PS4 = 'PS4';
    case PS5 = 'PS5';
    case PSVita = 'PSVita';
    case Steam = 'Steam';
    case Switch = 'Switch';

    public function label(): string
    {
        return match ($this) {
            Platform::PS3 => 'PlayStation 3',
            Platform::PS4 => 'PlayStation 4',
            Platform::PS5 => 'PlayStation 5',
            Platform::PSVita => 'PlayStation Vita',
            Platform::Steam => 'Steam',
            Platform::Switch => 'Nintendo Switch',
        };
    }

    public function isPlayStation(): bool
    {
        return match ($this) {
            Platform::PS3, Platform::PS4, Platform::PS5, Platform::PSVita => true,
            default => false,
        };
    }

    public static function fromTrackerString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'ps3' => self::PS3,
            'ps4' => self::PS4,
            'ps5' => self::PS5,
            'ps vita', 'psvita', 'vita' => self::PSVita,
            'steam' => self::Steam,
            'nintendo switch', 'switch' => self::Switch,
            default => self::PS4,
        };
    }
}
