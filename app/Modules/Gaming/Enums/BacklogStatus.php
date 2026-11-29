<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Enums;

enum BacklogStatus: string
{
    case Playing = 'playing';
    case Backlog = 'backlog';
    case Completed = 'completed';
    case Dropped = 'dropped';
    case Wishlist = 'wishlist';

    public function label(): string
    {
        return match ($this) {
            BacklogStatus::Playing => 'Playing',
            BacklogStatus::Backlog => 'Backlog',
            BacklogStatus::Completed => 'Completed',
            BacklogStatus::Dropped => 'Dropped',
            BacklogStatus::Wishlist => 'Wishlist',
        };
    }
}
