<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Etichette dei libri — CRAL</title>
    <style>
        /* Foglio A4 con 24 etichette 70 × 37 mm (3 colonne × 8 righe), il formato adesivo più comune. */
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #14213D; background: #e9ecf3; }
        .comandi { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 14px 20px; background: #14213D; color: #fff; font-size: 14px; }
        .comandi button { padding: 9px 18px; border: 0; border-radius: 999px; background: #E4002B; color: #fff; font-weight: bold; font-size: 14px; cursor: pointer; }
        .comandi form { display: flex; gap: 6px; align-items: center; }
        .comandi input { width: 4em; padding: 6px; border-radius: 6px; border: 0; }
        .comandi .secondario { background: rgba(255,255,255,.15); }
        .comandi small { opacity: .75; flex-basis: 100%; }
        .foglio { width: 210mm; height: 297mm; margin: 16px auto; padding: 0.5mm 0; background: #fff; display: grid; grid-template-columns: repeat(3, 70mm); grid-template-rows: repeat(8, 37mm); align-content: center; page-break-after: always; box-shadow: 0 6px 24px rgba(0,0,0,.12); }
        .etichetta { padding: 3mm 3.5mm; display: grid; grid-template-columns: 1fr 17mm; gap: 2.5mm; overflow: hidden; border: 0.2mm dashed #cfd5e3; }
        .etichetta.vuota { visibility: hidden; }
        .marchio { font-size: 6.5pt; font-weight: bold; letter-spacing: .06em; text-transform: uppercase; color: #E4002B; }
        .codice { margin-top: 0.6mm; font-size: 17pt; font-weight: 800; letter-spacing: -0.01em; line-height: 1; }
        .senza { font-size: 9pt; color: #E4002B; }
        .titolo { margin-top: 1.4mm; font-size: 8pt; font-weight: bold; line-height: 1.2; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .autore { margin-top: 0.6mm; font-size: 7pt; color: #4A5878; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .qr { align-self: center; width: 17mm; height: 17mm; }
        .vuoto { max-width: 520px; margin: 60px auto; padding: 30px; background: #fff; border-radius: 16px; text-align: center; }
        @media print {
            body { background: #fff; }
            .comandi { display: none; }
            .foglio { margin: 0; box-shadow: none; }
            .etichetta { border-color: transparent; }
        }
    </style>
</head>
<body>
    @if($libri->isEmpty())
        <div class="vuoto">
            <h1>Nessun libro scelto</h1>
            <p>Nel pannello apri <strong>Libri</strong>, seleziona i libri e scegli «Stampa etichette».</p>
        </div>
    @else
        @php($senzaCodice = $libri->whereNull('posizione')->count())
        <div class="comandi">
            <button type="button" onclick="window.print()">Stampa</button>
            <span>{{ $libri->count() }} etichette · {{ (int) ceil(($libri->count() + $salto) / 24) }} {{ ($libri->count() + $salto) > 24 ? 'fogli' : 'foglio' }}</span>
            <form method="GET">
                <label for="salta">Salta le prime</label>
                <input id="salta" type="number" name="salta" min="0" max="23" value="{{ $salto }}">
                <span>etichette</span>
                <button type="submit" class="secondario">Aggiorna</button>
            </form>
            <small>
                Foglio A4 con 24 etichette 70 × 37 mm (3 × 8). Nella finestra di stampa scegli scala 100% e margini «Nessuno».
                «Salta» serve per riusare un foglio adesivo già iniziato.
                @if($senzaCodice > 0) Attenzione: {{ $senzaCodice }} libri non hanno ancora il codice CRAL (usa «Assegna codice CRAL»). @endif
            </small>
        </div>

        @foreach(collect(array_fill(0, $salto, null))->concat($libri)->chunk(24) as $foglio)
            <div class="foglio">
                @foreach($foglio as $libro)
                    @if($libro === null)
                        <div class="etichetta vuota"></div>
                    @else
                        <div class="etichetta">
                            <div>
                                <div class="marchio">CRAL Chieti · Libreria</div>
                                @if($libro->posizione)
                                    <div class="codice">{{ $libro->posizione }}</div>
                                @else
                                    <div class="senza">Senza codice</div>
                                @endif
                                <div class="titolo">{{ $libro->titolo }}</div>
                                @if($libro->autore)
                                    <div class="autore">{{ $libro->autore }}</div>
                                @endif
                            </div>
                            <img class="qr" src="{{ $qr[$libro->id] }}" alt="">
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    @endif
</body>
</html>
