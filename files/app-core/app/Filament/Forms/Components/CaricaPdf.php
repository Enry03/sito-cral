<?php

namespace App\Filament\Forms\Components;

use App\Models\Offerta;
use Filament\Forms\Components\Field;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Caricamento del PDF di un'iniziativa in convenzione. Il browser ricava il numero
 * di pagine e l'anteprima della prima pagina (resources/js/carica-pdf.js).
 *
 * Stato: ['pdf' => file|percorso, 'anteprima' => file|percorso|null, 'nome', 'byte', 'pagine'].
 * Il PDF va nel disco privato, l'anteprima in quello pubblico.
 */
class CaricaPdf extends Field
{
    protected string $view = 'filament.forms.carica-pdf';

    public const MAX_MB = 40;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(['pdf' => null, 'anteprima' => null, 'nome' => null, 'byte' => null, 'pagine' => null]);

        // In modifica il campo parte dal PDF già salvato.
        $this->afterStateHydrated(static function (CaricaPdf $component, ?Offerta $record) {
            if ($record?->pdf) {
                $component->state([
                    'pdf' => $record->pdf,
                    'anteprima' => $record->anteprima,
                    'nome' => $record->pdf_nome,
                    'byte' => $record->pdf_byte,
                    'pagine' => $record->pagine,
                ]);
            }
        });

        $this->rule(static fn () => function (string $attribute, $value, \Closure $fail) {
            $pdf = is_array($value) ? ($value['pdf'] ?? null) : null;

            if (is_string($pdf) && $pdf !== '') {
                return;
            }

            if (! $pdf instanceof TemporaryUploadedFile) {
                $fail('Scegli il PDF da caricare e aspetta che sia pronto.');

                return;
            }

            if ($pdf->getMimeType() !== 'application/pdf') {
                $fail('Il file non è un PDF.');
            }

            if ($pdf->getSize() > self::MAX_MB * 1024 * 1024) {
                $fail('Il PDF supera i '.self::MAX_MB.' MB.');
            }

            $anteprima = $value['anteprima'] ?? null;

            if ($anteprima instanceof TemporaryUploadedFile && $anteprima->getMimeType() !== 'image/jpeg') {
                $fail("L'anteprima del PDF non è valida.");
            }
        });

        $this->dehydrateStateUsing(static function ($state): array {
            $state = is_array($state) ? $state : [];
            $pdf = $state['pdf'] ?? null;
            $nuovo = $pdf instanceof TemporaryUploadedFile;

            return [
                'pdf' => $nuovo ? $pdf->storeAs(Offerta::CARTELLA_PDF, Str::random(40).'.pdf', 'local') : $pdf,
                'anteprima' => ($state['anteprima'] ?? null) instanceof TemporaryUploadedFile
                    ? $state['anteprima']->storeAs(Offerta::CARTELLA_ANTEPRIME, Str::random(32).'.jpg', 'public')
                    : ($state['anteprima'] ?? null),
                'nome' => Str::limit(trim((string) ($state['nome'] ?? '')) ?: ($nuovo ? $pdf->getClientOriginalName() : ''), 200, ''),
                'byte' => $nuovo ? $pdf->getSize() : (isset($state['byte']) ? (int) $state['byte'] : null),
                'pagine' => isset($state['pagine']) && is_numeric($state['pagine']) ? max(1, min(5000, (int) $state['pagine'])) : null,
            ];
        });
    }

    /**
     * Dallo stato del campo alle colonne dell'offerta.
     *
     * @return array<string, mixed>
     */
    public static function colonne(array $stato): array
    {
        return [
            'pdf' => $stato['pdf'] ?? null,
            'anteprima' => $stato['anteprima'] ?? null,
            'pdf_nome' => $stato['nome'] ?: null,
            'pdf_byte' => $stato['byte'] ?? null,
            'pagine' => $stato['pagine'] ?? null,
        ];
    }
}
