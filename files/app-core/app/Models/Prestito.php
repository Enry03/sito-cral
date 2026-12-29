<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Prestito extends Model
{
    protected $table = 'prestiti';

    protected $fillable = [
        'libro_id',
        'user_id',
        'libro_titolo',
        'libro_codice',
        'utente_nome',
        'utente_tessera',
        'stato',
        'prenotato_il',
        'data_prestito',
        'scadenza',
        'restituito_il',
        'sollecito_il',
        'note',
    ];

    /** Il socio l'ha prenotato dal sito e deve ancora ritirarlo (scadenza = ritirare entro). */
    public const PRENOTATO = 'prenotato';

    public const IN_CORSO = 'in_corso';

    public const RESTITUITO = 'restituito';

    public const ANNULLATO = 'annullato';

    /** Stati che tengono occupata una copia del libro. */
    public const ATTIVI = [self::PRENOTATO, self::IN_CORSO];

    protected $casts = [
        'data_prestito' => 'date',
        'scadenza' => 'date',
        'restituito_il' => 'date',
        'prenotato_il' => 'datetime',
        'sollecito_il' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Copia di titolo, codice e nome nello storico (vedi migration).
        static::creating(function (Prestito $prestito) {
            if ($prestito->libro_id && empty($prestito->libro_titolo)) {
                $libro = Libro::find($prestito->libro_id);
                $prestito->libro_titolo = $libro?->titolo ?? '';
                $prestito->libro_codice = $libro?->posizione ?: ($libro?->codice ?: $libro?->isbn);
            }

            if ($prestito->user_id && empty($prestito->utente_nome)) {
                $utente = User::find($prestito->user_id);
                $prestito->utente_nome = $utente?->name ?? '';
                $prestito->utente_tessera = $utente?->numero_tessera;
            }
        });
    }

    public function libro()
    {
        return $this->belongsTo(Libro::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeInCorso(Builder $query): Builder
    {
        return $query->where('stato', self::IN_CORSO);
    }

    public function scopePrenotati(Builder $query): Builder
    {
        return $query->where('stato', self::PRENOTATO);
    }

    /** Prenotati o in prestito: la copia è occupata. */
    public function scopeAttivi(Builder $query): Builder
    {
        return $query->whereIn('stato', self::ATTIVI);
    }

    public function scopeChiusi(Builder $query): Builder
    {
        return $query->whereIn('stato', [self::RESTITUITO, self::ANNULLATO]);
    }

    /**
     * Le prenotazioni non ritirate entro il termine si annullano da sole e il libro
     * torna disponibile. Non c'è un'operazione pianificata sul server: si controlla
     * quando qualcuno apre la libreria o l'elenco dei prestiti.
     */
    public static function annullaPrenotazioniScadute(): int
    {
        return rescue(function (): int {
            $scadute = static::prenotati()->whereDate('scadenza', '<', today())->get();

            foreach ($scadute as $prenotazione) {
                $prenotazione->update([
                    'stato' => self::ANNULLATO,
                    'note' => trim(($prenotazione->note ? $prenotazione->note.' · ' : '').'Prenotazione non ritirata entro il '.$prenotazione->scadenza->format('d/m/Y').': annullata automaticamente.'),
                ]);
            }

            return $scadute->count();
        }, 0, false);
    }

    public function scopeScaduti(Builder $query): Builder
    {
        return $query->where('stato', 'in_corso')->whereDate('scadenza', '<', today());
    }

    public function isInCorso(): bool
    {
        return $this->stato === self::IN_CORSO;
    }

    public function isPrenotato(): bool
    {
        return $this->stato === self::PRENOTATO;
    }

    public function isAttivo(): bool
    {
        return in_array($this->stato, self::ATTIVI, true);
    }

    public function isInRitardo(): bool
    {
        return $this->isInCorso() && $this->scadenza->toDateString() < today()->toDateString();
    }

    public function statoLabel(): string
    {
        return match (true) {
            $this->isInRitardo() => 'In ritardo',
            $this->isPrenotato() => 'Da ritirare',
            $this->stato === 'in_corso' => 'In prestito',
            $this->stato === 'restituito' => 'Restituito',
            default => 'Annullato',
        };
    }

    /** Il CRAL consegna il libro prenotato: il prestito parte da oggi. */
    public function consegna(?\DateTimeInterface $scadenza = null): void
    {
        $this->update([
            'stato' => self::IN_CORSO,
            'data_prestito' => today(),
            'scadenza' => $scadenza ?? today()->addDays(app(\App\Services\RegoleLibreria::class)->giorniPrestito()),
        ]);
    }

    public function registraRestituzione(): void
    {
        $this->update(['stato' => self::RESTITUITO, 'restituito_il' => today()]);
    }

    public function annulla(): void
    {
        $this->update(['stato' => 'annullato']);
    }

    public function prolunga(int $giorni): void
    {
        $this->update(['scadenza' => $this->scadenza->copy()->addDays($giorni)]);
    }
}
