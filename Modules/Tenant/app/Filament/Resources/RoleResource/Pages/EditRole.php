<?php

namespace Modules\Tenant\Filament\Resources\RoleResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Tenant\Filament\Resources\RoleResource;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        $systemRoles = ['admin', 'editor', 'viewer'];

        return [
            Actions\DeleteAction::make()
                ->visible(fn () => ! in_array($this->record->name, $systemRoles)),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
