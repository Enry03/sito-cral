<x-public-layout title="Iniziative in convenzione — CRAL">
    <x-page-hero kicker="Per i soci e gli iscritti" title="Iniziative in convenzione"
        subtitle="Viaggi, gite e offerte che le agenzie e i partner propongono al CRAL. Apri una scheda per sfogliare il programma completo." />

    <section class="container-x pb-24 sm:pb-32">
        @if($offerte->isEmpty())
            <div class="rounded-[1.75rem] bg-cral-navy-tint px-6 py-16 text-center sm:py-20" data-reveal>
                <p class="font-display text-2xl font-bold tracking-tight">Nessuna iniziativa in questo momento</p>
                <p class="mt-2 text-cral-navy-soft">Quando arrivano nuove proposte le trovi qui e in home.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4" data-stagger="0.06">
                @foreach($offerte as $offerta)
                    <x-iniziativa-card :offerta="$offerta" :lazy="$loop->index > 3" data-reveal />
                @endforeach
            </div>
        @endif
    </section>
</x-public-layout>
