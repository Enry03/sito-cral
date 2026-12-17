<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Socio accettato prima che la quota risulti incassata: la tessera arriva dopo il pagamento.
 */
class SocioApprovatoInAttesaPagamento extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $utente)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sei socio CRAL: manca solo la quota');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.socio-in-attesa-pagamento');
    }
}
