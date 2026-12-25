<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message a visitor sent from the public contact page. */
class ContactMessage extends Mailable
{
    /** @param array{name: string, email: string, phone: string, subject: string, message: string} $details */
    public function __construct(public array $details)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            // Replying goes to the visitor; the sender stays our own address so the mail isn't treated as forged.
            replyTo: [new Address($this->details['email'], $this->details['name'])],
            subject: 'Website message: '.$this->details['subject'],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message');
    }
}
