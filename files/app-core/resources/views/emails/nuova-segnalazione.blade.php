<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0; padding:24px 12px; background:#F3F5FA; font-family:Arial, Helvetica, sans-serif; color:#14213D;">
    <div style="max-width:560px; margin:0 auto; background:#ffffff; border-radius:20px; overflow:hidden;">
        <div style="background:#E4002B; color:#ffffff; padding:22px 28px; font-size:13px; font-weight:bold; letter-spacing:0.04em;">
            Nuova segnalazione al CRAL — {{ $segnalazione->categoriaLabel() }}
        </div>
        <div style="padding:28px;">
            <table style="width:100%; border-collapse:collapse; font-size:15px;">
                <tr>
                    <td style="padding:9px 0; color:#4A5878; width:140px; vertical-align:top;">Da</td>
                    <td style="padding:9px 0; font-weight:bold;">
                        {{ $segnalazione->nome }}
                        <span style="font-weight:normal; color:#4A5878;">{{ $segnalazione->user_id ? '(ha un account sul sito)' : '(senza account)' }}</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding:9px 0; color:#4A5878; vertical-align:top;">Email</td>
                    <td style="padding:9px 0;">{{ $segnalazione->email }}</td>
                </tr>
                <tr>
                    <td style="padding:9px 0; color:#4A5878; vertical-align:top;">Tipo</td>
                    <td style="padding:9px 0; font-weight:bold; color:#E4002B;">{{ $segnalazione->categoriaLabel() }}</td>
                </tr>
                @if($segnalazione->argomento())
                    <tr>
                        <td style="padding:9px 0; color:#4A5878; vertical-align:top;">Riguarda</td>
                        <td style="padding:9px 0; font-weight:bold;">{{ $segnalazione->argomento() }}</td>
                    </tr>
                @endif
            </table>

            <div style="margin-top:18px; padding:16px 18px; background:#F3F5FA; border-radius:14px; font-size:15px; line-height:1.6; white-space:pre-line;">{{ $segnalazione->messaggio }}</div>

            @if($segnalazione->allegato)
                <p style="margin:16px 0 0; font-size:14px; color:#4A5878; line-height:1.6;">
                    C'è un allegato ({{ $segnalazione->allegato_nome }}): lo scarichi dal pannello di gestione.
                </p>
            @endif

            <p style="margin:16px 0 0; font-size:14px; color:#4A5878; line-height:1.6;">
                Per rispondere basta rispondere a questa email: arriva a {{ $segnalazione->email }}.
            </p>

            <a href="{{ url('/admin/segnalazioni/'.$segnalazione->id) }}" style="display:inline-block; margin-top:24px; background:#E4002B; color:#ffffff; text-decoration:none; padding:14px 26px; border-radius:999px; font-size:14px; font-weight:bold;">
                Apri nel pannello
            </a>
        </div>
    </div>
</body>
</html>
