<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0; padding:24px 12px; background:#F3F5FA; font-family:Arial, Helvetica, sans-serif; color:#14213D;">
    <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:20px; overflow:hidden;">
        <div style="background:#E4002B; color:#ffffff; padding:22px 28px; font-size:13px; font-weight:bold; letter-spacing:0.04em;">
            CRAL Selex ES - Chieti · Libreria
        </div>
        <div style="padding:30px 28px 32px;">
            <h1 style="margin:0 0 12px; font-size:22px; line-height:1.25;">Ciao {{ \Illuminate\Support\Str::before($prestito->utente_nome, ' ') }},</h1>
            <p style="margin:0 0 12px; font-size:16px; line-height:1.6;">
                @if($prestito->isInRitardo())
                    il libro <strong>«{{ $prestito->libro_titolo }}»</strong> che hai preso in prestito era da restituire entro il
                    <strong>{{ $prestito->scadenza->format('d/m/Y') }}</strong>.
                @else
                    ti ricordiamo che il libro <strong>«{{ $prestito->libro_titolo }}»</strong> è da restituire entro il
                    <strong>{{ $prestito->scadenza->format('d/m/Y') }}</strong>.
                @endif
            </p>
            <p style="margin:0 0 22px; font-size:16px; line-height:1.6;">
                Riportalo al CRAL appena puoi, così altri colleghi possono leggerlo. Se ti serve ancora qualche giorno, rispondi a questa email.
            </p>
            <a href="{{ route('libreria.prestiti') }}" style="display:inline-block; background:#E4002B; color:#ffffff; text-decoration:none; padding:13px 26px; border-radius:999px; font-size:15px; font-weight:bold;">
                I miei prestiti
            </a>
            <p style="margin:26px 0 0; font-size:13px; color:#4A5878; line-height:1.6;">
                Per qualsiasi domanda scrivici a <a href="mailto:{{ config('mail.admin_address') }}" style="color:#14213D;">{{ config('mail.admin_address') }}</a>.
            </p>
        </div>
    </div>
</body>
</html>
