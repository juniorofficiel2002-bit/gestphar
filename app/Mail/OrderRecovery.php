<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderRecovery extends Mailable
{
    use Queueable, SerializesModels;

    public string $recoveryUrl;

    public string $mailLocale;

    public int $expiresInMinutes;

    public function __construct(
        string $recoveryUrl,
        string $locale = 'fr',
        int $expiresInMinutes = 15
    ) {
        $this->recoveryUrl = $recoveryUrl;

        $this->mailLocale = in_array(
            $locale,
            ['fr', 'en'],
            true
        ) ? $locale : 'fr';

        $this->expiresInMinutes = $expiresInMinutes;

        $this->locale($this->mailLocale);
    }

    /**
     * Objet de l'e-mail de récupération.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailLocale === 'en'
                ? 'GESTPHAR - Secure access to your purchases'
                : 'GESTPHAR - Accès sécurisé à vos achats'
        );
    }

    /**
     * Contenu de l'e-mail.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.order-recovery',

            with: [
                'recoveryUrl' => $this->recoveryUrl,

                'mailLocale' => $this->mailLocale,

                'isFrench' => $this->mailLocale === 'fr',

                'expiresInMinutes' => $this->expiresInMinutes,
            ]
        );
    }

    /**
     * Aucun fichier sensible joint à l'e-mail.
     */
    public function attachments(): array
    {
        return [];
    }
}