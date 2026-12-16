<?php

namespace App\Filament\Resources\SegnalazioneResource\Pages;

use App\Filament\Resources\SegnalazioneResource;
use Filament\Resources\Pages\ListRecords;

class ListSegnalazioni extends ListRecords
{
    protected static string $resource = SegnalazioneResource::class;

    public function getSubheading(): ?string
    {
        return 'Le segnalazioni mandate dal sito con la pagina «Segnala», anche da chi non ha un account. Ti arrivano anche per email.';
    }
}
