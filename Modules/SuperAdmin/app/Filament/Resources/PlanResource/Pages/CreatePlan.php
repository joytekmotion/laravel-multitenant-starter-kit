<?php

namespace Modules\SuperAdmin\Filament\Resources\PlanResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\SuperAdmin\Filament\Resources\PlanResource;

class CreatePlan extends CreateRecord
{
    protected static string $resource = PlanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
