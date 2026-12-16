<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Documento allegato a un'attività (regolamento, programma, modulo...): PDF o Word.
 * Il file sta nel disco privato (storage/app/private/allegati-attivita), quindi non
 * ha un indirizzo pubblico: lo scarica solo chi ha un account approvato, passando
 * dal sito (vedi AllegatoAttivitaController).
 */
class AllegatoAttivita extends Model
{
    protected $table = 'allegati_attivita';

    /** Tipi di file ammessi: PDF, Word e OpenOffice/LibreOffice. */
    public const ESTENSIONI = ['pdf', 'doc', 'docx', 'odt'];

    public const MIME = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.oasis.opendocument.text',
    ];

    /** Dimensione massima in KB (10 MB). */
    public const MAX_KB = 10240;

    protected $fillable = ['attivita_id', 'titolo', 'file', 'nome_originale', 'ordine'];

    protected $casts = [
        'ordine' => 'integer',
    ];

    public function attivita(): BelongsTo
    {
        return $this->belongsTo(Attivita::class);
    }

    public function estensione(): string
    {
        return Str::lower(pathinfo($this->nome_originale ?: $this->file, PATHINFO_EXTENSION));
    }

    public function tipoLabel(): string
    {
        return match ($this->estensione()) {
            'pdf' => 'PDF',
            'doc', 'docx' => 'Word',
            'odt' => 'Documento',
            default => Str::upper($this->estensione()) ?: 'File',
        };
    }

    public function esiste(): bool
    {
        return filled($this->file) && Storage::disk('local')->exists($this->file);
    }

    public function dimensioneLabel(): ?string
    {
        if (! $this->esiste()) {
            return null;
        }

        $byte = Storage::disk('local')->size($this->file);

        return $byte >= 1048576
            ? number_format($byte / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($byte / 1024)).' KB';
    }

    /** Nome del file scaricato: il titolo, leggibile, con l'estensione giusta. */
    public function nomeScaricato(): string
    {
        $base = Str::slug($this->titolo) ?: 'allegato';

        return $base.($this->estensione() ? '.'.$this->estensione() : '');
    }

    protected static function booted(): void
    {
        // Sostituendo il file, quello vecchio viene tolto dal server.
        static::updating(function (AllegatoAttivita $allegato) {
            $vecchio = $allegato->getOriginal('file');

            if ($allegato->isDirty('file') && filled($vecchio)) {
                Storage::disk('local')->delete($vecchio);
            }
        });

        static::deleted(function (AllegatoAttivita $allegato) {
            if (filled($allegato->file)) {
                Storage::disk('local')->delete($allegato->file);
            }
        });
    }
}
