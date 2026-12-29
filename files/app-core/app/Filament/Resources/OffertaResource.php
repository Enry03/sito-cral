<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\CaricaPdf;
use App\Filament\Resources\OffertaResource\Pages;
use App\Models\Offerta;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Iniziative in convenzione in PDF (viaggi delle agenzie, offerte stagionali...):
 * scorrono in home e si sfogliano nella pagina «Iniziative», solo per chi ha un
 * account approvato.
 */
class OffertaResource extends Resource
{
    protected static ?string $model = Offerta::class;

    protected static ?string $slug = 'iniziative';

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Iniziative in PDF';

    protected static ?string $modelLabel = 'iniziativa';

    protected static ?string $pluralModelLabel = 'iniziative in convenzione';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Il PDF')
                    ->schema([
                        CaricaPdf::make('documento')
                            ->hiddenLabel()
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Come compare sul sito')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('titolo')
                            ->placeholder('Es. Capodanno a Vienna')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('proponente')
                            ->label('Chi la propone')
                            ->placeholder("Es. Agenzia Viaggi D'Annunzio")
                            ->maxLength(150),
                        Forms\Components\DatePicker::make('valida_fino')
                            ->label('Visibile fino al')
                            ->helperText('Il giorno dopo sparisce da sola dal sito. Vuoto = sempre visibile.')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Textarea::make('descrizione')
                            ->label('Due righe di presentazione (facoltative)')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('pubblicata')
                            ->label('Pubblicata')
                            ->helperText('Spegnila per toglierla dal sito senza eliminarla.')
                            ->default(true),
                        Forms\Components\TextInput::make('ordine')
                            ->label('Posizione')
                            ->helperText('Numero più basso = più in alto. Si può anche trascinare nell\'elenco.')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordine')
            ->reorderable('ordine')
            ->columns([
                Tables\Columns\ImageColumn::make('anteprima')
                    ->label('')
                    ->disk('public')
                    ->height(64)
                    ->extraImgAttributes(['style' => 'aspect-ratio:3/4;object-fit:cover;object-position:top;border-radius:4px']),
                Tables\Columns\TextColumn::make('titolo')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Offerta $record): ?string => $record->proponente),
                Tables\Columns\TextColumn::make('stato')
                    ->label('Sul sito')
                    ->badge()
                    ->state(fn (Offerta $record): string => match (true) {
                        ! $record->pubblicata => 'Nascosta',
                        $record->isScaduta() => 'Scaduta',
                        default => 'Visibile',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Visibile' => 'success',
                        'Scaduta' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('valida_fino')
                    ->label('Fino al')
                    ->date('d/m/Y')
                    ->placeholder('Sempre')
                    ->sortable(),
                Tables\Columns\TextColumn::make('pagine')
                    ->label('PDF')
                    ->state(fn (Offerta $record): string => collect([
                        $record->pagine ? $record->pagine.' pag.' : null,
                        $record->pesoLeggibile(),
                    ])->filter()->implode(' · ') ?: '—'),
            ])
            ->filters([
                Tables\Filters\Filter::make('visibili')
                    ->label('Solo quelle visibili sul sito')
                    ->query(fn (Builder $query) => $query->where('pubblicata', true)
                        ->where(fn (Builder $q) => $q->whereNull('valida_fino')->orWhereDate('valida_fino', '>=', today()))),
            ])
            ->actions([
                Tables\Actions\Action::make('vedi')
                    ->label('Vedi sul sito')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (Offerta $record): string => route('iniziative.show', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('nascondi')
                        ->label('Togli dal sito')
                        ->icon('heroicon-o-eye-slash')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => Offerta::whereKey($records->modelKeys())->update(['pubblicata' => false])),
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Elimina selezionate'),
                ]),
            ])
            ->emptyStateHeading('Nessuna iniziativa')
            ->emptyStateDescription('Carica il PDF di un viaggio o di un\'offerta: comparirà in home a chi ha un account.');
    }

    /** I dati del form pronti per il modello (il campo «documento» diventa le colonne del PDF). */
    public static function preparaDati(array $data): array
    {
        $documento = CaricaPdf::colonne((array) ($data['documento'] ?? []));
        unset($data['documento']);

        return [...$data, ...$documento];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOfferte::route('/'),
            'create' => Pages\CreateOfferta::route('/create'),
            'edit' => Pages\EditOfferta::route('/{record}/edit'),
        ];
    }
}
