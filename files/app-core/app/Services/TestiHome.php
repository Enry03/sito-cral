<?php

namespace App\Services;

use App\Models\Impostazione;

/**
 * Testi della home page che l'amministratore può cambiare dal pannello ("Testi della
 * home"). Ogni testo ha un valore originale: se nel pannello il campo resta vuoto (o
 * uguale all'originale) si usa quello. I testi sono semplici, senza HTML: sul sito
 * vengono sempre mostrati come testo.
 *
 * Sono salvati nella tabella "impostazioni" con il prefisso "home.".
 */
class TestiHome
{
    public const PREFISSO = 'home.';

    /**
     * sezione => [chiave => [etichetta, testo originale, tipo (riga|paragrafo|elenco), lunghezza massima]]
     */
    public const CAMPI = [
        'Parte alta (apertura)' => [
            'hero_frase' => ['Frase sopra il titolo', 'Chi dice che dopo il lavoro devi per forza tornare a casa?', 'riga', 120],
            'hero_titolo_1' => ['Titolo — prima riga', 'Attività, eventi', 'riga', 40],
            'hero_titolo_2' => ['Titolo — seconda riga', 'e vantaggi per', 'riga', 40],
            'hero_titolo_3' => ['Titolo — terza riga (più chiara)', 'tutti i colleghi', 'riga', 40],
            'hero_testo' => ['Testo sotto il titolo', 'Scopri le iniziative del CRAL, iscriviti per vedere le foto delle nostre attività e diventa socio per ricevere la tua tessera associativa e usare le convenzioni.', 'paragrafo', 400],
            'hero_pulsante_1' => ['Pulsante principale (porta all\'iscrizione)', 'Iscriviti al CRAL', 'riga', 40],
            'hero_pulsante_2' => ['Secondo pulsante (porta alle attività)', 'Scopri le attività', 'riga', 40],
            'prossime_titolo' => ['Titolo del riquadro con le prossime attività', 'Prossime attività', 'riga', 60],
        ],
        'La tessera CRAL' => [
            'tessera_etichetta' => ['Etichetta sopra il titolo', 'La tessera CRAL', 'riga', 60],
            'tessera_titolo' => ['Titolo', 'Diventare socio è semplice', 'riga', 80],
            'tessera_testo' => ['Testo', 'Ti iscrivi dal sito, scegli come pagare la quota e un amministratore approva la richiesta. La tessera la trovi nella tua area, intestata a te.', 'paragrafo', 400],
            'passo1_titolo' => ['Passo 1 — titolo', 'Iscriviti dal sito', 'riga', 60],
            'passo1_testo' => ['Passo 1 — testo', 'Compili il modulo e scegli se diventare socio CRAL o iscriverti solo al sito.', 'paragrafo', 250],
            'passo2_titolo' => ['Passo 2 — titolo', 'Scegli come pagare la quota', 'riga', 60],
            'passo2_testo' => ['Passo 2 — testo', 'In contanti in azienda, con bonifico oppure con PayPal.', 'paragrafo', 250],
            'passo3_titolo' => ['Passo 3 — titolo', 'Trovi la tessera nel tuo account', 'riga', 60],
            'passo3_testo' => ['Passo 3 — testo', 'Quando un amministratore ha verificato il pagamento e approvato la richiesta, la tua tessera con nome e numero compare nella pagina «Il mio account» e ti arriva anche via email.', 'paragrafo', 300],
            'iscritto_titolo' => ['Riquadro "iscritto al sito" — titolo', 'Iscritto al sito', 'riga', 60],
            'iscritto_vantaggi' => ['Riquadro "iscritto al sito" — vantaggi (uno per riga)', "Vedi foto e album degli eventi\nConsulti il catalogo della libreria\nPuoi chiedere la tessera quando vuoi", 'elenco', 500],
            'socio_titolo' => ['Riquadro "socio" — titolo', 'Socio CRAL con tessera', 'riga', 60],
            'socio_vantaggi' => ['Riquadro "socio" — vantaggi (uno per riga)', "Convenzioni con aziende e negozi\nIscrizione alle attività e agli eventi\nPrestito dei libri e documenti dell'associazione", 'elenco', 500],
            'tessera_pulsante_1' => ['Pulsante principale (porta all\'iscrizione)', 'Richiedi la tua tessera', 'riga', 40],
            'tessera_pulsante_2' => ['Secondo pulsante (porta all\'accesso)', 'Ho già un account', 'riga', 40],
        ],
        'Le attività' => [
            'attivita_etichetta' => ['Etichetta sopra il titolo', 'Le nostre attività', 'riga', 60],
            'attivita_titolo' => ['Titolo', 'Un assaggio di cosa facciamo insieme', 'riga', 80],
            'attivita_pulsante' => ['Pulsante', 'Vedi tutte', 'riga', 40],
        ],
        'Iniziative in convenzione (solo con account)' => [
            'iniziative_etichetta' => ['Etichetta sopra il titolo', 'Iniziative in convenzione', 'riga', 60],
            'iniziative_titolo' => ['Titolo', 'Viaggi e offerte riservati a voi', 'riga', 80],
            'iniziative_pulsante' => ['Pulsante', 'Vedi tutte', 'riga', 40],
        ],
        'Segnalazioni (solo con account)' => [
            'segnalazioni_etichetta' => ['Etichetta sopra il titolo', 'Segnalazioni', 'riga', 60],
            'segnalazioni_titolo' => ['Titolo', 'Dai soci, per i soci', 'riga', 80],
            'segnalazioni_pulsante' => ['Pulsante', 'Tutte le segnalazioni', 'riga', 40],
        ],
        'Invito in fondo alla pagina' => [
            'invito_titolo' => ['Titolo', 'Diventa socio del CRAL', 'riga', 80],
            'invito_testo' => ['Testo', 'Iscriviti in pochi minuti: dopo l\'approvazione trovi la tessera nel tuo account, con documenti, libreria e iscrizioni alle attività.', 'paragrafo', 400],
            'invito_pulsante' => ['Pulsante', 'Iscriviti ora', 'riga', 40],
        ],
        'Motori di ricerca e anteprime (Google, WhatsApp...)' => [
            'pagina_titolo' => ['Titolo della pagina', 'CRAL Chieti — attività, eventi e vantaggi per i colleghi', 'riga', 70],
            'pagina_descrizione' => ['Descrizione', 'Scopri le iniziative del CRAL, iscriviti per vedere le foto delle attività e diventa socio per usare le convenzioni.', 'paragrafo', 160],
        ],
    ];

