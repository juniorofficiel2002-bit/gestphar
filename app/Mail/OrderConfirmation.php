<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public string $mailLocale;

    public function __construct(
        Order $order,
        ?string $locale = null
    ) {
        $this->order = $order;

        $preferredLocale = $locale
            ?? $order->user?->locale
            ?? config('app.locale', 'fr');

        $this->mailLocale = in_array(
            $preferredLocale,
            ['fr', 'en'],
            true
        ) ? $preferredLocale : 'fr';

        $this->locale($this->mailLocale);
    }

    /**
     * Objet de l'e-mail.
     */
    public function envelope(): Envelope
    {
        $subject = $this->mailLocale === 'en'
            ? 'GESTPHAR - Order confirmation '
            : 'GESTPHAR - Confirmation de commande ';

        return new Envelope(
            subject: $subject . $this->order->reference
        );
    }

    /**
     * Contenu de l'e-mail.
     */
    public function content(): Content
    {
        $expiresAt = now()->addDays(7);

        $secureOrderUrl = URL::temporarySignedRoute(
            'checkout.success',
            $expiresAt,
            [
                'reference' => $this->order->reference,
            ]
        );

        return new Content(
            view: 'emails.order-confirmation',

            with: [
                'order' => $this->order,

                'mailLocale' => $this->mailLocale,

                'isFrench' => $this->mailLocale === 'fr',

                'secureOrderUrl' => $secureOrderUrl,

                'linkExpiresAt' => $expiresAt,
            ]
        );
    }
}