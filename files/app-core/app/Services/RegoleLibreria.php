<?php

namespace App\Services;

use App\Models\Impostazione;

/**
 * Regole dei prestiti modificabili dal pannello (Prestiti → «Regole dei prestiti»).
 * Se non sono mai state cambiate valgono quelle del file di configurazione.
 */
class RegoleLibreria
{
    private const PREFISSO = 'libreria.';

    /** chiave => [etichetta, minimo, massimo] */
    public const CAMPI = [
        'giorni_prestito' => ['Durata del prestito (giorni)', 1, 365],
        'max_libri' => ['Libri in prestito contemporaneamente per socio (0 = nessun limite)', 0, 50],
        'giorni_ritiro' => ['Giorni per ritirare un libro prenotato', 1, 60],
    ];

    private ?array $valori = null;

    public function giorniPrestito(): int
    {
        return $this->valore('giorni_prestito', (int) config('cral.prestito.giorni', 30));
    }

    public function maxLibri(): int
    {
        return $this->valore('max_libri', (int) config('cral.prestito.max_attivi', 3));
    }

    public function giorniRitiro(): int
    {
        return $this->valore('giorni_ritiro', (int) config('cral.prestito.giorni_ritiro', 7));
    }

    /** @return array<string, int> */
    public function tutte(): array
    {
        return [
            'giorni_prestito' => $this->giorniPrestito(),
            'max_libri' => $this->maxLibri(),
            'giorni_ritiro' => $this->giorniRitiro(),
        ];
    }

    /** @param array<string, mixed> $dati */
    public function salva(array $dati): void
    {
        foreach (self::CAMPI as $chiave => [, $min, $max]) {
            if (! array_key_exists($chiave, $dati) || $dati[$chiave] === null || $dati[$chiave] === '') {
                continue;
            }

            $valore = max($min, min($max, (int) $dati[$chiave]));
            Impostazione::updateOrCreate(['chiave' => self::PREFISSO.$chiave], ['valore' => (string) $valore]);
        }

        $this->valori = null;
    }

    private function valore(string $chiave, int $predefinito): int
    {
        $this->valori ??= rescue(
            fn () => Impostazione::query()->where('chiave', 'like', self::PREFISSO.'%')->pluck('valore', 'chiave')->all(),
            [],
            false,
        );

        $valore = $this->valori[self::PREFISSO.$chiave] ?? null;

        return is_numeric($valore) ? (int) $valore : $predefinito;
    }
}
