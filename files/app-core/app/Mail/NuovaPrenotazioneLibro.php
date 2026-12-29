<?php

namespace App\Mail;

use App\Models\Prestito;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Agli amministratori: un socio ha prenotato un libro dal sito.
 */
class NuovaPrenotazioneLibro extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Prestito $prenotazione)
    {
    }

    public function envelope(): Envelope
    {
        $email = $this->prenotazione->user?->email;

        return new Envelope(
            subject: 'Libro prenotato: '.$this->prenotazione->libro_titolo,
            replyTo: $email ? [new Address($email, $this->prenotazione->utente_nome)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nuova-prenotazione-libro');
    }
}
