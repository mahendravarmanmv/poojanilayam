<?php

namespace App\Mail;

use App\Models\SupportTicket;

/** Acknowledgement to a customer who raised a support ticket. */
class SupportTicketReceivedMail extends TransactionalMail
{
    public function __construct(public SupportTicket $ticket, public string $customerName, public ?string $category = null)
    {
    }

    public function subjectLine(): string
    {
        return 'Support ticket ' . $this->ticket->ticket_id . ' received';
    }

    protected function sendsFromSupport(): bool
    {
        return true;
    }

    protected function preheader(): string
    {
        return 'We have your request and will reply on the ticket soon.';
    }

    protected function template(): string
    {
        return 'emails.support.ticket-received';
    }

    protected function templateData(): array
    {
        return [
            'name' => self::firstName($this->customerName),
            'details' => [
                'Ticket number' => $this->ticket->ticket_id,
                'Issue type' => $this->category,
                'Subject' => $this->ticket->subject,
                'Related reference' => $this->ticket->reference_id,
            ],
            'url' => route('support.ticket', $this->ticket->ticket_id),
        ];
    }
}
