<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Modules\Sandbox\SandboxServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    CoreServiceProvider::class,
    DashboardServiceProvider::class,
    SandboxServiceProvider::class,
    AppServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
