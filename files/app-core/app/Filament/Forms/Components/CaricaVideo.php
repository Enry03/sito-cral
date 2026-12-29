<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Caricamento di un video nella galleria. Il video viene compresso nel browser di
 * chi lo carica (circa 720p, leggero da guardare anche col telefono) prima di
 * partire, e ne viene ricavata l'immagine di copertina: al server arriva già
 * pronto, perché sull'hosting non ci sono programmi per convertire i video.
 *
 * Stato: ['video' => file, 'copertina' => file|null, 'durata' => secondi|null].
 * Al salvataggio i file vengono spostati nel disco pubblico e lo stato diventa
 * ['video' => percorso, 'copertina' => percorso|null, 'durata' => int|null].
 *
 * Il codice del browser è in resources/js/carica-video.js.
 */
class CaricaVideo extends Field
{
    protected string $view = 'filament.forms.carica-video';

    public const CARTELLA = 'galleria/video';

    public const MAX_MB = 120;

    public const TIPI_VIDEO = ['video/mp4', 'video/quicktime', 'video/webm', 'video/x-m4v'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(['video' => null, 'copertina' => null, 'durata' => null]);

        $this->rule(static fn () => function (string $attribute, $value, \Closure $fail) {
            $video = is_array($value) ? ($value['video'] ?? null) : null;

            if (! $video instanceof TemporaryUploadedFile) {
                $fail('Scegli il video da caricare e aspetta che sia pronto.');

                return;
            }

            if (! in_array($video->getMimeType(), self::TIPI_VIDEO, true)) {
                $fail('Il file non è un video MP4, MOV o WebM.');
            }

            if ($video->getSize() > self::MAX_MB * 1024 * 1024) {
                $fail('Il video supera i '.self::MAX_MB.' MB anche dopo la compressione: accorcialo oppure caricalo su YouTube e incolla il link.');
            }

            $copertina = $value['copertina'] ?? null;

            if ($copertina instanceof TemporaryUploadedFile && ! in_array($copertina->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $fail('La copertina del video non è valida.');
            }
        });

        $this->dehydrateStateUsing(static function ($state): array {
            $state = is_array($state) ? $state : [];

            return [
                'video' => self::salva($state['video'] ?? null),
                'copertina' => self::salva($state['copertina'] ?? null),
                'durata' => isset($state['durata']) && is_numeric($state['durata']) ? max(0, min(86400, (int) round($state['durata']))) : null,
            ];
        });
    }

    private static function salva(mixed $file): ?string
    {
        if (is_string($file) && $file !== '') {
            return $file;
        }

        if (! $file instanceof TemporaryUploadedFile) {
            return null;
        }

        $estensione = match ($file->getMimeType()) {
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'mp4',
        };

        return $file->storeAs(self::CARTELLA, Str::random(32).'.'.$estensione, 'public') ?: null;
    }
}
