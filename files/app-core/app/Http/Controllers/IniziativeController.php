<?php

namespace App\Http\Controllers;

use App\Models\Offerta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Iniziative in convenzione in PDF (es. i viaggi delle agenzie): elenco, lettore
 * che fa scorrere le pagine e file del PDF. Solo per chi ha un account approvato
 * (middleware nelle rotte).
 */
class IniziativeController extends Controller
{
    public function index()
    {
        return view('iniziative.index', [
            'offerte' => Offerta::visibili()->get(),
        ]);
    }

    public function show(Request $request, Offerta $offerta)
    {
        // Gli amministratori possono vedere anche quelle nascoste o scadute (anteprima dal pannello).
        abort_unless($offerta->isVisibile() || $request->user()->isAdmin(), 404);

        return view('iniziative.show', [
            'offerta' => $offerta,
            'altre' => Offerta::visibili()->whereKeyNot($offerta->getKey())->take(6)->get(),
        ]);
    }

    public function pdf(Request $request, Offerta $offerta)
    {
        abort_unless($offerta->isVisibile() || $request->user()->isAdmin(), 404);
        abort_unless($offerta->pdf && Storage::disk('local')->exists($offerta->pdf), 404);

        $nome = $offerta->pdf_nome ?: str($offerta->titolo)->slug().'.pdf';
        $intestazioni = ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex'];

        return $request->boolean('scarica')
            ? Storage::disk('local')->download($offerta->pdf, $nome, $intestazioni)
            : Storage::disk('local')->response($offerta->pdf, $nome, $intestazioni);
    }
}
