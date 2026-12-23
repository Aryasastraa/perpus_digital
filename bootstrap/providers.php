<?php

use App\Core\Module\ModuleServiceProvider;
use App\Modules\Log\LogServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    ModuleServiceProvider::class,
    LogServiceProvider::class,
];