    /** @var array<string, string>|null */
    private ?array $salvati = null;

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: int}>
     */
    public static function campi(): array
    {
        return array_merge(...array_values(self::CAMPI));
    }

    public static function originale(string $chiave): string
    {
        return self::campi()[$chiave][1] ?? '';
    }

    /**
     * @return array<string, string>
     */
    public function salvati(): array
    {
        return $this->salvati ??= rescue(
            fn () => Impostazione::query()
                ->where('chiave', 'like', self::PREFISSO.'%')
                ->pluck('valore', 'chiave')
                ->mapWithKeys(fn ($valore, $chiave) => [substr($chiave, strlen(self::PREFISSO)) => (string) $valore])
                ->all(),
            [],
            false,
        );
    }

    /** Il testo da mostrare: quello scritto nel pannello, o l'originale. */
    public function get(string $chiave): string
    {
        $valore = trim($this->salvati()[$chiave] ?? '');

        return $valore !== '' ? $valore : self::originale($chiave);
    }

    /**
     * Per i campi "uno per riga": l'elenco delle righe non vuote.
     *
     * @return array<int, string>
     */
    public function righe(string $chiave): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $this->get($chiave)) ?: [])));
    }

    /**
     * Salva i testi: un campo vuoto o uguale all'originale viene tolto (torna l'originale).
     *
     * @param  array<string, mixed>  $dati
     */
    public function salva(array $dati): void
    {
        foreach (self::campi() as $chiave => [, $originale]) {
            $valore = is_string($dati[$chiave] ?? null) ? trim(str_replace("\r\n", "\n", $dati[$chiave])) : '';

            if ($valore === '' || $valore === $originale) {
                Impostazione::where('chiave', self::PREFISSO.$chiave)->delete();
            } else {
                Impostazione::updateOrCreate(['chiave' => self::PREFISSO.$chiave], ['valore' => $valore]);
            }
        }

        $this->salvati = null;
    }

    /** Torna a tutti i testi originali. */
    public function ripristina(): void
    {
        Impostazione::where('chiave', 'like', self::PREFISSO.'%')->delete();
        $this->salvati = null;
    }
}
