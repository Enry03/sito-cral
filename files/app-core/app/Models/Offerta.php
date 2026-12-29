<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Iniziativa in convenzione mandata da fuori (es. un viaggio di un'agenzia), di
 * solito un PDF. Si vede in home e nella pagina «Iniziative» solo da chi ha un
 * account approvato.
 *
 * Il PDF sta nel disco privato (storage/app/private/offerte) e passa sempre dal
 * controllo d'accesso; l'anteprima (la prima pagina, ricavata dal browser di chi
 * la carica) è un'immagine leggera nel disco pubblico, usata nelle schede.
 */
class Offerta extends Model
{
    protected $table = 'offerte';

    public const CARTELLA_PDF = 'offerte';

    public const CARTELLA_ANTEPRIME = 'offerte/anteprime';

    protected $fillable = [
        'titolo',
        'proponente',
        'descrizione',
        'pdf',
        'pdf_nome',
        'pdf_byte',
        'pagine',
        'anteprima',
        'valida_fino',
        'pubblicata',
        'ordine',
    ];

    protected $attributes = [
        'pubblicata' => true,
        'ordine' => 0,
    ];

    protected function casts(): array
    {
        return [
            'valida_fino' => 'date',
            'pubblicata' => 'boolean',
            'pdf_byte' => 'integer',
            'pagine' => 'integer',
            'ordine' => 'integer',
        ];
    }

    /** Pubblicate e non scadute, nell'ordine scelto (poi le più recenti). */
    public function scopeVisibili(Builder $query): Builder
    {
        return $query->where('pubblicata', true)
            ->where(fn (Builder $q) => $q->whereNull('valida_fino')->orWhereDate('valida_fino', '>=', today()))
            ->orderBy('ordine')
            ->orderByDesc('created_at');
    }

    public function isVisibile(): bool
    {
        return $this->pubblicata && (! $this->valida_fino || $this->valida_fino->gte(today()));
    }

    public function isScaduta(): bool
    {
        return $this->valida_fino !== null && $this->valida_fino->lt(today());
    }

    public function anteprimaUrl(): ?string
    {
        return $this->anteprima ? asset('uploads/'.$this->anteprima) : null;
    }

    public function pesoLeggibile(): ?string
    {
        if (! $this->pdf_byte) {
            return null;
        }

        return $this->pdf_byte >= 1048576
            ? number_format($this->pdf_byte / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($this->pdf_byte / 1024)).' KB';
    }

    protected static function booted(): void
    {
        static::updated(function (Offerta $offerta) {
            if ($offerta->wasChanged('pdf') && $offerta->getOriginal('pdf')) {
                Storage::disk('local')->delete($offerta->getOriginal('pdf'));
            }

            if ($offerta->wasChanged('anteprima') && $offerta->getOriginal('anteprima')) {
                Storage::disk('public')->delete($offerta->getOriginal('anteprima'));
            }
        });

        static::deleted(function (Offerta $offerta) {
            if ($offerta->pdf) {
                Storage::disk('local')->delete($offerta->pdf);
            }

            if ($offerta->anteprima) {
                Storage::disk('public')->delete($offerta->anteprima);
            }
        });
    }
}
