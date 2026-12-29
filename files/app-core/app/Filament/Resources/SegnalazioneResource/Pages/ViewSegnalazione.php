<?php

namespace App\Filament\Resources\SegnalazioneResource\Pages;

use App\Filament\Resources\SegnalazioneResource;
use App\Models\Segnalazione;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSegnalazione extends ViewRecord
{
    protected static string $resource = SegnalazioneResource::class;

    public function getTitle(): string
    {
        return 'Segnalazione di '.$this->record->nome;
    }

    /** Aprendola, una segnalazione nuova diventa "letta". */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->stato === 'nuova') {
            $this->record->update(['stato' => 'letta']);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('rispondi')
                ->label('Rispondi per email')
                ->icon('heroicon-o-envelope')
                ->url(fn (Segnalazione $record): string => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: la tua segnalazione al CRAL')),
            SegnalazioneResource::azionePubblica(Actions\Action::class),
            SegnalazioneResource::azioneAllegato(Actions\Action::class),
            SegnalazioneResource::azioneNote(Actions\Action::class),
            SegnalazioneResource::azioneRisolta(Actions\Action::class),
            Actions\DeleteAction::make()
                ->modalDescription('La segnalazione e il suo allegato vengono eliminati definitivamente.'),
        ];
    }
}
