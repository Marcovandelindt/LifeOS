<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    CoreServiceProvider::class,
    DashboardServiceProvider::class,
    AppServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
