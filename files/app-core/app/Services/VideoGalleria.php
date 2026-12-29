<?php

namespace App\Services;

use App\Filament\Forms\Components\CaricaVideo;
use App\Models\Foto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Video nella galleria: un video è una "foto" con tipo video o youtube. Il campo
 * percorso contiene sempre l'immagine di copertina, così miniature, anteprime
 * sfocate e album funzionano come per le foto.
 */
class VideoGalleria
{
    /**
     * Video caricato dal pannello (già compresso dal browser, vedi CaricaVideo).
     *
     * @param  array{video: ?string, copertina: ?string, durata: ?int}  $caricato
     * @param  array<string, mixed>  $comuni  album_id, attivita_id, didascalia...
     */
    public function daFile(array $caricato, array $comuni = [], ?string $copertinaScelta = null): Foto
    {
        throw_unless($caricato['video'] ?? null, OperazioneNonConsentita::class, 'Il video non è stato caricato.');

        $copertina = $copertinaScelta ?: ($caricato['copertina'] ?? null) ?: $this->copertinaSegnaposto();

        return Foto::create([
            ...$comuni,
            'tipo' => Foto::VIDEO,
            'video' => $caricato['video'],
            'percorso' => $copertina,
            'durata' => $caricato['durata'] ?? null,
        ]);
    }

    /**
     * Video di YouTube: si salva il codice e si scarica la sua copertina (se non
     * ne è stata scelta una).
     *
     * @param  array<string, mixed>  $comuni
     */
    public function daYoutube(string $link, array $comuni = [], ?string $copertinaScelta = null): Foto
    {
        $codice = Foto::codiceYoutube($link);

        throw_unless($codice, OperazioneNonConsentita::class, 'Il link non sembra un video di YouTube.');

        return Foto::create([
            ...$comuni,
            'tipo' => Foto::YOUTUBE,
            'youtube_id' => $codice,
            'percorso' => $copertinaScelta ?: $this->copertinaYoutube($codice) ?: $this->copertinaSegnaposto(),
        ]);
    }

    public function copertinaYoutube(string $codice): ?string
    {
        foreach (['maxresdefault', 'hqdefault'] as $formato) {
            try {
                $risposta = Http::timeout(8)->get("https://i.ytimg.com/vi/{$codice}/{$formato}.jpg");
            } catch (\Throwable) {
                return null;
            }

            // YouTube risponde con un'immagine grigia di 120px quando la versione grande non esiste.
            if ($risposta->successful() && str_starts_with((string) $risposta->header('Content-Type'), 'image/') && strlen($risposta->body()) > 3000) {
                $percorso = CaricaVideo::CARTELLA.'/yt-'.$codice.'-'.Str::random(8).'.jpg';
                Storage::disk('public')->put($percorso, $risposta->body());

                return $percorso;
            }
        }

        return null;
    }

    /**
     * Copertina di riserva (blu CRAL con il simbolo play) quando non se ne può
     * ricavare una dal video.
     */
    public function copertinaSegnaposto(): string
    {
        $percorso = CaricaVideo::CARTELLA.'/copertina-'.Str::random(12).'.jpg';

        $img = imagecreatetruecolor(1280, 720);
        $blu = imagecolorallocate($img, 20, 33, 61);
        $rosso = imagecolorallocate($img, 228, 0, 43);
        $bianco = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $blu);
        imagefilledellipse($img, 640, 360, 200, 200, $rosso);
        imagefilledpolygon($img, [612, 312, 612, 408, 696, 360], $bianco);

        ob_start();
        imagejpeg($img, null, 85);
        Storage::disk('public')->put($percorso, (string) ob_get_clean());
        imagedestroy($img);

        return $percorso;
    }
}
