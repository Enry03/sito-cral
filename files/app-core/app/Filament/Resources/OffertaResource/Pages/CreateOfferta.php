<?php

namespace App\Filament\Resources\OffertaResource\Pages;

use App\Filament\Resources\OffertaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOfferta extends CreateRecord
{
    protected static string $resource = OffertaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return OffertaResource::preparaDati($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
