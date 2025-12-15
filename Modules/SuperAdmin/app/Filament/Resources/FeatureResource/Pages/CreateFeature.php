<?php

namespace Modules\SuperAdmin\Filament\Resources\FeatureResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\SuperAdmin\Filament\Resources\FeatureResource;

class CreateFeature extends CreateRecord
{
    protected static string $resource = FeatureResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
