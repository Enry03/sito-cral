@php
    $statePath = $getStatePath();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="editorTesto({ state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }} })"
        class="editor-testo"
        id="{{ $getId() }}"
    >
        <div class="editor-testo-barra" role="toolbar" aria-label="Formattazione del testo">
            <div class="editor-testo-gruppo">
                <select class="editor-testo-scelta" title="Stile del paragrafo" aria-label="Stile del paragrafo"
                    x-effect="$el.value = stileAttuale()" x-on:change="stile($event.target.value)">
                    <option value="normale">Testo normale</option>
                    <option value="titolo">Titolo</option>
                    <option value="sottotitolo">Sottotitolo</option>
                </select>
                <select class="editor-testo-scelta" title="Dimensione del testo selezionato" aria-label="Dimensione del testo"
                    x-effect="$el.value = dimensioneAttuale()" x-on:change="dimensione($event.target.value)">
                    <option value="piccolo">Piccolo</option>
                    <option value="normale">Normale</option>
                    <option value="grande">Grande</option>
                    <option value="molto-grande">Molto grande</option>
                </select>
            </div>

            <div class="editor-testo-gruppo">
                <button type="button" class="editor-testo-pulsante" title="Grassetto (Ctrl+B)" aria-label="Grassetto"
                    x-bind:aria-pressed="attivo('bold')" x-on:click="grassetto()"><strong>G</strong></button>
                <button type="button" class="editor-testo-pulsante" title="Corsivo (Ctrl+I)" aria-label="Corsivo"
                    x-bind:aria-pressed="attivo('italic')" x-on:click="corsivo()"><em style="font-family: Georgia, serif">C</em></button>
                <button type="button" class="editor-testo-pulsante" title="Sottolineato (Ctrl+U)" aria-label="Sottolineato"
                    x-bind:aria-pressed="attivo('underline')" x-on:click="sottolineato()"><span style="text-decoration: underline">S</span></button>
                <button type="button" class="editor-testo-pulsante" title="Barrato" aria-label="Barrato"
                    x-bind:aria-pressed="attivo('strike')" x-on:click="barrato()"><span style="text-decoration: line-through">ab</span></button>
            </div>

            <div class="editor-testo-gruppo">
                <button type="button" class="editor-testo-pulsante" title="Elenco puntato" aria-label="Elenco puntato"
                    x-bind:aria-pressed="attivo('bulletList')" x-on:click="elencoPuntato()">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><circle cx="3.5" cy="5" r="1.5"/><circle cx="3.5" cy="10" r="1.5"/><circle cx="3.5" cy="15" r="1.5"/><rect x="7" y="4.2" width="11" height="1.6" rx=".8"/><rect x="7" y="9.2" width="11" height="1.6" rx=".8"/><rect x="7" y="14.2" width="11" height="1.6" rx=".8"/></svg>
                </button>
                <button type="button" class="editor-testo-pulsante" title="Elenco numerato" aria-label="Elenco numerato"
                    x-bind:aria-pressed="attivo('orderedList')" x-on:click="elencoNumerato()">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><text x="1" y="7" font-size="6" font-weight="700">1</text><text x="1" y="12.3" font-size="6" font-weight="700">2</text><text x="1" y="17.6" font-size="6" font-weight="700">3</text><rect x="7" y="4.2" width="11" height="1.6" rx=".8"/><rect x="7" y="9.2" width="11" height="1.6" rx=".8"/><rect x="7" y="14.2" width="11" height="1.6" rx=".8"/></svg>
                </button>
                <button type="button" class="editor-testo-pulsante" title="Citazione / riquadro in evidenza" aria-label="Citazione"
                    x-bind:aria-pressed="attivo('blockquote')" x-on:click="citazione()">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M4 5h4v4H6c0 1.7.6 2.6 2 3l-.6 1.6C5 12.9 4 11.2 4 8.5V5zm8 0h4v4h-2c0 1.7.6 2.6 2 3l-.6 1.6C13 12.9 12 11.2 12 8.5V5z"/></svg>
                </button>
                <button type="button" class="editor-testo-pulsante" title="Collegamento a un sito, a una email o a un telefono" aria-label="Collegamento"
                    x-bind:aria-pressed="attivo('link')" x-on:click="link()">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M8.5 11.5a3.5 3.5 0 005 0l2.5-2.5a3.5 3.5 0 00-5-5l-1 1"/><path d="M11.5 8.5a3.5 3.5 0 00-5 0L4 11a3.5 3.5 0 005 5l1-1"/></svg>
                </button>
                <button type="button" class="editor-testo-pulsante" title="Linea di separazione" aria-label="Linea di separazione" x-on:click="lineaSeparatrice()">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><rect x="2" y="9.2" width="16" height="1.6" rx=".8"/></svg>
                </button>
            </div>

            <div class="editor-testo-gruppo editor-testo-griglia-contenitore" x-on:click.outside="griglia = false" x-on:keydown.escape="griglia = false">
                <button type="button" class="editor-testo-pulsante" title="Inserisci una tabella" aria-label="Inserisci una tabella"
                    x-bind:aria-pressed="griglia" x-bind:aria-expanded="griglia" x-on:click="apriGriglia()">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="1.5"/><path d="M2.5 8h15M2.5 12.3h15M7.5 3.5v13M12.5 3.5v13"/></svg>
                </button>

                {{-- Scelta della grandezza: si passa sopra la griglia (come in Word) o si scrivono i numeri --}}
                <div class="editor-testo-griglia" x-show="griglia" x-cloak x-transition.opacity.duration.100ms>
                    <p class="editor-testo-griglia-titolo">Tabella <strong x-text="righeScelte + ' × ' + colonneScelte"></strong> <span>(righe × colonne)</span></p>
                    <div class="editor-testo-griglia-celle" role="grid" aria-label="Scegli righe e colonne">
                        <template x-for="r in 8" :key="'r' + r">
                            <div class="editor-testo-griglia-riga">
                                <template x-for="c in 8" :key="'c' + r + '-' + c">
                                    <button type="button" tabindex="-1"
                                        x-bind:class="{ 'scelta': r <= righeScelte && c <= colonneScelte }"
                                        x-bind:aria-label="r + ' righe per ' + c + ' colonne'"
                                        x-on:mouseenter="sopraCella(r, c)" x-on:focus="sopraCella(r, c)"
                                        x-on:click="inserisciTabella(r, c)"></button>
                                </template>
                            </div>
                        </template>
                    </div>
                    <div class="editor-testo-griglia-numeri">
                        <label>Righe <input type="number" min="1" max="50" x-model.number="righeScelte" x-on:keydown.enter.prevent="inserisciTabella()"></label>
                        <label>Colonne <input type="number" min="1" max="12" x-model.number="colonneScelte" x-on:keydown.enter.prevent="inserisciTabella()"></label>
                        <button type="button" x-on:click="inserisciTabella()">Inserisci</button>
                    </div>
                </div>
            </div>

            <div class="editor-testo-gruppo">
                <button type="button" class="editor-testo-pulsante" title="Annulla (Ctrl+Z)" aria-label="Annulla"
                    x-bind:disabled="! puo('undo')" x-on:click="annulla()">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 5L3 9l4 4"/><path d="M3 9h9a5 5 0 010 10h-2"/></svg>
                </button>
                <button type="button" class="editor-testo-pulsante" title="Ripeti (Ctrl+Y)" aria-label="Ripeti"
                    x-bind:disabled="! puo('redo')" x-on:click="ripeti()">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5l4 4-4 4"/><path d="M17 9H8a5 5 0 000 10h2"/></svg>
                </button>
            </div>
        </div>

        {{-- Comandi della tabella: compaiono quando il cursore è dentro una tabella --}}
        <div class="editor-testo-tabella" x-show="attivo('table')" x-cloak>
            <button type="button" x-on:click="rigaSopra()">+ Riga sopra</button>
            <button type="button" x-on:click="rigaSotto()">+ Riga sotto</button>
            <button type="button" x-on:click="colonnaSinistra()">+ Colonna a sinistra</button>
            <button type="button" x-on:click="colonnaDestra()">+ Colonna a destra</button>
            <button type="button" x-on:click="eliminaRiga()">− Riga</button>
            <button type="button" x-on:click="eliminaColonna()">− Colonna</button>
            <button type="button" x-on:click="uniscioDividi()" title="Seleziona più celle trascinando il mouse, poi premi qui per unirle (o per dividere una cella unita)">Unisci / dividi celle</button>
            <button type="button" x-on:click="intestazione()">Riga di intestazione sì/no</button>
            <button type="button" x-on:click="larghezzeUguali()">Colonne uguali</button>
            <button type="button" class="pericolo" x-on:click="eliminaTabella()">Elimina tabella</button>
            <p class="editor-testo-suggerimento">Per allargare o stringere una colonna trascina il suo bordo destro.</p>
        </div>

        <div x-ref="area"></div>
    </div>
</x-dynamic-component>
