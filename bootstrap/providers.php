<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\BackofficePanelProvider;
use App\Providers\Filament\ProjektPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    BackofficePanelProvider::class,
    ProjektPanelProvider::class,
];
