<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LibroResource\Pages;
use App\Filament\Resources\LibroResource\RelationManagers;
use App\Filament\Support\FotoUpload;
use App\Models\Libro;
use App\Models\Prestito;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LibroResource extends Resource
{
    protected static ?string $model = Libro::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Libreria';

    protected static ?string $navigationLabel = 'Libri';

    protected static ?string $modelLabel = 'Libro';

    protected static ?string $pluralModelLabel = 'Libri';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Libro')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('titolo')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('autore')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('categoria')
                            ->maxLength(255)
                            ->datalist(fn () => Libro::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria')->all()),
                        Forms\Components\TextInput::make('editore')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('anno')
                            ->numeric()
                            ->minValue(1000)
                            ->maxValue((int) date('Y') + 1),
                        Forms\Components\TextInput::make('isbn')
                            ->label('ISBN')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('codice')
                            ->label('Codice interno')
                            ->helperText('Il codice con cui il libro è catalogato dal CRAL (facoltativo, deve essere unico).')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('posizione')
                            ->label('Posizione (codice CRAL sul libro)')
                            ->placeholder('Es. CRAL-0001')
                            ->helperText('L\'identificativo CRAL da scrivere o incollare sul libro, nello stesso formato della tessera. Per un libro nuovo ti proponiamo il successivo libero.')
                            ->default(fn (): string => Libro::prossimaPosizione())
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Questo codice è già usato per un altro libro.'])
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? mb_strtoupper(trim($state)) : null),
                        Forms\Components\TextInput::make('copie_totali')
                            ->label('Copie possedute')
                            ->numeric()
                            ->integer()
                            ->minValue(fn (?Libro $record): int => max(1, $record?->copieInPrestito() ?? 0))
                            ->maxValue(999)
                            ->default(1)
                            ->helperText(fn (?Libro $record): ?string => $record && $record->copieInPrestito() > 0
                                ? 'In questo momento '.$record->copieInPrestito().' in prestito o prenotate: non puoi scendere sotto questo numero.'
                                : null)
                            ->validationMessages(['min' => 'Ci sono :min copie in prestito o prenotate: registra prima la restituzione.'])
                            ->required(),
                        Forms\Components\Textarea::make('descrizione')
                            ->rows(5)
                            ->columnSpanFull(),
                        FotoUpload::make('copertina', 'libri', 800)
                            ->label('Copertina')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->conDisponibilita())
            ->defaultSort('titolo')
            ->columns([
                Tables\Columns\ImageColumn::make('copertina')
                    ->label(''),
                Tables\Columns\TextColumn::make('titolo')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('autore')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('categoria')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('isbn')
                    ->label('ISBN')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('posizione')
                    ->label('Posizione')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('codice')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('copie')
                    ->label('Disponibili')
                    ->state(fn (Libro $record): string => $record->copieDisponibili().' / '.$record->copie_totali)
                    ->badge()
                    ->color(fn (Libro $record): string => $record->isDisponibile() ? 'success' : 'danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->options(fn () => Libro::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria', 'categoria')->all()),
                Tables\Filters\Filter::make('in_prestito')
                    ->label('Con copie in prestito o prenotate')
                    ->query(fn (Builder $query) => $query->whereHas('prestiti', fn ($q) => $q->whereIn('stato', Prestito::ATTIVI))),
                Tables\Filters\Filter::make('senza_posizione')
                    ->label('Senza codice CRAL')
                    ->query(fn (Builder $query) => $query->where(fn ($q) => $q->whereNull('posizione')->orWhere('posizione', ''))),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (Tables\Actions\DeleteAction $action, Libro $record) {
                        if ($record->haPrestitiAttivi()) {
                            Notification::make()
                                ->danger()
                                ->title('Il libro è in prestito o prenotato')
                                ->body('Registra prima la restituzione (o annulla la prenotazione), poi potrai eliminarlo.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('etichette')
                    ->label('Stampa etichette')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, \Livewire\Component $livewire) {
                        session()->put('etichette_libri', $records->pluck('id')->all());
                        $livewire->js('window.open('.json_encode(route('pannello.etichette-libri')).', "_blank")');
                    }),
                Tables\Actions\BulkAction::make('elimina')
                    ->label('Elimina selezionati')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Elimina i libri selezionati')
                    ->modalDescription('I libri in prestito o prenotati non vengono eliminati. Lo storico dei prestiti resta (con titolo e nome). Non si può annullare.')
                    ->modalSubmitActionLabel('Elimina')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        [$eliminati, $tenuti] = self::eliminaLibri($records);
                        Notification::make()->success()->title("Libri eliminati: {$eliminati}")
                            ->body($tenuti > 0 ? "{$tenuti} non eliminati perché in prestito o prenotati." : null)
                            ->send();
                    }),
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('numera')
                        ->label('Assegna codice CRAL')
                        ->icon('heroicon-o-hashtag')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('I libri selezionati che non hanno ancora un codice ricevono il successivo libero (CRAL-0001, CRAL-0002...), in ordine di titolo. Quelli che lo hanno già non cambiano.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $numerati = Libro::assegnaPosizioni($records->sortBy('titolo', SORT_NATURAL | SORT_FLAG_CASE));
                            Notification::make()->success()->title("Codici assegnati: {$numerati}")->send();
                        }),
                    Tables\Actions\BulkAction::make('categoria')
                        ->label('Cambia categoria')
                        ->icon('heroicon-o-tag')
                        ->color('gray')
                        ->form([
                            Forms\Components\TextInput::make('categoria')
                                ->label('Nuova categoria (vuota = nessuna)')
                                ->maxLength(255)
                                ->datalist(fn () => Libro::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria')->all()),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, array $data): void {
                            Libro::whereKey($records->modelKeys())->update(['categoria' => filled($data['categoria']) ? trim($data['categoria']) : null]);
                            Notification::make()->success()->title('Categoria aggiornata per '.$records->count().' libri')->send();
                        }),
                ])
                    ->label('Altro')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->button(),
            ]);
    }

    /**
     * Elimina i libri senza prestiti o prenotazioni attive (con la loro copertina).
     *
     * @param  iterable<Libro>  $libri
     * @return array{0: int, 1: int} eliminati, tenuti
     */
    public static function eliminaLibri(iterable $libri): array
    {
        $eliminati = 0;
        $tenuti = 0;

        foreach ($libri as $libro) {
            if ($libro->haPrestitiAttivi()) {
                $tenuti++;

                continue;
            }

            $libro->delete();
            $eliminati++;
        }

        return [$eliminati, $tenuti];
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PrestitiRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLibri::route('/'),
            'create' => Pages\CreateLibro::route('/create'),
            'edit' => Pages\EditLibro::route('/{record}/edit'),
        ];
    }
}
