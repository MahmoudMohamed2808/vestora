<?php

use App\Providers\AppServiceProvider;
use App\Providers\ErpServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    ErpServiceProvider::class,
    AdminPanelProvider::class,
    FortifyServiceProvider::class,
];
