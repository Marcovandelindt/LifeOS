<?php

declare(strict_types=1);

namespace App\Modules\Sandbox;

use App\Core\ModuleRegistry\ModuleRegistry;
use Illuminate\Support\ServiceProvider;

final class SandboxServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(ModuleRegistry::class)->registerNavigation(
            label: 'Sandbox',
            url: '/sandbox',
            icon: 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.78 0-2.674-2.153-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
        );

        $this->loadRoutesFrom(__DIR__.'/routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
