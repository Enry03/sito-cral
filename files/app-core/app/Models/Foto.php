<?php

namespace App\Models;

use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Foto extends Model
{
    use HasFactory;

    protected $table = 'foto';

    protected $fillable = [
        'attivita_id',
        'album_id',
        'percorso',
        'didascalia',
        'in_archivio',
        'tipo',
        'video',
        'youtube_id',
        'durata',
    ];

    public const FOTO = 'foto';

    public const VIDEO = 'video';

    public const YOUTUBE = 'youtube';

    protected $attributes = ['tipo' => self::FOTO];

    protected function casts(): array
    {
        return ['in_archivio' => 'boolean', 'durata' => 'integer'];
    }

    public function isVideo(): bool
    {
        return in_array($this->tipo, [self::VIDEO, self::YOUTUBE], true);
    }

    /**
     * Indirizzo del file video caricato sul sito (servito direttamente da Apache,
     * che lo manda a pezzi: il telefono scarica solo la parte che sta guardando).
     */
    public function videoUrl(): ?string
    {
        return $this->tipo === self::VIDEO && $this->video ? asset('uploads/'.$this->video) : null;
    }

    /**
     * Video di YouTube incorporato in modalità "privacy avanzata" (niente cookie
     * finché non si preme play).
     */
    public function youtubeEmbedUrl(): ?string
    {
        return $this->tipo === self::YOUTUBE && $this->youtube_id
            ? 'https://www.youtube-nocookie.com/embed/'.$this->youtube_id.'?autoplay=1&rel=0&modestbranding=1&playsinline=1'
            : null;
    }

    /** Durata leggibile: 3:07, 1:02:45. */
    public function durataLeggibile(): ?string
    {
        if (! $this->durata) {
            return null;
        }

        $ore = intdiv($this->durata, 3600);
        $minuti = intdiv($this->durata % 3600, 60);
        $secondi = $this->durata % 60;

        return $ore > 0
            ? sprintf('%d:%02d:%02d', $ore, $minuti, $secondi)
            : sprintf('%d:%02d', $minuti, $secondi);
    }

    /**
     * Ricava il codice del video da un link di YouTube in qualsiasi forma
     * (watch?v=, youtu.be/, shorts/, embed/, live/) o dal codice da solo.
     */
    public static function codiceYoutube(?string $link): ?string
    {
        $link = trim((string) $link);

        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $link)) {
            return $link;
        }

        $pattern = '~^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)/'
            .'(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)?([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~i';

        return preg_match($pattern, $link, $m) ? $m[1] : null;
    }

    /**
     * Foto visibili sul sito: quelle ancora "in archivio" (caricate ma non usate)
     * restano riservate al pannello di amministrazione.
     */
    public function scopePubbliche($query)
    {
        return $query->where('in_archivio', false);
    }

    /**
     * Foto che non fanno parte di nessun album: si possono riprendere per
     * un'attività o un album.
     */
    public function scopeSciolte($query)
    {
        return $query->whereNull('album_id');
    }

    protected static function booted(): void
    {
        // Una foto che entra in un album è per forza visibile: esce dall'archivio.
        static::saving(function (Foto $foto) {
            if ($foto->album_id) {
                $foto->in_archivio = false;
            }
        });

        // Appena caricata, la foto viene alleggerita e ne vengono create la
        // miniatura e l'anteprima sfocata. Un errore qui non deve mai impedire
        // il salvataggio: al peggio si userà l'originale.
        static::created(function (Foto $foto) {
            $foto->elaboraImmagine();
        });

        static::updated(function (Foto $foto) {
            if ($foto->wasChanged('percorso')) {
                $vecchio = $foto->getOriginal('percorso');

                if ($vecchio && ! static::where('percorso', $vecchio)->exists()) {
                    app(ImageOptimizer::class)->eliminaDerivati($vecchio);
                }

                $foto->elaboraImmagine();
            }
        });

        static::deleted(function (Foto $foto) {
            if ($foto->percorso && ! static::where('percorso', $foto->percorso)->exists()) {
                app(ImageOptimizer::class)->elimina($foto->percorso);
            }

            if ($foto->video && ! static::where('video', $foto->video)->exists()) {
                Storage::disk('public')->delete($foto->video);
            }
        });
    }

    public function elaboraImmagine(): void
    {
        try {
            app(ImageOptimizer::class)->elabora($this->percorso);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function attivita()
    {
        return $this->belongsTo(Attivita::class);
    }

    public function album()
    {
        return $this->belongsTo(Album::class);
    }

    public function url(): string
    {
        return asset('uploads/'.$this->percorso);
    }

    /**
     * Versione leggera per le griglie (se non esiste usa l'originale).
     */
    public function miniaturaUrl(): string
    {
        $miniatura = ImageOptimizer::percorsoMiniatura($this->percorso);

        return Storage::disk('public')->exists($miniatura) ? asset('uploads/'.$miniatura) : $this->url();
    }

    /**
     * Anteprima minuscola mostrata (sfocata) al posto della foto riservata:
     * l'indirizzo della foto vera non compare mai nella pagina.
     */
    public function sfocataUrl(): string
    {
        $sfocata = ImageOptimizer::percorsoSfocata($this->percorso);

        return Storage::disk('public')->exists($sfocata)
            ? asset('uploads/'.$sfocata)
            : asset('images/foto-riservata.svg');
    }
}
