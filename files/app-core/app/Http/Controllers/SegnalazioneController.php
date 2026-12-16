<?php

namespace App\Http\Controllers;

use App\Mail\NuovaSegnalazione;
use App\Models\Attivita;
use App\Models\Convenzione;
use App\Models\Segnalazione;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * "Segnala al CRAL": proposte e problemi su convenzioni, attività, iniziative esterne
 * o altro. La pagina è aperta anche a chi non ha un account; contro lo spam ci sono un
 * campo trappola invisibile, un tempo minimo di compilazione e un limite di invii.
 */
class SegnalazioneController extends Controller
{
    /** Chi compila il modulo in meno di questi secondi è quasi certamente un programma. */
    public const SECONDI_MINIMI = 3;

    public function create(Request $request)
    {
        $utente = $request->user();

        return view('segnalazioni.create', [
            'utente' => $utente,
            'categorie' => Segnalazione::CATEGORIE,
            'attivita' => $this->attivitaInElenco(),
            // Le convenzioni sono riservate a chi ha un account: gli ospiti scrivono il nome a mano.
            'convenzioni' => $this->convenzioniInElenco($utente),
            'inizio' => Crypt::encryptString((string) now()->timestamp),
            'preselezione' => [
                'categoria' => array_key_exists((string) $request->query('categoria'), Segnalazione::CATEGORIE) ? $request->query('categoria') : null,
                'attivita_id' => $request->integer('attivita') ?: null,
                'convenzione_id' => $request->integer('convenzione') ?: null,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $utente = $request->user();

        // Campo trappola (invisibile alle persone) o modulo compilato troppo in fretta:
        // si risponde "grazie" come sempre, ma non si salva nulla.
        if (filled($request->input('sito_web')) || $this->compilatoTroppoInFretta($request)) {
            return redirect()->route('segnalazioni.create')->with('ok_segnalazione', true);
        }

        $conElenco = $utente?->haAccessoSito() ?? false;
        $categoria = (string) $request->input('categoria');

        $dati = $request->validate([
            'nome' => [$utente ? 'nullable' : 'required', 'string', 'max:100'],
            'email' => [$utente ? 'nullable' : 'required', 'string', 'email', 'max:255'],
            'categoria' => ['required', Rule::in(array_keys(Segnalazione::CATEGORIE))],
            'convenzione_id' => ['nullable', 'integer', Rule::exists('convenzioni', 'id')->where('pubblicata', true)],
            'attivita_id' => ['nullable', 'integer', Rule::exists('attivita', 'id')->where('pubblicata', true)],
            'riferimento' => [
                'nullable', 'string', 'max:255',
                Rule::requiredIf(fn () => match ($categoria) {
                    'convenzione' => ! ($conElenco && $request->filled('convenzione_id')),
                    'attivita' => ! $request->filled('attivita_id'),
                    default => true,
                }),
            ],
            'messaggio' => ['required', 'string', 'min:10', 'max:5000'],
            'allegato' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,odt'],
            'privacy' => [$utente ? 'nullable' : 'accepted'],
        ], [
            'riferimento.required' => match ($categoria) {
                'convenzione' => 'Scegli la convenzione dall\'elenco o scrivi di quale azienda o negozio si tratta.',
                'attivita' => 'Scegli l\'attività dall\'elenco o scrivi di quale si tratta.',
                'iniziativa_esterna' => 'Scrivi il nome dell\'iniziativa.',
                default => 'Scrivi in breve l\'oggetto della segnalazione.',
            },
            'messaggio.min' => 'Scrivi qualche parola in più (almeno 10 caratteri).',
            'allegato.mimes' => 'L\'allegato deve essere un PDF, un\'immagine (JPG, PNG, WEBP) o un documento Word/OpenOffice.',
            'allegato.max' => 'L\'allegato può pesare al massimo 5 MB.',
            'privacy.accepted' => 'Per inviare la segnalazione devi accettare l\'informativa sulla privacy.',
        ]);

        $percorso = null;
        $nomeFile = null;

        if ($request->hasFile('allegato')) {
            $file = $request->file('allegato');
            $percorso = $file->store('segnalazioni', 'local');
            $nomeFile = Str::limit(preg_replace('/[^\pL\pN ._()\-]/u', '_', basename($file->getClientOriginalName())) ?: 'allegato', 150, '');
        }

        $segnalazione = Segnalazione::create([
            'user_id' => $utente?->id,
            'nome' => $utente?->name ?? trim($dati['nome']),
            'email' => $utente?->email ?? mb_strtolower(trim($dati['email'])),
            'categoria' => $dati['categoria'],
            'convenzione_id' => $dati['categoria'] === 'convenzione' && $conElenco ? ($dati['convenzione_id'] ?? null) : null,
            'attivita_id' => $dati['categoria'] === 'attivita' ? ($dati['attivita_id'] ?? null) : null,
            'riferimento' => filled($dati['riferimento'] ?? null) ? trim($dati['riferimento']) : null,
            'messaggio' => trim($dati['messaggio']),
            'allegato' => $percorso ?: null,
            'allegato_nome' => $nomeFile,
        ]);

        try {
            Mail::to(config('mail.admin_address'))->send(new NuovaSegnalazione($segnalazione->load(['convenzione', 'attivita'])));
        } catch (\Throwable $e) {
            // La segnalazione è comunque salvata nel pannello.
            Log::warning('Email della nuova segnalazione non inviata: '.$e->getMessage());
        }

        return redirect()->route('segnalazioni.create')->with('ok_segnalazione', true);
    }

    private function compilatoTroppoInFretta(Request $request): bool
    {
        try {
            $inizio = (int) Crypt::decryptString((string) $request->input('inizio'));
        } catch (DecryptException) {
            throw ValidationException::withMessages([
                'messaggio' => 'La pagina è rimasta aperta troppo a lungo o non è valida: ricaricala e riprova.',
            ]);
        }

        return now()->timestamp - $inizio < self::SECONDI_MINIMI;
    }

    private function attivitaInElenco()
    {
        return Attivita::where('pubblicata', true)
            ->orderByDesc('data_ultima')
            ->orderByDesc('data_evento')
            ->orderByDesc('id')
            ->limit(80)
            ->get(['id', 'titolo']);
    }

    private function convenzioniInElenco($utente)
    {
        if (! ($utente?->haAccessoSito() ?? false)) {
            return collect();
        }

        return Convenzione::pubblicate()->orderBy('nome')->get(['id', 'nome']);
    }
}
