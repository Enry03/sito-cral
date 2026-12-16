<?php

namespace App\Http\Controllers;

use App\Models\AllegatoAttivita;
use App\Models\Attivita;
use Illuminate\Support\Facades\Storage;

/**
 * Scarica un documento allegato a un'attività. Lo possono fare gli iscritti al sito,
 * i soci e gli amministratori (rotta protetta da "auth" e "socio.attivo"); il file sta
 * nel disco privato, quindi questa è l'unica strada per arrivarci.
 */
class AllegatoAttivitaController extends Controller
{
    public function download(string $slug, AllegatoAttivita $allegato)
    {
        $attivita = Attivita::where('slug', $slug)->firstOrFail();

        // L'allegato deve essere di questa attività, e l'attività visibile (o chi scarica è un amministratore).
        abort_unless($allegato->attivita_id === $attivita->id, 404);
        abort_unless($attivita->pubblicata || auth()->user()->isAdmin(), 404);
        abort_unless($allegato->esiste(), 404);

        return Storage::disk('local')->download($allegato->file, $allegato->nomeScaricato(), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
