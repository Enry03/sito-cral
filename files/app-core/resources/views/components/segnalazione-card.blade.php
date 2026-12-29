{{--
    Una segnalazione pubblicata dagli amministratori. Mostra solo il testo scritto
    per il sito (mai chi l'ha mandata).
    - segnalazione: il modello Segnalazione
    - breve:        testo accorciato (in home)
--}}
@props(['segnalazione', 'breve' => false])

<article {{ $attributes->merge(['class' => 'surface flex h-full flex-col p-6 sm:p-7']) }}>
    <div class="flex flex-wrap items-center gap-2 text-sm text-cral-navy-soft">
        <span class="chip chip-soft">{{ $segnalazione->categoriaLabel() }}</span>
        <time datetime="{{ ($segnalazione->pubblicata_il ?? $segnalazione->created_at)->toDateString() }}">{{ ($segnalazione->pubblicata_il ?? $segnalazione->created_at)->translatedFormat('j F Y') }}</time>
    </div>
    <h3 class="mt-4 font-display text-xl font-bold leading-snug tracking-tight">{{ $segnalazione->titolo_pubblico }}</h3>
    @if($segnalazione->testo_pubblico)
        <p class="mt-3 whitespace-pre-line leading-relaxed text-cral-navy-soft">{{ $breve ? \Illuminate\Support\Str::limit($segnalazione->testo_pubblico, 220) : $segnalazione->testo_pubblico }}</p>
    @endif
    @if($segnalazione->link_pubblico || $segnalazione->haAllegatoPubblico())
        <div class="mt-auto flex flex-wrap gap-x-5 gap-y-2 pt-5 text-sm font-semibold">
            @if($segnalazione->link_pubblico)
                <a href="{{ $segnalazione->link_pubblico }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-1.5 text-cral-red underline underline-offset-4 transition hover:text-cral-red-dark">
                    Per saperne di più
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 001.06 0l7.22-7.22v5.69a.75.75 0 001.5 0v-7.5a.75.75 0 00-.75-.75h-7.5a.75.75 0 000 1.5h5.69l-7.22 7.22a.75.75 0 000 1.06z" clip-rule="evenodd"/></svg>
                </a>
            @endif
            @if($segnalazione->haAllegatoPubblico())
                <a href="{{ route('segnalazioni.allegato', $segnalazione) }}" class="inline-flex items-center gap-1.5 text-cral-red underline underline-offset-4 transition hover:text-cral-red-dark">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15.62 4.38a2.5 2.5 0 00-3.54 0l-6.5 6.5a1.5 1.5 0 102.12 2.12l5.5-5.5a.75.75 0 111.06 1.06l-5.5 5.5a3 3 0 11-4.24-4.24l6.5-6.5a4 4 0 115.66 5.66l-6.5 6.5a.75.75 0 01-1.06-1.06l6.5-6.5a2.5 2.5 0 000-3.54z" clip-rule="evenodd"/></svg>
                    Allegato
                </a>
            @endif
        </div>
    @endif
</article>
