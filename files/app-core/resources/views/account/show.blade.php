@php
    $socio = $user->isSocioCral();
    $nome = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;

    $voci = [
        ['href' => route('attivita.index'), 'titolo' => 'Attività', 'testo' => 'Scopri cosa organizza il CRAL e iscriviti.', 'icona' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['href' => route('foto.index'), 'titolo' => 'Foto', 'testo' => 'Rivivi i momenti più belli delle attività del CRAL.', 'icona' => 'M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z M15 13a3 3 0 11-6 0 3 3 0 016 0z'],
        ['href' => route('convenzioni.index'), 'titolo' => 'Convenzioni', 'testo' => 'Sconti e vantaggi presso aziende e negozi convenzionati.', 'icona' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
        ['href' => route('libreria.index'), 'titolo' => 'Libreria', 'testo' => $socio ? 'Sfoglia il catalogo e prendi in prestito i libri.' : 'Sfoglia il catalogo dei libri del CRAL.', 'icona' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
    ];

    if ($socio) {
        $voci[] = ['href' => route('libreria.prestiti'), 'titolo' => 'I miei prestiti', 'testo' => 'Controlla i libri che hai in prestito e le scadenze.', 'icona' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'];
        $voci[] = ['href' => route('documenti.index'), 'titolo' => 'Documenti', 'testo' => 'Consulta i documenti caricati dall\'associazione.', 'icona' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'];
    }

    $voci[] = ['href' => route('segnalazioni.create'), 'titolo' => 'Fai una segnalazione', 'testo' => 'Proponi una convenzione, un\'attività o un\'iniziativa al CRAL.', 'icona' => 'M7 8h10M7 12h6m-9 8l3.6-2.7A2 2 0 018.8 17H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v14z'];
@endphp

<x-public-layout title="Il mio account — CRAL">
    <x-page-hero kicker="Il mio account" :title="'Ciao, '.$nome"
        :subtitle="$socio ? 'La tua tessera, i tuoi dati e tutto quello che puoi fare come socio CRAL.' : 'I tuoi dati e tutto quello che puoi fare con il tuo account.'" />

    <div class="container-x max-w-5xl space-y-6 pb-24 sm:pb-32">
        @if(session('avviso'))
            <p class="notice notice-error" role="status" data-reveal>{{ session('avviso') }}</p>
        @endif

        {{-- ============================================== tessera o stato --}}
        @if($socio)
            <section class="grid items-start gap-6 lg:grid-cols-[1.15fr_0.85fr]" data-reveal aria-labelledby="titolo-tessera">
                <h2 id="titolo-tessera" class="sr-only">La tua tessera CRAL {{ $annoTessera }}</h2>

                @php
                    $numeroSulla = \App\Services\TesseraCard::numeroBreve($user->numero_tessera);
                @endphp

                <div>
                    @if($tesseraImmagine)
                        <img src="{{ route('account.tessera') }}" alt="Tessera CRAL {{ $annoTessera }} intestata a {{ $user->name }}, numero {{ $numeroSulla }}"
                            width="1264" height="848" class="h-auto w-full rounded-[1.5rem] shadow-lift">
                    @else
                        {{-- Il server non può disegnare il nome sull'immagine: tessera semplificata con gli stessi dati --}}
                        <div class="navy-bg relative isolate overflow-hidden rounded-[1.5rem] p-7 text-white shadow-lift sm:p-9">
                            <div class="pointer-events-none absolute -right-16 -top-16 -z-10 h-56 w-56 rounded-full bg-cral-red/50 blur-3xl" aria-hidden="true"></div>
                            <div class="flex items-start justify-between gap-4">
                                <p class="font-display text-3xl font-bold tracking-tight">CRAL <span class="text-white/70">{{ $annoTessera }}</span></p>
                                <p class="text-right text-sm font-semibold text-white/70">N.<span class="ml-1 font-display text-2xl font-bold text-white">{{ $numeroSulla }}</span></p>
                            </div>
                            <p class="mt-10 text-sm font-semibold text-white/60">Nominativo</p>
                            <p class="mt-1 break-words font-display text-2xl font-bold tracking-tight sm:text-3xl">{{ $user->name }}</p>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-cral-navy-soft">Tessera CRAL: valida dal {{ $annoTessera }}.</p>
                        @if($tesseraImmagine)
                            <a href="{{ route('account.tessera', ['scarica' => 1]) }}" class="btn btn-ghost btn-sm">Scarica la tessera</a>
                        @endif
                    </div>
                </div>

                <div class="surface p-6 sm:p-8">
                    <span class="chip chip-red">{{ $user->isAdmin() ? 'Amministratore e socio' : 'Socio CRAL' }}</span>
                    <p class="mt-5 text-sm font-semibold text-cral-navy-soft">Numero tessera</p>
                    <p class="mt-1 font-display text-3xl font-bold tracking-tight">{{ $user->numero_tessera ?? '—' }}</p>
                    <p class="mt-4 text-sm leading-relaxed text-cral-navy-soft">
                        È la tua tessera personale: te ne abbiamo mandato una copia anche via email.
                        Mostra il numero o il codice qui sotto per usare le convenzioni.
                    </p>

                    @if($qrDataUri)
                        <div class="mt-6 flex items-center gap-4 rounded-2xl bg-cral-navy-tint p-4">
                            <img src="{{ $qrDataUri }}" alt="Codice QR di verifica della tessera" width="88" height="88" class="h-[5.5rem] w-[5.5rem] shrink-0 rounded-xl bg-white p-1.5">
                            <p class="text-sm leading-relaxed text-cral-navy-soft">
                                <strong class="block text-cral-navy">Codice di verifica</strong>
                                Mostralo all'ingresso delle attività per confermare che la tessera è valida.
                            </p>
                        </div>
                    @endif
                </div>
            </section>
        @elseif($user->tesseraInAttesaPagamento())
            <section class="surface flex flex-wrap items-center justify-between gap-5 p-6 sm:p-7" data-reveal>
                <div class="max-w-2xl">
                    <span class="chip chip-red">Tessera in attesa del pagamento</span>
                    <p class="mt-3 leading-relaxed text-cral-navy-soft">
                        La tua iscrizione come socio è approvata, ma la quota di tessera non risulta ancora incassata.
                        La tessera compare qui, e ti arriva via email, appena verifichiamo il pagamento.
                        Per qualsiasi dubbio scrivi a <a class="font-semibold text-cral-red hover:underline" href="mailto:{{ config('mail.admin_address') }}">{{ config('mail.admin_address') }}</a>.
                    </p>
                </div>
            </section>
        @else
            <section class="surface flex flex-wrap items-center justify-between gap-5 p-6 sm:p-7" data-reveal>
                <div class="max-w-xl">
                    <span class="chip chip-soft">Iscritto al sito</span>
                    <p class="mt-3 leading-relaxed text-cral-navy-soft">
                        Puoi vedere le foto e gli album, le convenzioni con aziende e negozi e il catalogo della libreria. Con la tessera di socio prendi in prestito i libri, accedi ai documenti e paghi le attività al prezzo per i soci.
                    </p>
                </div>
                @if($user->richiede_tessera)
                    <a href="{{ route('socio.richiesta') }}" class="btn btn-ghost btn-sm">Vedi la richiesta di tessera</a>
                @else
                    <a href="{{ route('socio.richiesta') }}" class="btn btn-primary btn-sm">Diventa socio CRAL</a>
                @endif
            </section>
        @endif

        {{-- ============================================== scorciatoie --}}
        <section aria-labelledby="titolo-sezioni">
            <h2 id="titolo-sezioni" class="sr-only">Le sezioni del sito</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-stagger="0.06">
                @foreach($voci as $voce)
                    <a href="{{ $voce['href'] }}" data-reveal class="group surface flex items-start gap-4 p-5 transition duration-500 ease-premium hover:-translate-y-1 hover:shadow-lift">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-cral-red-tint text-cral-red transition duration-500 group-hover:bg-cral-red group-hover:text-white">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="{{ $voce['icona'] }}"/></svg>
                        </span>
                        <span>
                            <span class="block font-display text-lg font-bold tracking-tight">{{ $voce['titolo'] }}</span>
                            <span class="mt-1 block text-[0.95rem] leading-relaxed text-cral-navy-soft">{{ $voce['testo'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- ============================================== dati personali --}}
        <section class="surface p-6 sm:p-8" data-reveal>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-2xl font-bold tracking-tight">I miei dati</h2>
                <a href="{{ route('profile.edit') }}" class="btn btn-ghost btn-sm">Modifica nome, email o password</a>
            </div>

            @php
                $dati = [
                    'Nome e cognome' => $user->name,
                    'Email' => $user->email,
                    'Telefono' => $user->telefono ?? '—',
                    'Data di nascita' => optional($user->data_nascita)->translatedFormat('d F Y') ?? '—',
                    'Codice fiscale' => $user->codice_fiscale ?? '—',
                    'Indirizzo' => $user->indirizzo ?? '—',
                ];

                if ($user->ruolo === 'socio') {
                    $dati['Scadenza quota'] = optional($user->data_scadenza_quota)->translatedFormat('d F Y') ?? '—';
                }
            @endphp

            <dl class="mt-6 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($dati as $etichetta => $valore)
                    <div>
                        <dt class="text-sm font-semibold text-cral-navy-soft">{{ $etichetta }}</dt>
                        <dd class="mt-1 break-words font-semibold">{{ $valore }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="mt-6 border-t border-cral-navy/10 pt-5 text-sm text-cral-navy-soft">
                Per correggere gli altri dati anagrafici scrivi agli amministratori del CRAL:
                <a class="font-semibold text-cral-red hover:underline" href="mailto:{{ config('mail.admin_address') }}">{{ config('mail.admin_address') }}</a>.
            </p>
        </section>
    </div>
</x-public-layout>
