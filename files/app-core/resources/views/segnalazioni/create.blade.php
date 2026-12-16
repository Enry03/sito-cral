@php
    $categoriaScelta = old('categoria', $preselezione['categoria']);
    $convenzioneScelta = (string) old('convenzione_id', $preselezione['convenzione_id']);
    $attivitaScelta = (string) old('attivita_id', $preselezione['attivita_id']);

    $descrizioni = [
        'convenzione' => 'Proponi un negozio o un\'azienda, oppure segnala un problema con una convenzione.',
        'attivita' => 'Un\'idea per una nuova attività o un commento su una già organizzata.',
        'iniziativa_esterna' => 'Un evento, un corso o un\'iniziativa fuori dal CRAL che può interessare i colleghi.',
        'altro' => 'Tutto il resto: suggerimenti, problemi con il sito, domande.',
    ];
@endphp

<x-public-layout title="Fai una segnalazione — CRAL" description="Proponi una convenzione, un'attività o un'iniziativa al CRAL, o segnalaci un problema.">
    <x-page-hero kicker="Segnala al CRAL" title="Fai una segnalazione"
        subtitle="Una convenzione da proporre, un'idea per un'attività, un'iniziativa esterna o qualsiasi altra cosa: scrivici, la leggono gli amministratori del CRAL." />

    <div class="container-x max-w-3xl pb-24 sm:pb-32">
        @if(session('ok_segnalazione'))
            <section class="surface p-6 text-center sm:p-10" data-reveal role="status">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-cral-red text-white">
                    <svg class="h-7 w-7" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                </span>
                <h2 class="mt-5 text-2xl font-bold tracking-tight sm:text-3xl">Grazie, segnalazione inviata!</h2>
                <p class="mx-auto mt-3 max-w-md leading-relaxed text-cral-navy-soft">L'hanno ricevuta gli amministratori del CRAL. Se serve, ti rispondono all'indirizzo email che hai indicato.</p>
                <a href="{{ route('segnalazioni.create') }}" class="btn btn-ghost btn-sm mt-7">Fai un'altra segnalazione</a>
            </section>
        @else
            <form method="POST" action="{{ route('segnalazioni.store') }}" enctype="multipart/form-data" class="surface space-y-7 p-6 sm:p-9" data-reveal
                x-data="{ categoria: @js($categoriaScelta), convenzione: @js($convenzioneScelta), attivita: @js($attivitaScelta) }">
                @csrf
                <input type="hidden" name="inizio" value="{{ $inizio }}">

                {{-- Campo trappola per i programmi automatici: le persone non lo vedono --}}
                <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                    <label for="sito_web">Sito web</label>
                    <input type="text" id="sito_web" name="sito_web" tabindex="-1" autocomplete="off">
                </div>

                @if($errors->any())
                    <p class="notice notice-error" role="alert">Controlla i campi evidenziati qui sotto.</p>
                @endif

                {{-- Chi scrive --}}
                @if($utente)
                    <p class="rounded-2xl bg-cral-navy-tint px-5 py-4 text-sm leading-relaxed text-cral-navy-soft">
                        Invii la segnalazione come <strong class="text-cral-navy">{{ $utente->name }}</strong> ({{ $utente->email }}): se serve ti rispondiamo lì.
                    </p>
                @else
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="nome" class="label">Nome e cognome <span class="text-cral-red" aria-hidden="true">*</span></label>
                            <input type="text" id="nome" name="nome" value="{{ old('nome') }}" maxlength="100" required autocomplete="name" class="field" @error('nome') aria-invalid="true" @enderror>
                            @error('nome')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="email" class="label">Email <span class="text-cral-red" aria-hidden="true">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email" class="field" @error('email') aria-invalid="true" @enderror>
                            <p class="help">Serve solo per risponderti.</p>
                            @error('email')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                {{-- Di cosa si tratta --}}
                <fieldset>
                    <legend class="label">Di cosa si tratta? <span class="text-cral-red" aria-hidden="true">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach($categorie as $chiave => $etichetta)
                            <label class="block">
                                <input type="radio" name="categoria" value="{{ $chiave }}" class="peer sr-only" x-model="categoria" @checked($categoriaScelta === $chiave) required>
                                <span class="choice-box flex h-full items-start gap-3">
                                    <span class="choice-dot mt-0.5" aria-hidden="true"></span>
                                    <span>
                                        <span class="block font-semibold leading-snug">{{ $etichetta }}</span>
                                        <span class="mt-1 block text-sm leading-snug text-cral-navy-soft">{{ $descrizioni[$chiave] }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('categoria')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </fieldset>

                {{-- Quale convenzione --}}
                @if($convenzioni->isNotEmpty())
                    <div x-show="categoria === 'convenzione'" x-cloak>
                        <label for="convenzione_id" class="label">Quale convenzione?</label>
                        <select id="convenzione_id" name="convenzione_id" class="field" x-model="convenzione" x-bind:disabled="categoria !== 'convenzione'">
                            <option value="">Una convenzione nuova o non in elenco</option>
                            @foreach($convenzioni as $voce)
                                <option value="{{ $voce->id }}" @selected($convenzioneScelta === (string) $voce->id)>{{ $voce->nome }}</option>
                            @endforeach
                        </select>
                        @error('convenzione_id')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif

                {{-- Quale attività --}}
                @if($attivita->isNotEmpty())
                    <div x-show="categoria === 'attivita'" x-cloak>
                        <label for="attivita_id" class="label">Quale attività?</label>
                        <select id="attivita_id" name="attivita_id" class="field" x-model="attivita" x-bind:disabled="categoria !== 'attivita'">
                            <option value="">Un'attività nuova o non in elenco</option>
                            @foreach($attivita as $voce)
                                <option value="{{ $voce->id }}" @selected($attivitaScelta === (string) $voce->id)>{{ $voce->titolo }}</option>
                            @endforeach
                        </select>
                        @error('attivita_id')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif

                {{-- Testo libero: nome dell'azienda, dell'attività, dell'iniziativa o oggetto --}}
                <div x-show="categoria && ! (categoria === 'convenzione' && convenzione) && ! (categoria === 'attivita' && attivita)" x-cloak>
                    <label for="riferimento" class="label">
                        <span x-text="({
                            convenzione: 'Azienda o negozio',
                            attivita: 'Di quale attività si tratta',
                            iniziativa_esterna: 'Nome dell\'iniziativa',
                            altro: 'Oggetto',
                        })[categoria] ?? 'Oggetto'">Oggetto</span>
                        <span class="text-cral-red" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="riferimento" name="riferimento" value="{{ old('riferimento') }}" maxlength="255" class="field"
                        x-bind:placeholder="({
                            convenzione: 'Es. Ottica Rossi, via Roma 10',
                            attivita: 'Es. Corso di cucina',
                            iniziativa_esterna: 'Es. Maratona di Pescara',
                            altro: 'Es. Problema con l\'accesso al sito',
                        })[categoria] ?? ''" @error('riferimento') aria-invalid="true" @enderror>
                    @error('riferimento')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="messaggio" class="label">Messaggio <span class="text-cral-red" aria-hidden="true">*</span></label>
                    <textarea id="messaggio" name="messaggio" rows="6" maxlength="5000" required class="field" placeholder="Raccontaci tutto quello che serve: cosa proponi o cosa non va, date, contatti, link..." @error('messaggio') aria-invalid="true" @enderror>{{ old('messaggio') }}</textarea>
                    @error('messaggio')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="allegato" class="label">Allegato (facoltativo)</label>
                    <input type="file" id="allegato" name="allegato" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.odt"
                        class="block w-full text-sm text-cral-navy-soft file:mr-4 file:rounded-full file:border-0 file:bg-cral-red-tint file:px-5 file:py-2.5 file:text-sm file:font-semibold file:text-cral-red hover:file:bg-cral-red hover:file:text-white" @error('allegato') aria-invalid="true" @enderror>
                    <p class="help">Una locandina, un volantino o un documento: PDF, immagine o Word, al massimo 5 MB.</p>
                    @error('allegato')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                </div>

                @guest
                    <div>
                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="privacy" value="1" class="peer sr-only" @checked(old('privacy')) required>
                            <span class="choice-box flex w-full items-start gap-3">
                                <span class="choice-dot mt-0.5" aria-hidden="true"></span>
                                <span class="text-sm leading-snug">Ho letto l'<a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-cral-red underline underline-offset-2">informativa sulla privacy</a>: nome ed email servono solo per gestire la segnalazione e rispondermi. <span class="text-cral-red" aria-hidden="true">*</span></span>
                            </span>
                        </label>
                        @error('privacy')<p class="error-msg" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endguest

                <div class="flex flex-wrap items-center gap-4 border-t border-cral-navy/10 pt-6">
                    <button type="submit" class="btn btn-primary">
                        Invia la segnalazione
                        <svg class="arrow h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.17 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                    </button>
                    <p class="text-sm text-cral-navy-soft">I campi con <span class="text-cral-red">*</span> sono obbligatori.</p>
                </div>
            </form>
        @endif
    </div>
</x-public-layout>
