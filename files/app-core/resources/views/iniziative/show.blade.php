<x-public-layout :title="$offerta->titolo.' — CRAL'">
    <x-page-hero tone="navy" :kicker="$offerta->proponente" :title="$offerta->titolo"
        :subtitle="$offerta->descrizione" :back="route('iniziative.index')" backLabel="Tutte le iniziative">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('iniziative.pdf', ['offerta' => $offerta, 'scarica' => 1]) }}" class="btn btn-white btn-sm">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 00-1.5 0v8.614L6.295 8.235a.75.75 0 10-1.09 1.03l4.25 4.5a.75.75 0 001.09 0l4.25-4.5a.75.75 0 00-1.09-1.03l-2.955 3.129V2.75z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                Scarica il PDF{{ $offerta->pesoLeggibile() ? ' ('.$offerta->pesoLeggibile().')' : '' }}
            </a>
            @if($offerta->valida_fino)
                <span class="chip chip-glass">Fino al {{ $offerta->valida_fino->translatedFormat('j F Y') }}</span>
            @endif
            @unless($offerta->isVisibile())
                <span class="chip chip-red">Non visibile ai soci (anteprima per amministratori)</span>
            @endunless
        </div>
    </x-page-hero>

    <section class="container-x pb-24 sm:pb-32">
        {{-- Le pagine del PDF, una sotto l'altra: si disegnano mentre ci si arriva scorrendo. --}}
        <div class="mx-auto max-w-3xl" data-visore-pdf data-url="{{ route('iniziative.pdf', $offerta) }}" data-pagine="{{ $offerta->pagine }}"
            data-anteprima="{{ $offerta->anteprimaUrl() }}">
            <div data-pagine-pdf class="grid gap-5 sm:gap-8">
                @if($offerta->anteprimaUrl())
                    <img src="{{ $offerta->anteprimaUrl() }}" alt="Prima pagina di «{{ $offerta->titolo }}»" class="w-full rounded-xl bg-white shadow-soft ring-1 ring-cral-navy/10">
                @endif
            </div>
            <p data-stato-pdf class="mt-6 text-center text-sm text-cral-navy-soft" role="status">Carico il documento…</p>
            <noscript>
                <p class="mt-6 text-center">Per sfogliarlo qui serve JavaScript: puoi <a class="font-semibold text-cral-red underline" href="{{ route('iniziative.pdf', $offerta) }}">aprire il PDF</a>.</p>
            </noscript>
        </div>

        @if($altre->isNotEmpty())
            <div class="mt-24 sm:mt-32">
                <h2 class="text-3xl font-bold tracking-[-0.03em]" data-reveal>Altre iniziative</h2>
                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-6" data-stagger="0.06">
                    @foreach($altre as $altra)
                        <x-iniziativa-card :offerta="$altra" data-reveal />
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    @vite('resources/js/visore-pdf.js')
</x-public-layout>
