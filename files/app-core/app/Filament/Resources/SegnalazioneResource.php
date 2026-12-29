<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SegnalazioneResource\Pages;
use App\Models\Segnalazione;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/**
 * Segnalazioni arrivate dal sito (pagina "Segnala"): si leggono, si scarica
 * l'eventuale allegato, si risponde per email e si segnano come risolte.
 */
class SegnalazioneResource extends Resource
{
    protected static ?string $model = Segnalazione::class;

    protected static ?string $slug = 'segnalazioni';

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Segnalazioni';

    protected static ?string $modelLabel = 'Segnalazione';

    protected static ?string $pluralModelLabel = 'Segnalazioni';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $nuove = Segnalazione::nuove()->count();

        return $nuove > 0 ? (string) $nuove : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Segnalazioni nuove, da leggere';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['convenzione', 'attivita']))
            ->columns([
                Tables\Columns\TextColumn::make('stato')
                    ->label('Stato')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Segnalazione::STATI[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'nuova' => 'danger',
                        'letta' => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Arrivata il')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('categoria')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => Segnalazione::CATEGORIE[$state] ?? $state),
                Tables\Columns\TextColumn::make('riferimento')
                    ->label('Riguarda')
                    ->state(fn (Segnalazione $record): ?string => $record->argomento())
                    ->limit(45)
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nome')
                    ->label('Da')
                    ->description(fn (Segnalazione $record): string => $record->email)
                    ->searchable(['nome', 'email']),
                Tables\Columns\TextColumn::make('messaggio')
                    ->label('Messaggio')
                    ->limit(60)
                    ->wrap()
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('pubblicata')
                    ->label('Sul sito')
                    ->state(fn (Segnalazione $record): bool => $record->isPubblicaVisibile())
                    ->boolean()
                    ->trueIcon('heroicon-o-globe-alt')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray')
                    ->tooltip(fn (Segnalazione $record): ?string => $record->isPubblicaVisibile() ? 'Pubblicata: «'.$record->titolo_pubblico.'»' : null),
                Tables\Columns\IconColumn::make('allegato')
                    ->label('Allegato')
                    ->state(fn (Segnalazione $record): bool => filled($record->allegato))
                    ->boolean()
                    ->trueIcon('heroicon-o-paper-clip')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stato')
                    ->label('Stato')
                    ->options(Segnalazione::STATI),
                Tables\Filters\SelectFilter::make('categoria')
                    ->label('Tipo')
                    ->options(Segnalazione::CATEGORIE),
                Tables\Filters\Filter::make('pubblicate')
                    ->label('Pubblicate sul sito')
                    ->query(fn ($query) => $query->where('pubblicata', true)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Apri'),
                self::azionePubblica(Tables\Actions\Action::class),
                self::azioneRisolta(Tables\Actions\Action::class),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('La segnalazione e il suo allegato vengono eliminati definitivamente.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Nessuna segnalazione')
            ->emptyStateDescription('Quando qualcuno usa la pagina «Segnala» del sito, la segnalazione compare qui e ti arriva anche per email.')
            ->emptyStateIcon('heroicon-o-megaphone');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('categoria')
                        ->label('Tipo')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Segnalazione::CATEGORIE[$state] ?? $state),
                    Infolists\Components\TextEntry::make('riferimento')
                        ->label('Riguarda')
                        ->state(fn (Segnalazione $record): ?string => $record->argomento())
                        ->placeholder('—')
                        ->columnSpan(2),
                    Infolists\Components\TextEntry::make('nome')
                        ->label('Da')
                        ->suffix(fn (Segnalazione $record): string => $record->user_id ? ' (ha un account)' : ' (senza account)'),
                    Infolists\Components\TextEntry::make('email')
                        ->label('Email')
                        ->copyable()
                        ->url(fn (Segnalazione $record): string => 'mailto:'.$record->email),
                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Arrivata il')
                        ->dateTime('d/m/Y H:i'),
                    Infolists\Components\TextEntry::make('messaggio')
                        ->label('Messaggio')
                        ->columnSpanFull()
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                    Infolists\Components\TextEntry::make('allegato_nome')
                        ->label('Allegato')
                        ->placeholder('Nessun allegato')
                        ->icon(fn (Segnalazione $record): ?string => $record->allegato ? 'heroicon-o-paper-clip' : null),
                    Infolists\Components\TextEntry::make('stato')
                        ->label('Stato')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => Segnalazione::STATI[$state] ?? $state)
                        ->color(fn (string $state): string => match ($state) {
                            'nuova' => 'danger',
                            'letta' => 'warning',
                            default => 'success',
                        }),
                    Infolists\Components\TextEntry::make('note')
                        ->label('Note interne')
                        ->placeholder('—')
                        ->extraAttributes(['class' => 'whitespace-pre-line']),
                ]),
            Infolists\Components\Section::make('Sul sito')
                ->description('Come la vedono i soci in home e nella pagina «Segnalazioni».')
                ->visible(fn (Segnalazione $record): bool => (bool) $record->pubblicata)
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('titolo_pubblico')->label('Titolo')->columnSpan(2),
                    Infolists\Components\TextEntry::make('pubblica_fino')->label('Visibile fino al')->date('d/m/Y')->placeholder('Sempre'),
                    Infolists\Components\TextEntry::make('testo_pubblico')->label('Testo')->placeholder('—')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
                    Infolists\Components\TextEntry::make('link_pubblico')->label('Link')->placeholder('—')->url(fn (Segnalazione $record): ?string => $record->link_pubblico)->openUrlInNewTab(),
                    Infolists\Components\IconEntry::make('allegato_pubblico')->label('Allegato visibile')->boolean(),
                ]),
        ]);
    }

    /**
     * "Segna come risolta" (o "Riapri"): stessa azione nella tabella e nella pagina.
     *
     * @param  class-string<Tables\Actions\Action|\Filament\Actions\Action>  $classe
     */
    public static function azioneRisolta(string $classe)
    {
        return $classe::make('risolta')
            ->label(fn (Segnalazione $record): string => $record->stato === 'risolta' ? 'Riapri' : 'Segna come risolta')
            ->icon(fn (Segnalazione $record): string => $record->stato === 'risolta' ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
            ->color(fn (Segnalazione $record): string => $record->stato === 'risolta' ? 'gray' : 'success')
            ->action(function (Segnalazione $record) {
                $record->update(['stato' => $record->stato === 'risolta' ? 'letta' : 'risolta']);
                Notification::make()->success()->title($record->stato === 'risolta' ? 'Segnalazione risolta' : 'Segnalazione riaperta')->send();
            });
    }

    /**
     * @param  class-string<Tables\Actions\Action|\Filament\Actions\Action>  $classe
     */
    public static function azioneAllegato(string $classe)
    {
        return $classe::make('allegato')
            ->label('Scarica l\'allegato')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->visible(fn (Segnalazione $record): bool => filled($record->allegato))
            ->action(function (Segnalazione $record) {
                if (! Storage::disk('local')->exists($record->allegato)) {
                    Notification::make()->danger()->title('File non trovato')->body('L\'allegato non è più sul server.')->send();

                    return null;
                }

                return Storage::disk('local')->download($record->allegato, $record->allegato_nome ?: 'allegato');
            });
    }

    /**
     * Pubblica la segnalazione in home e nella pagina «Segnalazioni» (solo per chi ha
     * un account). Si scrive un testo apposta: il messaggio originale, il nome e
     * l'email di chi l'ha mandata non compaiono mai sul sito.
     *
     * @param  class-string<Tables\Actions\Action|\Filament\Actions\Action>  $classe
     */
    public static function azionePubblica(string $classe)
    {
        return $classe::make('pubblica')
            ->label(fn (Segnalazione $record): string => $record->pubblicata ? 'Modifica sul sito' : 'Pubblica sul sito')
            ->icon('heroicon-o-globe-alt')
            ->color(fn (Segnalazione $record): string => $record->pubblicata ? 'gray' : 'info')
            ->modalHeading('Pubblica sul sito')
            ->modalDescription('Compare in home e nella pagina «Segnalazioni», visibile solo a chi ha un account. Scrivi il testo come vuoi che lo leggano i soci: il messaggio originale, il nome e l\'email di chi l\'ha mandata non vengono mostrati.')
            ->modalSubmitActionLabel('Salva')
            ->fillForm(fn (Segnalazione $record): array => [
                'pubblicata' => $record->pubblicata ?: true,
                'titolo_pubblico' => $record->titolo_pubblico ?? $record->argomento(),
                'testo_pubblico' => $record->testo_pubblico ?? $record->messaggio,
                'link_pubblico' => $record->link_pubblico,
                'allegato_pubblico' => $record->allegato_pubblico,
                'pubblica_fino' => $record->pubblica_fino,
            ])
            ->form([
                Forms\Components\Toggle::make('pubblicata')
                    ->label('Pubblicata sul sito')
                    ->live(),
                Forms\Components\TextInput::make('titolo_pubblico')
                    ->label('Titolo')
                    ->required(fn (Forms\Get $get): bool => (bool) $get('pubblicata'))
                    ->maxLength(150),
                Forms\Components\Textarea::make('testo_pubblico')
                    ->label('Testo')
                    ->helperText('Controlla che non ci siano numeri di telefono o dati personali che non vanno resi pubblici.')
                    ->rows(6)
                    ->maxLength(3000),
                Forms\Components\TextInput::make('link_pubblico')
                    ->label('Link per saperne di più (facoltativo)')
                    ->url()
                    ->maxLength(500)
                    ->placeholder('https://...'),
                Forms\Components\Toggle::make('allegato_pubblico')
                    ->label(fn (Segnalazione $record): string => 'Mostra anche l\'allegato'.($record->allegato_nome ? ' «'.$record->allegato_nome.'»' : ''))
                    ->visible(fn (Segnalazione $record): bool => filled($record->allegato)),
                Forms\Components\DatePicker::make('pubblica_fino')
                    ->label('Visibile fino al (facoltativo)')
                    ->helperText('Il giorno dopo sparisce da sola dal sito.')
                    ->displayFormat('d/m/Y'),
            ])
            ->action(function (Segnalazione $record, array $data) {
                $record->update([
                    'pubblicata' => (bool) ($data['pubblicata'] ?? false),
                    'titolo_pubblico' => filled($data['titolo_pubblico'] ?? null) ? trim($data['titolo_pubblico']) : null,
                    'testo_pubblico' => filled($data['testo_pubblico'] ?? null) ? trim($data['testo_pubblico']) : null,
                    'link_pubblico' => $data['link_pubblico'] ?? null,
                    'allegato_pubblico' => (bool) ($data['allegato_pubblico'] ?? false),
                    'pubblica_fino' => $data['pubblica_fino'] ?? null,
                ]);

                Notification::make()->success()
                    ->title($record->pubblicata ? 'Pubblicata sul sito' : 'Tolta dal sito')
                    ->send();
            });
    }

    /**
     * @param  class-string<\Filament\Actions\Action>  $classe
     */
    public static function azioneNote(string $classe)
    {
        return $classe::make('note')
            ->label('Note')
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->fillForm(fn (Segnalazione $record): array => ['note' => $record->note])
            ->form([
                Forms\Components\Textarea::make('note')
                    ->label('Note interne')
                    ->helperText('Le vedono solo gli amministratori (es. "chiamato il negozio il 10/1").')
                    ->rows(5)
                    ->maxLength(5000),
            ])
            ->action(function (Segnalazione $record, array $data) {
                $record->update(['note' => filled($data['note'] ?? null) ? $data['note'] : null]);
                Notification::make()->success()->title('Note salvate')->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSegnalazioni::route('/'),
            'view' => Pages\ViewSegnalazione::route('/{record}'),
        ];
    }
}
