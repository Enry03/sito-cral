<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use App\Models\Prestito;
use App\Services\OperazioneNonConsentita;
use App\Services\PrestitoService;
use App\Services\RegoleLibreria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LibreriaController extends Controller
{
    public function index(Request $request)
    {
        $ricerca = trim((string) $request->query('q', ''));
        $categoria = (string) $request->query('categoria', '');
        $soloDisponibili = $request->boolean('disponibili');

        Prestito::annullaPrenotazioniScadute();

        $libri = Libro::query()
            ->conDisponibilita()
            ->when($ricerca !== '', function ($query) use ($ricerca) {
                $like = '%'.addcslashes($ricerca, '%_\\').'%';

                $query->where(fn ($q) => $q
                    ->where('titolo', 'like', $like)
                    ->orWhere('autore', 'like', $like)
                    ->orWhere('isbn', 'like', $like)
                    ->orWhere('codice', 'like', $like)
                    ->orWhere('posizione', 'like', $like));
            })
            ->when($categoria !== '', fn ($query) => $query->where('categoria', $categoria))
            ->when($soloDisponibili, fn ($query) => $query->disponibili())
            ->orderBy('titolo')
            ->paginate(12)
            ->withQueryString();

        $categorie = Libro::query()
            ->whereNotNull('categoria')
            ->where('categoria', '!=', '')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');

        return view('libreria.index', compact('libri', 'categorie', 'ricerca', 'categoria', 'soloDisponibili'));
    }

    public function show(Request $request, Libro $libro, RegoleLibreria $regole)
    {
        Prestito::annullaPrenotazioniScadute();

        $libro = Libro::conDisponibilita()->findOrFail($libro->id);

        $utente = $request->user();
        $prestitoUtente = $utente
            ? $libro->prestiti()->attivi()->where('user_id', $utente->id)->first()
            : null;

        return view('libreria.show', [
            'libro' => $libro,
            'prestitoUtente' => $prestitoUtente,
            'regole' => $regole->tutte(),
        ]);
    }

    /** Il socio prenota il libro: lo ritira al CRAL entro qualche giorno. */
    public function presta(Request $request, Libro $libro, PrestitoService $servizio): RedirectResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        try {
            $prenotazione = $servizio->prenota($request->user(), $libro, $request->input('note'));
        } catch (OperazioneNonConsentita $e) {
            return redirect()->route('libreria.show', $libro)->with('errore_prestito', $e->getMessage());
        }

        return redirect()->route('libreria.show', $libro)->with(
            'ok_prestito',
            'Libro prenotato: ritiralo presso il CRAL entro il '.$prenotazione->scadenza->translatedFormat('d F Y').'. Il prestito parte dal giorno in cui lo ritiri.'
        );
    }

    public function annullaPrenotazione(Request $request, Prestito $prestito, PrestitoService $servizio): RedirectResponse
    {
        try {
            $servizio->annullaPrenotazione($request->user(), $prestito);
        } catch (OperazioneNonConsentita $e) {
            return back()->with('errore_prestito', $e->getMessage());
        }

        return back()->with('ok_prestito', 'Prenotazione annullata: il libro torna disponibile per gli altri soci.');
    }

    public function mieiPrestiti(Request $request)
    {
        Prestito::annullaPrenotazioniScadute();

        $prestiti = Prestito::with('libro')
            ->where('user_id', $request->user()->id)
            ->orderByRaw("case stato when 'prenotato' then 0 when 'in_corso' then 1 else 2 end")
            ->orderByDesc('data_prestito')
            ->get();

        return view('libreria.prestiti', compact('prestiti'));
    }
}
