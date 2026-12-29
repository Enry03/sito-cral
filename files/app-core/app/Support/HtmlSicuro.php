<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Ripulisce l'HTML scritto con l'editor del pannello (descrizioni di attività e
 * convenzioni) prima di mostrarlo ai visitatori: restano titoli, paragrafi, elenchi,
 * grassetto, corsivo, dimensioni del testo, tabelle, link e immagini; script, moduli,
 * iframe, stili liberi, gestori di eventi (onclick...) e indirizzi "javascript:"
 * vengono tolti. Così anche un account amministratore compromesso, o un testo copiato
 * da un sito ostile, non può eseguire codice nel browser dei soci.
 */
class HtmlSicuro
{
    /** Le uniche classi ammesse: le dimensioni del testo scelte nell'editor. */
    public const CLASSI_AMMESSE = ['t-piccolo', 't-grande', 't-molto-grande'];

    public static function pulisci(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Testo semplice (scritto prima dell'editor): diventa paragrafi, a capo compresi.
        if (! self::sembraHtml($html)) {
            return self::daTestoSemplice($html);
        }

        static $sanitizzatore = null;

        $sanitizzatore ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowElement('span', ['class'])
                // colwidth: larghezza delle colonne scelta trascinandone il bordo nell'editor.
                ->allowElement('td', ['colspan', 'rowspan', 'colwidth'])
                ->allowElement('th', ['colspan', 'rowspan', 'colwidth'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowMediaSchemes(['https', 'http'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->dropAttribute('style', '*')
                ->withMaxInputLength(200000)
        );

        $pulito = $sanitizzatore->sanitize($html);

        // Di ogni attributo class restano solo le dimensioni del testo.
        $pulito = preg_replace_callback('/\sclass="([^"]*)"/', function (array $m): string {
            $classi = array_values(array_intersect(preg_split('/\s+/', trim($m[1])) ?: [], self::CLASSI_AMMESSE));

            return $classi ? ' class="'.implode(' ', $classi).'"' : '';
        }, $pulito) ?? '';

        $pulito = preg_replace_callback('/<table\b[^>]*>.*?<\/table>/s', fn (array $m): string => self::larghezzeTabella($m[0]), $pulito) ?? '';

        // Le tabelle larghe scorrono di lato sul telefono invece di uscire dalla pagina.
        return preg_replace(['/<table(\s|>)/', '/<\/table>/'], ['<div class="tabella-scorrevole"><table$1', '</table></div>'], $pulito) ?? '';
    }

    /**
     * Le larghezze delle colonne scelte nell'editor (attributo colwidth delle celle, solo
     * numeri) diventano un <colgroup> con larghezze in pixel. Se tutte le colonne hanno una
     * larghezza, la tabella prende la somma (più stretta o più larga della pagina);
     * altrimenti occupa tutta la riga e solo le colonne ridimensionate hanno la loro.
     * Gli stili li scriviamo noi da numeri controllati: quelli dell'utente sono già stati tolti.
     */
    private static function larghezzeTabella(string $tabella): string
    {
        $tabella = preg_replace('/<colgroup\b.*?<\/colgroup>|<col\b[^>]*>/s', '', $tabella) ?? $tabella;

        $larghezze = [];

        if (preg_match('/<tr\b[^>]*>(.*?)<\/tr>/s', $tabella, $riga)) {
            preg_match_all('/<t[hd]\b([^>]*)>/', $riga[1], $celle);

            foreach ($celle[1] as $attributi) {
                $span = preg_match('/\scolspan="(\d+)"/', $attributi, $s) ? max(1, min(50, (int) $s[1])) : 1;
                $valori = preg_match('/\scolwidth="([\d,]*)"/', $attributi, $w) ? explode(',', $w[1]) : [];

                for ($i = 0; $i < $span; $i++) {
                    $px = isset($valori[$i]) ? (int) $valori[$i] : 0;
                    $larghezze[] = $px >= 20 && $px <= 2000 ? $px : null;
                }
            }
        }

        $tabella = preg_replace('/\scolwidth="[^"]*"/', '', $tabella) ?? $tabella;

        if (array_filter($larghezze) === []) {
            return $tabella;
        }

        $colonne = implode('', array_map(fn (?int $px): string => $px ? '<col style="width:'.$px.'px">' : '<col>', $larghezze));
        $tutte = ! in_array(null, $larghezze, true);
        $apertura = $tutte
            ? '<table class="larghezze-fisse" style="width:'.array_sum($larghezze).'px">'
            : '<table class="larghezze-fisse">';

        return preg_replace('/^<table\b[^>]*>/', $apertura.'<colgroup>'.$colonne.'</colgroup>', $tabella, 1) ?? $tabella;
    }

    /**
     * Testo senza formattazione, per anteprime e descrizioni brevi.
     */
    public static function testo(?string $html, int $limite = 0): string
    {
        $pulito = self::pulisci($html);
        // Uno spazio tra un blocco e l'altro, così le parole non si attaccano.
        $pulito = preg_replace('/<\/(p|h[1-6]|li|td|th|tr|div|blockquote)>|<br\s*\/?>/i', ' ', $pulito) ?? '';
        $testo = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($pulito), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return $limite > 0 ? \Illuminate\Support\Str::limit($testo, $limite) : $testo;
    }

    public static function sembraHtml(string $testo): bool
    {
        return (bool) preg_match('/<\/?(p|br|div|h[1-6]|ul|ol|li|strong|b|em|i|u|s|a|span|table|blockquote|hr)[\s>\/]/i', $testo);
    }

    /**
     * Converte un testo semplice in paragrafi HTML (riga vuota = nuovo paragrafo).
     */
    public static function daTestoSemplice(string $testo): string
    {
        $testo = str_replace(["\r\n", "\r"], "\n", trim($testo));

        if ($testo === '') {
            return '';
        }

        $paragrafi = preg_split('/\n{2,}/', $testo) ?: [];

        return implode('', array_map(
            fn (string $p): string => '<p>'.nl2br(e(trim($p)), false).'</p>',
            $paragrafi,
        ));
    }
}
