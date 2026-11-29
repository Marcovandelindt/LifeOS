<?php

declare(strict_types=1);

namespace App\Core\ModuleRegistry;

final class ModuleRegistry
{
    /** @var list<array{label: string, url: string, icon: string}> */
    private array $navigationItems = [];

    public function registerNavigation(string $label, string $url, string $icon): void
    {
        $this->navigationItems[] = ['label' => $label, 'url' => $url, 'icon' => $icon];
    }

    /** @return list<array{label: string, url: string, icon: string}> */
    public function navigationItems(): array
    {
        return $this->navigationItems;
    }
}
