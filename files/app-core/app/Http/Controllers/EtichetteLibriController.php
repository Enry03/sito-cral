<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;

/**
 * Foglio A4 di etichette da stampare e attaccare ai libri: codice CRAL, titolo,
 * autore e un QR che apre la scheda del libro sul sito. I libri si scelgono nel
 * pannello (Libri → seleziona → «Stampa etichette»).
 */
class EtichetteLibriController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $ids = array_map('intval', (array) $request->session()->get('etichette_libri', []));

        $libri = Libro::query()
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (Libro $l) => ($l->posizione ? "0" : "1").($l->posizione ?? $l->titolo), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $writer = new SvgWriter();
        $qr = $libri->mapWithKeys(fn (Libro $l) => [
            $l->id => $writer->write(new QrCode(data: route('libreria.show', $l), size: 160, margin: 0))->getDataUri(),
        ]);

        return response()
            ->view('pannello.etichette-libri', [
                'libri' => $libri,
                'qr' => $qr,
                'salto' => max(0, min(23, (int) $request->query('salta', 0))),
            ])
            ->header('X-Robots-Tag', 'noindex');
    }
}
