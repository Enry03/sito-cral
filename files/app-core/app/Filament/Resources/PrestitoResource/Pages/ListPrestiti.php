<?php

namespace App\Filament\Resources\PrestitoResource\Pages;

use App\Filament\Resources\PrestitoResource;
use App\Models\Prestito;
use App\Services\RegoleLibreria;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPrestiti extends ListRecords
{
    protected static string $resource = PrestitoResource::class;

    public function mount(): void
    {
        // Le prenotazioni non ritirate in tempo si chiudono da sole.
        Prestito::annullaPrenotazioniScadute();

        parent::mount();
    }

    public function getSubheading(): ?string
    {
        return 'Le prenotazioni dal sito arrivano in «Da consegnare»: quando date il libro premete «Consegnato».';
    }

    public function getTabs(): array
    {
        return [
            'da_consegnare' => Tab::make('Da consegnare')
                ->icon('heroicon-o-bookmark')
                ->badge(fn () => Prestito::prenotati()->count() ?: null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->prenotati()->reorder('scadenza')),
            'in_prestito' => Tab::make('In prestito')
                ->icon('heroicon-o-book-open')
                ->badge(fn () => Prestito::inCorso()->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->inCorso()),
            'in_ritardo' => Tab::make('In ritardo')
                ->icon('heroicon-o-exclamation-triangle')
                ->badge(fn () => Prestito::scaduti()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->scaduti()->reorder('scadenza')),
            'storico' => Tab::make('Storico')
                ->icon('heroicon-o-archive-box')
                ->modifyQueryUsing(fn (Builder $query) => $query->chiusi()),
            'tutti' => Tab::make('Tutti'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Prestito::prenotati()->exists() ? 'da_consegnare' : 'in_prestito';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Registra un prestito'),

            Actions\ActionGroup::make([
                Actions\Action::make('regole')
                    ->label('Regole dei prestiti')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalHeading('Regole dei prestiti')
                    ->modalDescription('Valgono per le nuove prenotazioni e i nuovi prestiti: quelli già registrati non cambiano.')
                    ->modalSubmitActionLabel('Salva')
                    ->fillForm(fn (): array => app(RegoleLibreria::class)->tutte())
                    ->form(collect(RegoleLibreria::CAMPI)->map(fn (array $campo, string $chiave) => Forms\Components\TextInput::make($chiave)
                        ->label($campo[0])
                        ->numeric()
                        ->integer()
                        ->minValue($campo[1])
                        ->maxValue($campo[2])
                        ->required())->values()->all())
                    ->action(function (array $data): void {
                        app(RegoleLibreria::class)->salva($data);
                        Notification::make()->success()->title('Regole salvate')->send();
                    }),

                Actions\Action::make('svuotaStorico')
                    ->label('Svuota storico')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->modalHeading('Svuota lo storico dei prestiti')
                    ->modalDescription('Si eliminano i prestiti restituiti e annullati (anche più vecchi di una certa data, se la scegli). Prenotazioni e prestiti in corso restano. Non si può annullare.')
                    ->modalSubmitActionLabel('Svuota')
                    ->form([
                        Forms\Components\DatePicker::make('prima_del')
                            ->label('Solo quelli chiusi prima del (facoltativo)')
                            ->displayFormat('d/m/Y')
                            ->maxDate(today()),
                        Forms\Components\TextInput::make('conferma')
                            ->label('Per confermare scrivi SVUOTA')
                            ->required()
                            ->in(['SVUOTA', 'svuota'])
                            ->validationMessages(['in' => 'Scrivi SVUOTA per confermare.']),
                    ])
                    ->action(function (array $data): void {
                        $eliminati = Prestito::chiusi()
                            ->when($data['prima_del'] ?? null, fn (Builder $q, $data) => $q->whereDate('updated_at', '<', $data))
                            ->delete();

                        Notification::make()->success()->title("Storico svuotato: {$eliminati} prestiti eliminati")->send();
                    }),
            ])
                ->label('Altre azioni')
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->button(),
        ];
    }
}
