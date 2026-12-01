<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\Guest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GuestInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Guest $guest,
        public Event $event,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan '.$this->event->name.' - '.$this->event->event_date->translatedFormat('j F Y'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.guest-invitation',
        );
    }
}
