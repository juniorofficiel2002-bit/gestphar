<?php

namespace App\Mail;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LicenseReset extends Mailable
{
    use Queueable, SerializesModels;

    public License $license;

    public function __construct(License $license)
    {
        $this->license = $license;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Réinitialisation de licence - GESTPHAR');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.license-reset');
    }
}