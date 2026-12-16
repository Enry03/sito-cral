<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Segnalazione al CRAL: una proposta o un problema su una convenzione, un'attività,
 * un'iniziativa esterna o altro. La può mandare chiunque (anche senza account): arriva
 * per email agli amministratori e resta nel pannello con il suo stato.
 *
 * L'eventuale allegato sta nel disco privato (storage/app/private/segnalazioni): non è
 * raggiungibile dal web, lo scaricano solo gli amministratori dal pannello.
 */
class Segnalazione extends Model
{
    protected $table = 'segnalazioni';

    public const CATEGORIE = [
        'convenzione' => 'Convenzione',
        'attivita' => 'Attività',
        'iniziativa_esterna' => 'Iniziativa esterna',
        'altro' => 'Altro',
    ];

    public const STATI = [
        'nuova' => 'Nuova',
        'letta' => 'Letta',
        'risolta' => 'Risolta',
    ];

    protected $fillable = [
        'user_id',
        'nome',
        'email',
        'categoria',
        'convenzione_id',
        'attivita_id',
        'riferimento',
        'messaggio',
        'allegato',
        'allegato_nome',
        'stato',
        'note',
    ];

    protected $attributes = [
        'stato' => 'nuova',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function convenzione(): BelongsTo
    {
        return $this->belongsTo(Convenzione::class);
    }

    public function attivita(): BelongsTo
    {
        return $this->belongsTo(Attivita::class);
    }

    public function scopeNuove(Builder $query): Builder
    {
        return $query->where('stato', 'nuova');
    }

    public function categoriaLabel(): string
    {
        return self::CATEGORIE[$this->categoria] ?? (string) $this->categoria;
    }

    public function statoLabel(): string
    {
        return self::STATI[$this->stato] ?? (string) $this->stato;
    }

    /**
     * Di cosa parla: la convenzione o l'attività scelta dall'elenco, oppure il testo
     * scritto a mano (nome dell'iniziativa, oggetto, convenzione nuova...).
     */
    public function argomento(): ?string
    {
        $parti = array_filter([
            $this->convenzione?->nome,
            $this->attivita?->titolo,
            $this->riferimento,
        ], fn ($valore) => filled($valore));

        return $parti ? implode(' — ', array_unique($parti)) : null;
    }

    protected static function booted(): void
    {
        static::deleted(function (Segnalazione $segnalazione) {
            if ($segnalazione->allegato) {
                Storage::disk('local')->delete($segnalazione->allegato);
            }
        });
    }
}
