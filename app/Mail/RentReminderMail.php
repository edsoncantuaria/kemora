<?php

namespace App\Mail;

use App\Models\Competency;
use App\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Contract $contract, public ?Competency $competency = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Lembrete de aluguel — :property', ['property' => $this->contract->property->nickname]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reminder');
    }
}
