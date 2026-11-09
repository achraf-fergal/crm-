<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Newsletter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public Newsletter $newsletter;

    public Client $client;

    public function __construct(Newsletter $newsletter, Client $client)
    {
        $this->newsletter = $newsletter;
        $this->client = $client;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->newsletter->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter',
            with: [
                'newsletter' => $this->newsletter,
                'client' => $this->client,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
