<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExampleClassChangeNotification extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $exampleClass
     */
    public function __construct(
        public readonly string $action,
        public readonly array $exampleClass,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Example class ' . ucfirst($this->action) . ': ' . $this->exampleClass['name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.example-class-changed',
        );
    }
}
