<?php

namespace App\Mail;

use App\Models\Segnalazione;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Avvisa gli amministratori di una nuova segnalazione. Rispondendo all'email si
 * scrive direttamente a chi l'ha mandata.
 */
class NuovaSegnalazione extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Segnalazione $segnalazione)
    {
    }

    public function envelope(): Envelope
    {
        $argomento = $this->segnalazione->argomento();

        return new Envelope(
            subject: 'Nuova segnalazione: '.$this->segnalazione->categoriaLabel().($argomento ? ' — '.\Illuminate\Support\Str::limit($argomento, 60) : ''),
            replyTo: [new Address($this->segnalazione->email, $this->segnalazione->nome)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nuova-segnalazione');
    }
}
