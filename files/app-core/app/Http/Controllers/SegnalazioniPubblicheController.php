<?php

namespace App\Http\Controllers;

use App\Models\Segnalazione;
use Illuminate\Support\Facades\Storage;

/**
 * Le segnalazioni che gli amministratori hanno scelto di pubblicare, per chi ha un
 * account approvato. Solo il testo scritto per il sito: mai mittente o messaggio
 * originale.
 */
class SegnalazioniPubblicheController extends Controller
{
    public function index()
    {
        return view('segnalazioni.pubbliche', [
            'segnalazioni' => Segnalazione::pubblicate()->paginate(12),
        ]);
    }

    public function allegato(Segnalazione $segnalazione)
    {
        abort_unless($segnalazione->isPubblicaVisibile() && $segnalazione->haAllegatoPubblico(), 404);
        abort_unless(Storage::disk('local')->exists($segnalazione->allegato), 404);

        return Storage::disk('local')->download($segnalazione->allegato, $segnalazione->allegato_nome ?: 'allegato', ['X-Robots-Tag' => 'noindex']);
    }
}
