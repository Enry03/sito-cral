<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Libro extends Model
{
    protected $table = 'libri';

    protected $fillable = [
        'titolo',
        'autore',
        'isbn',
        'codice',
        'posizione',
        'librarything_id',
        'editore',
        'anno',
        'categoria',
        'descrizione',
        'copertina',
        'copie_totali',
    ];

    protected $casts = [
        'anno' => 'integer',
        'copie_totali' => 'integer',
    ];

    public function prestiti()
    {
        return $this->hasMany(Prestito::class);
    }

    /**
     * Aggiunge il conteggio delle copie occupate, in prestito o prenotate (serve a
     * calcolare le copie disponibili senza una query per ogni libro).
     */
    public function scopeConDisponibilita(Builder $query): Builder
    {
        return $query->withCount(['prestiti as in_prestito_count' => fn ($q) => $q->whereIn('stato', Prestito::ATTIVI)]);
    }

    /** Libri con almeno una copia libera (né in prestito né prenotata). */
    public function scopeDisponibili(Builder $query): Builder
    {
        return $query->whereRaw(
            'copie_totali > (select count(*) from prestiti where prestiti.libro_id = libri.id and prestiti.stato in (?, ?))',
            Prestito::ATTIVI
        );
    }

    /** Copie in prestito o prenotate. */
    public function copieInPrestito(): int
    {
        return $this->in_prestito_count ?? $this->prestiti()->whereIn('stato', Prestito::ATTIVI)->count();
    }

    public function haPrestitiAttivi(): bool
    {
        return $this->prestiti()->whereIn('stato', Prestito::ATTIVI)->exists();
    }

    public function copieDisponibili(): int
    {
        return max(0, $this->copie_totali - $this->copieInPrestito());
    }

    public function isDisponibile(): bool
    {
        return $this->copieDisponibili() > 0;
    }

    /**
     * Prossima "posizione" libera, nello stesso formato della tessera: CRAL-0001,
     * CRAL-0002... (è un suggerimento: l'amministratore può scrivere altro).
     */
    public static function prossimaPosizione(): string
    {
        $ultimo = static::whereNotNull('posizione')
            ->pluck('posizione')
            ->map(fn ($valore) => preg_match('/^CRAL-(\d+)$/i', (string) $valore, $m) ? (int) $m[1] : 0)
            ->max();

        return 'CRAL-'.str_pad(((int) $ultimo) + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Dà il codice CRAL ai libri che non l'hanno (es. quelli importati), in ordine di
     * titolo, continuando la numerazione. Restituisce quanti libri sono stati numerati.
     *
     * @param  iterable<Libro>|null  $libri  null = tutti i libri senza codice
     */
    public static function assegnaPosizioni(?iterable $libri = null): int
    {
        $libri ??= static::query()->where(fn ($q) => $q->whereNull('posizione')->orWhere('posizione', ''))->orderBy('titolo')->get();
        $numerati = 0;

        foreach ($libri as $libro) {
            if (filled($libro->posizione)) {
                continue;
            }

            $libro->update(['posizione' => static::prossimaPosizione()]);
            $numerati++;
        }

        return $numerati;
    }

    public function copertinaUrl(): ?string
    {
        return $this->copertina ? asset('uploads/'.$this->copertina) : null;
    }

    protected static function booted(): void
    {
        static::deleting(function (Libro $libro) {
            if ($libro->haPrestitiAttivi()) {
                throw new \RuntimeException('Il libro è in prestito o prenotato: registra prima la restituzione o annulla la prenotazione.');
            }
        });

        static::deleted(function (Libro $libro) {
            if ($libro->copertina) {
                Storage::disk('public')->delete($libro->copertina);
            }
        });
    }
}
