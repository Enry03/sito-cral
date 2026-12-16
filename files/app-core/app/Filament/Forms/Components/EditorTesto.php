<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * Editor di testo del pannello: grassetto, corsivo, sottolineato, dimensione del
 * testo, titoli, elenchi puntati e numerati, link e tabelle. Salva HTML; sul sito il
 * testo passa sempre da App\Support\HtmlSicuro prima di essere mostrato.
 *
 * Il codice dell'editor è in resources/js/editor-testo.js (caricato solo nel pannello).
 */
class EditorTesto extends Field
{
    protected string $view = 'filament.forms.editor-testo';

    protected function setUp(): void
    {
        parent::setUp();

        // Un editor svuotato lascia "<p></p>": lo salviamo come vuoto.
        $this->dehydrateStateUsing(static fn ($state): ?string => self::vuoto($state) ? null : $state);

        // Il campo del database contiene al massimo 65.535 byte.
        $this->rule('max:60000');

        // "Obbligatorio" vuol dire che c'è del testo, non solo un paragrafo vuoto.
        $this->rule(static fn (EditorTesto $component) => function (string $attribute, $value, \Closure $fail) use ($component) {
            if ($component->isRequired() && self::vuoto($value)) {
                $fail('Scrivi il testo.');
            }
        });
    }

    public static function vuoto(mixed $state): bool
    {
        if (! is_string($state)) {
            return true;
        }

        $testo = trim(html_entity_decode(strip_tags($state), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}");

        return $testo === '' && ! str_contains($state, '<table') && ! str_contains($state, '<hr') && ! str_contains($state, '<img');
    }
}
