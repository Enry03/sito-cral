<?php

namespace App\Filament\Resources\OffertaResource\Pages;

use App\Filament\Resources\OffertaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOfferte extends ListRecords
{
    protected static string $resource = OffertaResource::class;

    public function getSubheading(): ?string
    {
        return 'Scorrono in home in quest\'ordine (trascinale per cambiarlo). Le vede solo chi ha un account.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Carica un\'iniziativa'),
        ];
    }
}
