<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrestitoResource\Pages;
use App\Models\Libro;
use App\Models\Prestito;
use App\Models\User;
use App\Services\PrestitoService;
use App\Services\RegoleLibreria;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class PrestitoResource extends Resource
{
    protected static ?string $model = Prestito::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'Libreria';

    protected static ?string $navigationLabel = 'Prestiti';

    protected static ?string $modelLabel = 'Prestito';

    protected static ?string $pluralModelLabel = 'Prestiti';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $daGestire = rescue(fn () => Prestito::prenotati()->count() + Prestito::scaduti()->count(), 0, false);

        return $daGestire > 0 ? (string) $daGestire : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return Prestito::prenotati()->count().' da consegnare · '.Prestito::scaduti()->count().' in ritardo';
    }

    /**
     * Il form serve solo per registrare un prestito consegnato di persona (senza
     * prenotazione dal sito): le altre operazioni sono azioni in tabella.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Socio')
                    ->options(fn () => User::query()
                        ->where('stato_iscrizione', 'attivo')
                        ->where(fn ($q) => $q->where('ruolo', 'admin')->orWhere(fn ($q) => $q->where('ruolo', 'socio')->whereNotNull('numero_tessera')->where('quota_pagata', true)))
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (User $u) => [$u->id => $u->name.($u->numero_tessera ? ' ('.$u->numero_tessera.')' : '')]))
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('libro_id')
                    ->label('Libro')
                    ->options(fn () => Libro::query()
                        ->conDisponibilita()
                        ->orderBy('titolo')
                        ->get()
                        ->filter(fn (Libro $l) => $l->isDisponibile())
                        ->mapWithKeys(fn (Libro $l) => [$l->id => ($l->posizione ? '['.$l->posizione.'] ' : '').$l->titolo.($l->autore ? ' — '.$l->autore : '')]))
                    ->helperText('Sono elencati solo i libri con almeno una copia disponibile.')
                    ->searchable()
                    ->required(),
                Forms\Components\DatePicker::make('data_prestito')
                    ->label('Data del prestito')
                    ->default(today())
                    ->displayFormat('d/m/Y')
                    ->required(),
                Forms\Components\DatePicker::make('scadenza')
                    ->label('Da restituire entro')
                    ->default(fn () => today()->addDays(app(RegoleLibreria::class)->giorniPrestito()))
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('data_prestito')
                    ->required(),
                Forms\Components\Textarea::make('note')
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('data_prestito', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('data_prestito')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->description(fn (Prestito $record): ?string => $record->isPrenotato() ? 'prenotato' : null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('utente_nome')
                    ->label('Socio')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('utente_tessera')
                    ->label('Tessera')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('libro_titolo')
                    ->label('Libro')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('libro.posizione')
                    ->label('Posizione')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('libro_codice')
                    ->label('Codice')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('scadenza')
                    ->label('Scadenza')
                    ->date('d/m/Y')
                    ->description(fn (Prestito $record): ?string => $record->isPrenotato() ? 'ritiro entro' : null)
                    ->sortable()
                    ->color(fn (Prestito $record): ?string => $record->isInRitardo() ? 'danger' : null)
                    ->weight(fn (Prestito $record) => $record->isInRitardo() ? 'bold' : null),
                Tables\Columns\TextColumn::make('restituito_il')
                    ->label('Restituito il')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('sollecito_il')
                    ->label('Ultimo sollecito')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('stato')
                    ->label('Stato')
                    ->badge()
                    ->state(fn (Prestito $record): string => $record->statoLabel())
                    ->color(fn (Prestito $record): string => match (true) {
                        $record->isInRitardo() => 'danger',
                        $record->isPrenotato() => 'info',
                        $record->stato === Prestito::IN_CORSO => 'warning',
                        $record->stato === Prestito::RESTITUITO => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('note')
                    ->limit(40)
                    ->tooltip(fn (Prestito $record): ?string => $record->note)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('libro_id')
                    ->label('Libro')
                    ->relationship('libro', 'titolo')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Socio')
                    ->relationship('user', 'name')
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('consegnato')
                    ->label('Consegnato')
                    ->icon('heroicon-o-hand-raised')
                    ->color('success')
                    ->visible(fn (Prestito $record): bool => $record->isPrenotato())
                    ->modalHeading(fn (Prestito $record): string => 'Consegna «'.$record->libro_titolo.'» a '.$record->utente_nome)
                    ->modalDescription('Da oggi parte il prestito.')
                    ->modalSubmitActionLabel('Consegnato')
                    ->form([
                        Forms\Components\DatePicker::make('scadenza')
                            ->label('Da restituire entro')
                            ->default(fn () => today()->addDays(app(RegoleLibreria::class)->giorniPrestito()))
                            ->displayFormat('d/m/Y')
                            ->minDate(today())
                            ->required(),
                    ])
                    ->action(function (Prestito $record, array $data): void {
                        $record->consegna(Carbon::parse($data['scadenza']));
                        Notification::make()->success()->title('Prestito avviato')->body('Da restituire entro il '.$record->scadenza->format('d/m/Y').'.')->send();
                    }),
                Tables\Actions\Action::make('restituito')
                    ->label('Restituito')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Prestito $record): bool => $record->isInCorso())
                    ->requiresConfirmation()
                    ->modalHeading('Segna il libro come restituito')
                    ->action(fn (Prestito $record) => $record->registraRestituzione()),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('sollecito')
                        ->label('Invia sollecito')
                        ->icon('heroicon-o-envelope')
                        ->visible(fn (Prestito $record): bool => $record->isInCorso())
                        ->requiresConfirmation()
                        ->modalHeading(fn (Prestito $record): string => 'Ricorda a '.$record->utente_nome.' di restituire il libro')
                        ->modalDescription(fn (Prestito $record): string => 'Gli mandiamo un\'email di promemoria per «'.$record->libro_titolo.'».'
                            .($record->sollecito_il ? ' Ultimo sollecito: '.$record->sollecito_il->format('d/m/Y').'.' : ''))
                        ->modalSubmitActionLabel('Invia')
                        ->action(function (Prestito $record): void {
                            app(PrestitoService::class)->sollecita($record)
                                ? Notification::make()->success()->title('Sollecito inviato')->send()
                                : Notification::make()->warning()->title('Sollecito non inviato')->body('Il socio non ha un indirizzo email valido o l\'invio non è riuscito.')->send();
                        }),
                    Tables\Actions\Action::make('prolunga')
                        ->label('Prolunga')
                        ->icon('heroicon-o-clock')
                        ->visible(fn (Prestito $record): bool => $record->isAttivo())
                        ->form([
                            Forms\Components\TextInput::make('giorni')
                                ->label('Giorni in più')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(365)
                                ->default(14)
                                ->required(),
                        ])
                        ->action(fn (Prestito $record, array $data) => $record->prolunga((int) $data['giorni'])),
                    Tables\Actions\Action::make('modifica')
                        ->label('Correggi date e note')
                        ->icon('heroicon-o-pencil-square')
                        ->fillForm(fn (Prestito $record): array => [
                            'data_prestito' => $record->data_prestito,
                            'scadenza' => $record->scadenza,
                            'restituito_il' => $record->restituito_il,
                            'note' => $record->note,
                        ])
                        ->form([
                            Forms\Components\DatePicker::make('data_prestito')
                                ->label('Data del prestito (o della prenotazione)')
                                ->displayFormat('d/m/Y')
                                ->required(),
                            Forms\Components\DatePicker::make('scadenza')
                                ->label('Scadenza (per le prenotazioni: ritiro entro)')
                                ->displayFormat('d/m/Y')
                                ->afterOrEqual('data_prestito')
                                ->required(),
                            Forms\Components\DatePicker::make('restituito_il')
                                ->label('Restituito il')
                                ->displayFormat('d/m/Y')
                                ->visible(fn (Prestito $record): bool => $record->stato === Prestito::RESTITUITO),
                            Forms\Components\Textarea::make('note')
                                ->rows(3)
                                ->maxLength(1000),
                        ])
                        ->action(fn (Prestito $record, array $data) => $record->update($data)),
                    Tables\Actions\Action::make('annulla')
                        ->label(fn (Prestito $record): string => $record->isPrenotato() ? 'Annulla prenotazione' : 'Annulla prestito')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (Prestito $record): bool => $record->isAttivo())
                        ->requiresConfirmation()
                        ->modalHeading('Annulla')
                        ->modalDescription('Il libro torna disponibile e resta nello storico come annullato.')
                        ->action(fn (Prestito $record) => $record->annulla()),
                    Tables\Actions\DeleteAction::make()
                        ->label('Elimina dallo storico')
                        ->visible(fn (Prestito $record): bool => ! $record->isAttivo())
                        ->modalHeading('Elimina dallo storico')
                        ->modalDescription('Il prestito sparisce dall\'elenco. Non cambia nulla sulla disponibilità del libro.'),
                ])->tooltip('Altre azioni'),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('restituiti')
                    ->label('Segna restituiti')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $fatti = $records->filter->isInCorso()->each->registraRestituzione()->count();
                        Notification::make()->success()->title("Restituiti: {$fatti}")
                            ->body($fatti < $records->count() ? 'Gli altri selezionati non erano in prestito.' : null)->send();
                    }),
                Tables\Actions\BulkAction::make('solleciti')
                    ->label('Invia sollecito')
                    ->icon('heroicon-o-envelope')
                    ->requiresConfirmation()
                    ->modalDescription('Mandiamo un\'email di promemoria a ogni socio selezionato che ha il libro in prestito.')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $servizio = app(PrestitoService::class);
                        $inviati = $records->filter(fn (Prestito $p) => $servizio->sollecita($p))->count();
                        Notification::make()->success()->title("Solleciti inviati: {$inviati}")
                            ->body($inviati < $records->count() ? 'Per gli altri non c\'era un prestito in corso o un\'email valida.' : null)->send();
                    }),
                Tables\Actions\BulkAction::make('elimina')
                    ->label('Elimina dallo storico')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Elimina i prestiti selezionati dallo storico')
                    ->modalDescription('Si eliminano solo quelli restituiti o annullati: prenotazioni e prestiti in corso restano.')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $chiusi = $records->reject->isAttivo();
                        $chiusi->each->delete();
                        Notification::make()->success()->title('Eliminati: '.$chiusi->count())
                            ->body($chiusi->count() < $records->count() ? 'Prenotazioni e prestiti in corso non sono stati toccati.' : null)->send();
                    }),
            ])
            ->emptyStateHeading('Nessun prestito')
            ->emptyStateDescription('Qui compaiono le prenotazioni fatte dai soci sul sito e i prestiti registrati da voi.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrestiti::route('/'),
            'create' => Pages\CreatePrestito::route('/create'),
        ];
    }
}
