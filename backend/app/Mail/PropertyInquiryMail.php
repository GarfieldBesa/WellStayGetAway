<?php

namespace App\Mail;

use App\Models\CalendarBlock;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PropertyInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Inquiry $inquiry,
        public Property $property,
        public ?CalendarBlock $calendarBlock = null,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->calendarBlock ? 'New Booking Inquiry' : 'New Property Inquiry';

        return new Envelope(
            subject: "{$prefix}: {$this->property->title} — {$this->inquiry->name}",
            replyTo: [
                new Address($this->inquiry->email, $this->inquiry->name),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.property-inquiry',
        );
    }
}
