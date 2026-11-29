<?php

declare(strict_types=1);

namespace App\Core\Providers;

use App\Core\ModuleRegistry\ModuleRegistry;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
    }
}
