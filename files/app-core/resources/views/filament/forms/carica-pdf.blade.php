@php
    $statePath = $getStatePath();
    $stato = $getState();
    $iniziale = filled($stato['pdf'] ?? null) && is_string($stato['pdf']) ? [
        'nome' => $stato['nome'] ?: 'PDF caricato',
        'dettagli' => collect([
            ($stato['pagine'] ?? null) ? $stato['pagine'].' '.($stato['pagine'] == 1 ? 'pagina' : 'pagine') : null,
            ($stato['byte'] ?? null) ? ($stato['byte'] >= 1048576 ? number_format($stato['byte'] / 1048576, 1, ',', '.').' MB' : max(1, round($stato['byte'] / 1024)).' KB') : null,
        ])->filter()->implode(' · '),
        'anteprima' => ($stato['anteprima'] ?? null) ? asset('uploads/'.$stato['anteprima']) : null,
    ] : null;
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div wire:ignore x-data="caricaPdf({ statePath: @js($statePath), maxMb: {{ \App\Filament\Forms\Components\CaricaPdf::MAX_MB }}, iniziale: @js($iniziale) })" class="carica-video" id="{{ $getId() }}">
        <label class="carica-video-zona" x-show="fase === 'vuoto' || fase === 'errore'">
            <input type="file" accept="application/pdf,.pdf" x-on:change="scegli($event)">
            <span><strong>Scegli il PDF</strong> (volantino, programma del viaggio...)</span>
            <span>Al massimo {{ \App\Filament\Forms\Components\CaricaPdf::MAX_MB }} MB. La prima pagina diventa l'immagine della scheda in home.</span>
        </label>

        <div x-show="fase === 'lettura' || fase === 'invio'" x-cloak>
            <p class="carica-video-stato" x-text="fase === 'lettura' ? 'Leggo il PDF…' : `Invio al sito: ${avanzamento}%`"></p>
            <div class="carica-video-barra"><span :style="`width: ${fase === 'lettura' ? 5 : avanzamento}%`"></span></div>
        </div>

        <p class="carica-video-avviso" x-show="avviso" x-text="avviso" x-cloak></p>

        <div class="carica-video-pronto" x-show="fase === 'pronto'" x-cloak>
            <template x-if="anteprima"><img :src="anteprima" alt="" style="aspect-ratio: 3 / 4; width: 4.5rem; object-position: top"></template>
            <div>
                <p><strong x-text="nome"></strong></p>
                <p x-text="dettagli"></p>
                <label style="cursor:pointer;font-weight:600;text-decoration:underline">
                    Sostituisci il PDF
                    <input type="file" accept="application/pdf,.pdf" x-on:change="scegli($event)" style="position:absolute;width:1px;height:1px;opacity:0">
                </label>
            </div>
        </div>

        <div class="carica-video-errore" x-show="fase === 'errore'" x-cloak><p x-text="messaggio"></p></div>
    </div>
</x-dynamic-component>
