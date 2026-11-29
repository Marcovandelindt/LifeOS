<?php

declare(strict_types=1);

namespace App\Modules\Gaming;

use App\Core\ModuleRegistry\ModuleRegistry;
use App\Modules\Gaming\Events\GameCompleted;
use App\Modules\Gaming\Events\GameStarted;
use App\Modules\Gaming\Listeners\WriteGameCompletedToTimeline;
use App\Modules\Gaming\Listeners\WriteGameStartedToTimeline;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class GamingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        $registry = $this->app->make(ModuleRegistry::class);

        $registry->registerNavigation(
            label: 'Gaming',
            url: '/gaming',
            icon: 'gamepad-2',
        );

        $registry->registerDashboardWidget(
            module: 'gaming',
            label: 'Recently Played',
            component: 'Gaming/Widgets/RecentlyPlayed',
        );

        Event::listen(GameStarted::class, WriteGameStartedToTimeline::class);
        Event::listen(GameCompleted::class, WriteGameCompletedToTimeline::class);
    }
}
