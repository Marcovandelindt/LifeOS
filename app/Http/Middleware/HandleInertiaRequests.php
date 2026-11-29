<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\ModuleRegistry\ModuleRegistry;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $registry = app(ModuleRegistry::class);

        return [
            ...parent::share($request),
            'navigation' => $registry->navigationItems(),
        ];
    }
}
