<?php

namespace App\Filament\Resources\OffertaResource\Pages;

use App\Filament\Resources\OffertaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOfferta extends EditRecord
{
    protected static string $resource = OffertaResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return OffertaResource::preparaDati($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('vedi')
                ->label('Vedi sul sito')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn (): string => route('iniziative.show', $this->record))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }
}
