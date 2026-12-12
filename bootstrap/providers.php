<?php

use App\Modules\Chamados\Providers\ChamadosServiceProvider;
use App\Modules\Checklist\Providers\ChecklistServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    ChamadosServiceProvider::class,
    ChecklistServiceProvider::class,
];
