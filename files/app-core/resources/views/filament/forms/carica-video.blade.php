@php
    $statePath = $getStatePath();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div wire:ignore x-data="caricaVideo({ statePath: @js($statePath), maxMb: {{ \App\Filament\Forms\Components\CaricaVideo::MAX_MB }} })" class="carica-video" id="{{ $getId() }}">
        <label class="carica-video-zona" x-show="fase === 'vuoto' || fase === 'errore'">
            <input type="file" accept="video/mp4,video/quicktime,video/webm,video/x-m4v,.mp4,.mov,.m4v,.webm" x-on:change="scegli($event)">
            <span><strong>Scegli il video</strong> dal computer o dal telefono</span>
            <span>MP4, MOV o WebM. Viene alleggerito qui prima dell'invio.</span>
        </label>

        <div x-show="occupato" x-cloak>
            <p class="carica-video-stato" x-text="etichetta"></p>
            <div class="carica-video-barra" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="avanzamento">
                <span :style="`width: ${fase === 'analisi' ? 5 : avanzamento}%`"></span>
            </div>
            <p class="carica-video-stato" style="margin-top:.5rem;opacity:.75">Tieni aperta questa finestra finché non compare «Pronto».</p>
        </div>

        <p class="carica-video-avviso" x-show="avviso" x-text="avviso" x-cloak></p>

        <div class="carica-video-pronto" x-show="fase === 'pronto'" x-cloak>
            <template x-if="anteprima"><img :src="anteprima" alt=""></template>
            <div>
                <p><strong>Pronto.</strong> <span x-text="riepilogo"></span></p>
                <button type="button" x-on:click="cambia()">Scegli un altro video</button>
            </div>
        </div>

        <div class="carica-video-errore" x-show="fase === 'errore'" x-cloak>
            <p x-text="messaggio"></p>
        </div>
    </div>
</x-dynamic-component>
