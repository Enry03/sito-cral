<x-public-layout title="Segnalazioni — CRAL">
    <x-page-hero kicker="Dai soci e dai partner" title="Segnalazioni"
        subtitle="Proposte, iniziative e avvisi che il CRAL ha scelto di condividere con chi è iscritto.">
        <a href="{{ route('segnalazioni.create') }}" class="btn btn-ghost-light btn-sm">Fai una segnalazione</a>
    </x-page-hero>

    <section class="container-x pb-24 sm:pb-32">
        @if($segnalazioni->isEmpty())
            <div class="rounded-[1.75rem] bg-cral-navy-tint px-6 py-16 text-center sm:py-20" data-reveal>
                <p class="font-display text-2xl font-bold tracking-tight">Nessuna segnalazione pubblicata</p>
                <p class="mt-2 text-cral-navy-soft">Hai una proposta o un'iniziativa da far conoscere? <a href="{{ route('segnalazioni.create') }}" class="font-semibold text-cral-red underline underline-offset-4">Segnalala al CRAL</a>.</p>
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3" data-stagger="0.06">
                @foreach($segnalazioni as $segnalazione)
                    <x-segnalazione-card :segnalazione="$segnalazione" data-reveal />
                @endforeach
            </div>

            <div class="mt-12">{{ $segnalazioni->links() }}</div>
        @endif
    </section>
</x-public-layout>
