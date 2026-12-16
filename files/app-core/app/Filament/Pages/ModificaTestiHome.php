<?php

namespace App\Filament\Pages;

use App\Services\TestiHome;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Testi della home page: titolo, frasi, pulsanti e riquadri si cambiano da qui,
 * senza toccare il codice. Un campo svuotato torna al testo originale.
 */
class ModificaTestiHome extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Testi della home';

    protected static ?string $title = 'Testi della home page';

    protected static ?string $slug = 'testi-home';

    protected static ?int $navigationSort = 7;

    protected static string $view = 'filament.pages.testi-home';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $testi = app(TestiHome::class);

        $this->form->fill(collect(TestiHome::campi())
            ->mapWithKeys(fn ($campo, string $chiave) => [$chiave => $testi->get($chiave)])
            ->all());
    }

    public function getSubheading(): ?string
    {
        return 'Cambia i testi della pagina iniziale del sito. Se svuoti un campo torna il testo originale. Le foto e le attività in evidenza si aggiornano da sole.';
    }

    public function form(Form $form): Form
    {
        $sezioni = [];

        foreach (TestiHome::CAMPI as $titolo => $campi) {
            $componenti = [];

            foreach ($campi as $chiave => [$etichetta, $originale, $tipo, $massimo]) {
                $componente = $tipo === 'riga'
                    ? Forms\Components\TextInput::make($chiave)
                    : Forms\Components\Textarea::make($chiave)->rows($tipo === 'elenco' ? 4 : 3)->autosize();

                $componenti[] = $componente
                    ->label($etichetta)
                    ->placeholder($originale)
                    ->maxLength($massimo)
                    ->helperText($tipo === 'elenco' ? 'Scrivi un vantaggio per riga: ognuno compare con il segno di spunta.' : null)
                    ->columnSpan($tipo === 'riga' ? 1 : 'full');
            }

            $sezioni[] = Forms\Components\Section::make($titolo)
                ->schema($componenti)
                ->columns(2)
                ->collapsible();
        }

        return $form->statePath('data')->schema($sezioni);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vedi')
                ->label('Vedi la home')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(route('home'), shouldOpenInNewTab: true),
            Action::make('ripristina')
                ->label('Ripristina i testi originali')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Tutti i testi della home tornano come erano all\'inizio. Le modifiche fatte qui si perdono.')
                ->action(function () {
                    app(TestiHome::class)->ripristina();
                    $this->mount();
                    Notification::make()->success()->title('Testi originali ripristinati')->send();
                }),
        ];
    }

    /**
     * @return array<int, Forms\Components\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('salva')
                ->label('Salva i testi')
                ->submit('salva'),
        ];
    }

    public function salva(): void
    {
        app(TestiHome::class)->salva($this->form->getState());

        Notification::make()->success()->title('Testi salvati')->body('La home page mostra già i nuovi testi.')->send();
    }
}
