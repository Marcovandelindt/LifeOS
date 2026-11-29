<?php

declare(strict_types=1);

namespace App\Core\ModuleRegistry;

use App\Core\Search\SearchProvider;

final class ModuleRegistry
{
    /** @var list<array{label: string, url: string, icon: string}> */
    private array $navigationItems = [];

    /** @var list<SearchProvider> */
    private array $searchProviders = [];

    /** @var list<array{module: string, label: string, component: string}> */
    private array $dashboardWidgets = [];

    public function registerNavigation(string $label, string $url, string $icon): void
    {
        $this->navigationItems[] = ['label' => $label, 'url' => $url, 'icon' => $icon];
    }

    /** @return list<array{label: string, url: string, icon: string}> */
    public function navigationItems(): array
    {
        return $this->navigationItems;
    }

    public function registerSearchProvider(SearchProvider $provider): void
    {
        $this->searchProviders[] = $provider;
    }

    /** @return list<SearchProvider> */
    public function searchProviders(): array
    {
        return $this->searchProviders;
    }

    public function registerDashboardWidget(string $module, string $label, string $component): void
    {
        $this->dashboardWidgets[] = ['module' => $module, 'label' => $label, 'component' => $component];
    }

    /** @return list<array{module: string, label: string, component: string}> */
    public function dashboardWidgets(): array
    {
        return $this->dashboardWidgets;
    }
}
