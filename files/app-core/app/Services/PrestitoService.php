<?php

namespace App\Services;

use App\Mail\NuovaPrenotazioneLibro;
use App\Mail\SollecitoRestituzione;
use App\Models\Libro;
use App\Models\Prestito;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Prestiti della libreria.
 *
 * Dal sito il socio PRENOTA un libro: la copia resta tenuta per lui per qualche giorno
 * e gli amministratori ricevono un'email. Quando gli consegnano il libro lo segnano
 * «Consegnato» nel pannello e da quel giorno parte il prestito. Le prenotazioni non
 * ritirate in tempo si annullano da sole. Dal pannello si può anche registrare
 * direttamente un prestito consegnato di persona.
 */
class PrestitoService
{
    public function __construct(private RegoleLibreria $regole)
    {
    }

    /**
     * Il socio prenota dal sito: la copia è tenuta per lui fino alla data di ritiro.
     *
     * @throws OperazioneNonConsentita
     */
    public function prenota(User $utente, Libro $libro, ?string $note = null): Prestito
    {
        $prenotazione = $this->registra($utente, $libro, $note, Prestito::PRENOTATO, $this->regole->giorniRitiro());

        try {
            Mail::to(config('mail.admin_address'))->send(new NuovaPrenotazioneLibro($prenotazione));
        } catch (\Throwable $e) {
            Log::warning('Avviso di nuova prenotazione non inviato: '.$e->getMessage());
        }

        return $prenotazione;
    }

    /**
     * Prestito registrato dal CRAL al momento della consegna: parte subito.
     *
     * @throws OperazioneNonConsentita
     */
    public function presta(User $utente, Libro $libro, ?string $note = null, ?int $giorni = null): Prestito
    {
        return $this->registra($utente, $libro, $note, Prestito::IN_CORSO, $giorni ?? $this->regole->giorniPrestito());
    }

    /**
     * Il socio rinuncia alla sua prenotazione (solo finché non ha ritirato il libro).
     *
     * @throws OperazioneNonConsentita
     */
    public function annullaPrenotazione(User $utente, Prestito $prenotazione): void
    {
        if ($prenotazione->user_id !== $utente->id || ! $prenotazione->isPrenotato()) {
            throw new OperazioneNonConsentita('Questa prenotazione non si può più annullare.');
        }

        $prenotazione->update([
            'stato' => Prestito::ANNULLATO,
            'note' => trim(($prenotazione->note ? $prenotazione->note.' · ' : '').'Annullata dal socio il '.now()->format('d/m/Y').'.'),
        ]);
    }

    /**
     * Ricorda al socio di restituire il libro. Restituisce false se l'email non parte
     * (es. socio senza indirizzo o account eliminato).
     */
    public function sollecita(Prestito $prestito): bool
    {
        $email = $prestito->user?->email;

        if (! $prestito->isInCorso() || blank($email)) {
            return false;
        }

        try {
            Mail::to($email)->send(new SollecitoRestituzione($prestito));
        } catch (\Throwable $e) {
            Log::warning('Sollecito di restituzione non inviato: '.$e->getMessage());

            return false;
        }

        $prestito->update(['sollecito_il' => now()]);

        return true;
    }

    /**
     * Le regole sono controllate dentro una transazione con il libro bloccato, così due
     * soci che premono insieme sull'ultima copia non la prendono entrambi.
     *
     * @throws OperazioneNonConsentita
     */
    private function registra(User $utente, Libro $libro, ?string $note, string $stato, int $giorni): Prestito
    {
        if (! $utente->isSocioCral()) {
            throw new OperazioneNonConsentita('Il prestito è riservato ai soci CRAL con tessera.');
        }

        Prestito::annullaPrenotazioniScadute();

        return DB::transaction(function () use ($utente, $libro, $note, $stato, $giorni) {
            $libro = Libro::whereKey($libro->getKey())->lockForUpdate()->firstOrFail();

            $attiviUtente = Prestito::attivi()->where('user_id', $utente->id);

            if ((clone $attiviUtente)->where('libro_id', $libro->id)->exists()) {
                throw new OperazioneNonConsentita($stato === Prestito::PRENOTATO
                    ? 'Hai già prenotato o preso in prestito questo libro.'
                    : 'Questo socio ha già questo libro (in prestito o prenotato).');
            }

            $max = $this->regole->maxLibri();

            if ($max > 0 && (clone $attiviUtente)->count() >= $max) {
                throw new OperazioneNonConsentita("Si possono avere al massimo {$max} libri tra prestiti e prenotazioni: restituiscine uno prima di prenderne un altro.");
            }

            if ($libro->prestiti()->whereIn('stato', Prestito::ATTIVI)->count() >= $libro->copie_totali) {
                throw new OperazioneNonConsentita('Questo libro al momento non è disponibile: tutte le copie sono in prestito o prenotate.');
            }

            return Prestito::create([
                'libro_id' => $libro->id,
                'user_id' => $utente->id,
                'libro_titolo' => $libro->titolo,
                'libro_codice' => $libro->posizione ?: ($libro->codice ?: $libro->isbn),
                'utente_nome' => $utente->name,
                'utente_tessera' => $utente->numero_tessera,
                'stato' => $stato,
                'prenotato_il' => $stato === Prestito::PRENOTATO ? now() : null,
                'data_prestito' => today(),
                // Per una prenotazione è il giorno entro cui ritirare il libro.
                'scadenza' => today()->addDays($giorni),
                'note' => filled($note) ? $note : null,
            ]);
        });
    }
}
