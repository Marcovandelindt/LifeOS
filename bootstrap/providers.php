<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    DashboardServiceProvider::class,
];
