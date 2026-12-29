<?php

namespace App\Filament\Resources\LibroResource\Pages;

use App\Filament\Resources\LibroResource;
use App\Models\Libro;
use App\Services\LibraryThingImporter;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListLibri extends ListRecords
{
    protected static string $resource = LibroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Actions\Action::make('importa')
                ->label('Importa da LibraryThing')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Importa i libri da LibraryThing')
                ->modalDescription('In LibraryThing apri "La tua libreria", scegli "Esporta" e scarica il file CSV (o con tabulazioni). Poi caricalo qui: i libri nuovi vengono aggiunti, quelli già presenti (stesso ISBN o stesso ID LibraryThing) vengono aggiornati.')
                ->modalSubmitActionLabel('Importa')
                ->form([
                    Forms\Components\FileUpload::make('file')
                        ->label('File esportato da LibraryThing')
                        ->disk('local')
                        ->directory('import-libri')
                        ->visibility('private')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'text/tab-separated-values', 'application/csv', 'application/vnd.ms-excel', 'application/octet-stream'])
                        ->maxSize(10240)
                        ->required(),
                    Forms\Components\Toggle::make('aggiorna')
                        ->label('Aggiorna i libri già presenti')
                        ->default(true),
                ])
                ->action(function (array $data): void {
                    $disco = Storage::disk('local');
                    $file = $data['file'];

                    try {
                        $esito = app(LibraryThingImporter::class)->importa($disco->path($file), (bool) $data['aggiorna']);
                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Importazione non riuscita')
                            ->body($e instanceof \InvalidArgumentException
                                ? $e->getMessage()
                                : "Il file non è stato letto correttamente. Controlla che sia l'esportazione di LibraryThing.")
                            ->persistent()
                            ->send();

                        return;
                    } finally {
                        $disco->delete($file);
                    }

                    $corpo = "Aggiunti: {$esito['creati']} · Aggiornati: {$esito['aggiornati']} · Saltati: {$esito['saltati']}";

                    if ($esito['errori'] !== []) {
                        $corpo .= "\n".implode("\n", array_slice($esito['errori'], 0, 5));
                    }

                    Notification::make()->success()->title('Importazione completata')->body($corpo)->persistent()->send();
                }),

            Actions\ActionGroup::make([
                Actions\Action::make('numeraTutti')
                    ->label('Assegna i codici CRAL mancanti')
                    ->icon('heroicon-o-hashtag')
                    ->requiresConfirmation()
                    ->modalHeading('Assegna i codici CRAL mancanti')
                    ->modalDescription(fn (): string => 'Libri senza codice: '.Libro::where(fn ($q) => $q->whereNull('posizione')->orWhere('posizione', ''))->count()
                        .'. Ricevono il successivo libero (CRAL-0001, CRAL-0002...) in ordine di titolo; quelli che lo hanno già non cambiano.')
                    ->action(function (): void {
                        $numerati = Libro::assegnaPosizioni();
                        Notification::make()->success()->title("Codici assegnati: {$numerati}")->send();
                    }),
                Actions\Action::make('etichetteTutte')
                    ->label('Stampa le etichette di tutti i libri')
                    ->icon('heroicon-o-printer')
                    ->action(function () {
                        session()->put('etichette_libri', Libro::orderBy('posizione')->pluck('id')->all());
                        $this->js('window.open('.json_encode(route('pannello.etichette-libri')).', "_blank")');
                    }),
                Actions\Action::make('svuotaCatalogo')
                    ->label('Svuota il catalogo')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->modalHeading('Svuota il catalogo')
                    ->modalDescription('Elimina tutti i libri con le loro copertine. I libri in prestito o prenotati restano. Lo storico dei prestiti resta (con titolo e nome). Non si può annullare.')
                    ->modalSubmitActionLabel('Elimina tutti i libri')
                    ->form([
                        Forms\Components\TextInput::make('conferma')
                            ->label('Per confermare scrivi SVUOTA')
                            ->required()
                            ->in(['SVUOTA', 'svuota'])
                            ->validationMessages(['in' => 'Scrivi SVUOTA per confermare.']),
                    ])
                    ->action(function (): void {
                        $eliminati = 0;
                        $tenuti = 0;

                        Libro::query()->orderBy('id')->chunkById(200, function ($libri) use (&$eliminati, &$tenuti) {
                            [$e, $t] = LibroResource::eliminaLibri($libri);
                            $eliminati += $e;
                            $tenuti += $t;
                        });

                        Notification::make()->success()->title("Catalogo svuotato: {$eliminati} libri eliminati")
                            ->body($tenuti > 0 ? "{$tenuti} restano perché in prestito o prenotati." : null)
                            ->persistent()
                            ->send();
                    }),
            ])
                ->label('Altre azioni')
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->button(),
        ];
    }
}
