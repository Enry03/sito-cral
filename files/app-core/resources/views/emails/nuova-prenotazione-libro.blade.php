<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0; padding:24px 12px; background:#F3F5FA; font-family:Arial, Helvetica, sans-serif; color:#14213D;">
    <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:20px; overflow:hidden;">
        <div style="background:#14213D; color:#ffffff; padding:22px 28px; font-size:13px; font-weight:bold; letter-spacing:0.04em;">
            Libreria CRAL · nuova prenotazione
        </div>
        <div style="padding:30px 28px 32px;">
            <h1 style="margin:0 0 14px; font-size:22px; line-height:1.25;">{{ $prenotazione->utente_nome }} ha prenotato un libro</h1>
            <table role="presentation" style="width:100%; border-collapse:collapse; font-size:15px; line-height:1.5;">
                <tr><td style="padding:6px 0; color:#4A5878; width:42%;">Libro</td><td style="padding:6px 0; font-weight:bold;">{{ $prenotazione->libro_titolo }}</td></tr>
                @if($prenotazione->libro?->posizione)
                    <tr><td style="padding:6px 0; color:#4A5878;">Codice CRAL</td><td style="padding:6px 0; font-weight:bold;">{{ $prenotazione->libro->posizione }}</td></tr>
                @endif
                <tr><td style="padding:6px 0; color:#4A5878;">Socio</td><td style="padding:6px 0;">{{ $prenotazione->utente_nome }}@if($prenotazione->utente_tessera) · tessera {{ $prenotazione->utente_tessera }}@endif</td></tr>
                <tr><td style="padding:6px 0; color:#4A5878;">Da ritirare entro</td><td style="padding:6px 0;">{{ $prenotazione->scadenza->format('d/m/Y') }}</td></tr>
                @if($prenotazione->note)
                    <tr><td style="padding:6px 0; color:#4A5878; vertical-align:top;">Note del socio</td><td style="padding:6px 0;">{{ $prenotazione->note }}</td></tr>
                @endif
            </table>
            <p style="margin:18px 0 22px; font-size:15px; line-height:1.6;">
                Quando gli consegni il libro, nel pannello apri <strong>Prestiti → Da consegnare</strong> e premi «Consegnato»: da quel giorno parte il prestito.
                Se non lo ritira entro la data indicata la prenotazione si annulla da sola.
            </p>
            <a href="{{ url('/admin/prestiti') }}" style="display:inline-block; background:#E4002B; color:#ffffff; text-decoration:none; padding:13px 26px; border-radius:999px; font-size:15px; font-weight:bold;">
                Apri i prestiti
            </a>
        </div>
    </div>
</body>
</html>
