<?php

namespace App\Mail;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LicenseBlocked extends Mailable
{
    use Queueable, SerializesModels;

    public License $license;
    public string $reason;

    public function __construct(License $license, string $reason = '')
    {
        $this->license = $license;
        $this->reason = $reason;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Licence bloquée - GESTPHAR');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.license-blocked');
    }
}