{{--
    Scheda di un'iniziativa in convenzione (PDF): la prima pagina in verticale,
    come un volantino, con titolo e scadenza sotto.
    - offerta: il modello Offerta
    - lazy:    caricamento ritardato dell'immagine
--}}
@props(['offerta', 'lazy' => true])

<a href="{{ route('iniziative.show', $offerta) }}" {{ $attributes->merge(['class' => 'group block']) }}>
    <div class="relative aspect-[3/4] overflow-hidden rounded-[1.25rem] bg-cral-navy-tint shadow-soft ring-1 ring-cral-navy/5 transition duration-500 ease-premium group-hover:-translate-y-1 group-hover:shadow-lift">
        @if($offerta->anteprimaUrl())
            <img src="{{ $offerta->anteprimaUrl() }}" alt="" @if($lazy) loading="lazy" @endif decoding="async"
                class="h-full w-full object-cover object-top transition duration-[900ms] ease-premium group-hover:scale-[1.03]">
        @else
            <div class="navy-bg flex h-full flex-col justify-between p-5 text-white">
                <svg class="h-9 w-9 text-white/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                <p class="font-display text-xl font-bold leading-tight tracking-tight">{{ $offerta->titolo }}</p>
            </div>
        @endif
        @if($offerta->pagine && $offerta->pagine > 1)
            <span class="absolute right-3 top-3 rounded-full bg-cral-navy-deep/80 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur">{{ $offerta->pagine }} pagine</span>
        @endif
    </div>
    <div class="mt-3 px-1">
        @if($offerta->proponente)
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-cral-red">{{ $offerta->proponente }}</p>
        @endif
        <h3 class="mt-1 font-display text-lg font-bold leading-snug tracking-tight transition group-hover:text-cral-red">{{ $offerta->titolo }}</h3>
        @if($offerta->valida_fino)
            <p class="mt-1 text-sm text-cral-navy-soft">Fino al {{ $offerta->valida_fino->translatedFormat('j F Y') }}</p>
        @endif
    </div>
</a>
