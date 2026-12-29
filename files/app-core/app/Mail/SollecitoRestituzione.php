<?php

namespace App\Mail;

use App\Models\Prestito;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Al socio: promemoria per restituire un libro (in scadenza o in ritardo).
 */
class SollecitoRestituzione extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Prestito $prestito)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->prestito->isInRitardo()
                ? 'Promemoria: il libro «'.$this->prestito->libro_titolo.'» è da restituire'
                : 'Promemoria: il libro «'.$this->prestito->libro_titolo.'» è in scadenza',
            replyTo: array_filter([config('mail.admin_address')]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.sollecito-restituzione');
    }
}
