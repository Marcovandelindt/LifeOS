<?php

declare(strict_types=1);

arch('PHP files use strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('Core does not import from modules')
    ->expect('App\Core')
    ->not->toUse('App\Modules');
