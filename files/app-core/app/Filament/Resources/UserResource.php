<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\OperazioneNonConsentita;
use App\Services\RichiesteIscrizioneService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Utenti';

    protected static ?string $modelLabel = 'Utente';

    protected static ?string $pluralModelLabel = 'Utenti';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dati anagrafici')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome e cognome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('telefono')
                            ->tel()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('data_nascita')
                            ->label('Data di nascita')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\TextInput::make('codice_fiscale')
                            ->label('Codice fiscale')
                            ->maxLength(16),
                        Forms\Components\TextInput::make('indirizzo')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('foto_profilo')
                            ->label('Foto tessera')
                            ->image()
                            ->maxSize(5120)
                            ->directory('soci')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Iscrizione al CRAL')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('numero_tessera')
                            ->label('Numero tessera')
                            ->helperText('Lo assegni tu quando approvi la richiesta (dalla pagina Richieste); se resta vuoto viene proposto il successivo. Gli iscritti al sito non hanno la tessera.')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('ruolo')
                            ->label('Tipo di utente')
                            ->options([
                                'iscritto' => 'Iscritto al sito (senza tessera)',
                                'socio' => 'Socio CRAL (con tessera)',
                                'admin' => 'Amministratore',
                            ])
                            ->helperText('Per promuovere un iscritto a socio scegli "Socio CRAL" e stato "Attivo": la tessera viene creata in automatico.')
                            ->required(),
                        Forms\Components\Select::make('stato_iscrizione')
                            ->label('Stato iscrizione')
                            ->options([
                                'in_attesa' => 'In attesa di approvazione',
                                'attivo' => 'Attivo',
                                'sospeso' => 'Sospeso',
                                'scaduto' => 'Scaduto',
                                'rifiutato' => 'Richiesta rifiutata',
                            ])
                            ->required(),
                        Forms\Components\DatePicker::make('data_iscrizione')
                            ->label('Data iscrizione')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('data_scadenza_quota')
                            ->label('Scadenza quota')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Toggle::make('quota_pagata')
                            ->label('Quota di tessera incassata')
                            ->helperText('La tessera del socio compare (e vale) solo quando la quota risulta incassata. Se la spunti adesso per un socio attivo, gli arriva la tessera via email.')
                            ->inline(false),
                    ]),
                Forms\Components\Section::make('Accesso')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('numero_tessera')
                    ->label('Tessera')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('ruolo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'iscritto' => 'Iscritto al sito',
                        'socio' => 'Socio CRAL',
                        'admin' => 'Amministratore',
                        default => $state,
                    })
                    ->colors([
                        'gray' => 'iscritto',
                        'primary' => 'socio',
                        'danger' => 'admin',
                    ]),
                Tables\Columns\TextColumn::make('quota')
                    ->label('Pagamento quota')
                    ->badge()
                    ->state(fn (User $record): ?string => $record->statoPagamentoQuota())
                    ->color(fn (?string $state): string => match ($state) {
                        User::PAGAMENTO_PAGATA => 'success',
                        User::PAGAMENTO_IN_ELABORAZIONE => 'warning',
                        User::PAGAMENTO_DA_PAGARE => 'danger',
                        default => 'gray',
                    })
                    ->tooltip(fn (User $record): ?string => $record->metodoPagamentoLabel())
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('richiede_tessera')
                    ->label('Richiesta')
                    ->badge()
                    ->color('warning')
                    ->state(fn (User $record): ?string => $record->richiede_tessera ? 'Chiede la tessera' : null),
                Tables\Columns\BadgeColumn::make('stato_iscrizione')
                    ->label('Stato')
                    ->colors([
                        'warning' => 'in_attesa',
                        'success' => 'attivo',
                        'gray' => 'sospeso',
                        'danger' => ['scaduto', 'rifiutato'],
                    ]),
                Tables\Columns\TextColumn::make('data_iscrizione')
                    ->label('Iscritto il')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registrato il')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stato_iscrizione')
                    ->label('Stato')
                    ->options([
                        'in_attesa' => 'In attesa di approvazione',
                        'attivo' => 'Attivo',
                        'sospeso' => 'Sospeso',
                        'scaduto' => 'Scaduto',
                        'rifiutato' => 'Richiesta rifiutata',
                    ]),
                Tables\Filters\SelectFilter::make('ruolo')
                    ->label('Tipo')
                    ->options([
                        'iscritto' => 'Iscritto al sito',
                        'socio' => 'Socio CRAL',
                        'admin' => 'Amministratore',
                    ]),
                Tables\Filters\TernaryFilter::make('richiede_tessera')
                    ->label('Chiede la tessera'),
                Tables\Filters\SelectFilter::make('pagamento_quota')
                    ->label('Pagamento quota')
                    ->options([
                        User::PAGAMENTO_DA_PAGARE => 'Da pagare',
                        User::PAGAMENTO_IN_ELABORAZIONE => 'In elaborazione',
                        User::PAGAMENTO_PAGATA => 'Pagata',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        User::PAGAMENTO_PAGATA => $query->where('ruolo', '!=', 'admin')->where('quota_pagata', true),
                        User::PAGAMENTO_IN_ELABORAZIONE => $query->where(fn (Builder $q) => $q->chiedonoTessera()->orWhere(fn (Builder $s) => $s->where('ruolo', 'socio')->where('stato_iscrizione', 'attivo')))
                            ->where(fn (Builder $q) => $q->where('quota_pagata', false)->orWhereNull('quota_pagata'))->whereNotNull('pagamento_dichiarato_il'),
                        User::PAGAMENTO_DA_PAGARE => $query->where(fn (Builder $q) => $q->chiedonoTessera()->orWhere(fn (Builder $s) => $s->where('ruolo', 'socio')->where('stato_iscrizione', 'attivo')))
                            ->where(fn (Builder $q) => $q->where('quota_pagata', false)->orWhereNull('quota_pagata'))->whereNull('pagamento_dichiarato_il'),
                        default => $query,
                    }),
            ])
            ->actions([
                // Socio accettato prima del pagamento: un clic quando la quota arriva.
                Tables\Actions\Action::make('quotaIncassata')
                    ->label('Quota incassata')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (User $record): bool => $record->tesseraInAttesaPagamento())
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => 'Quota incassata: '.$record->name)
                    ->modalDescription(fn (User $record): string => 'Confermi di aver ricevuto la quota di tessera? La tessera n. '.$record->numero_tessera.' si attiva e gli arriva via email.')
                    ->modalSubmitActionLabel('Sì, quota incassata')
                    ->action(function (User $record) {
                        try {
                            $inviata = app(RichiesteIscrizioneService::class)->segnaQuotaIncassata($record);
                        } catch (OperazioneNonConsentita $e) {
                            Notification::make()->danger()->title('Operazione non riuscita')->body($e->getMessage())->send();

                            return;
                        }

                        $inviata
                            ? Notification::make()->success()->title('Tessera attivata')->body('Abbiamo mandato la tessera a '.$record->email.'.')->send()
                            : Notification::make()->warning()->title('Tessera attivata, email non partita')->body('Avvisa tu '.$record->email.': la tessera è nella pagina «Il mio account».')->persistent()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
