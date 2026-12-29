<?php

namespace App\Filament\Resources\LibroResource\RelationManagers;

use App\Models\Prestito;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Nella scheda del libro: chi l'ha avuto e quando (solo lettura; le operazioni
 * si fanno da Prestiti).
 */
class PrestitiRelationManager extends RelationManager
{
    protected static string $relationship = 'prestiti';

    protected static ?string $title = 'Prestiti di questo libro';

    protected static ?string $modelLabel = 'prestito';

    protected static ?string $pluralModelLabel = 'prestiti';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $attivi = $ownerRecord->prestiti()->whereIn('stato', Prestito::ATTIVI)->count();

        return $attivi > 0 ? (string) $attivi : null;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('data_prestito', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('data_prestito')->label('Data')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('utente_nome')->label('Socio')->searchable(),
                Tables\Columns\TextColumn::make('utente_tessera')->label('Tessera')->placeholder('—'),
                Tables\Columns\TextColumn::make('scadenza')->label('Scadenza')->date('d/m/Y'),
                Tables\Columns\TextColumn::make('restituito_il')->label('Restituito il')->date('d/m/Y')->placeholder('—'),
                Tables\Columns\TextColumn::make('stato')
                    ->label('Stato')
                    ->badge()
                    ->state(fn (Prestito $record): string => $record->statoLabel())
                    ->color(fn (Prestito $record): string => match (true) {
                        $record->isInRitardo() => 'danger',
                        $record->isPrenotato() => 'info',
                        $record->isInCorso() => 'warning',
                        $record->stato === Prestito::RESTITUITO => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('note')->limit(40)->tooltip(fn (Prestito $record): ?string => $record->note)->placeholder('—'),
            ])
            ->emptyStateHeading('Mai prestato');
    }
}
