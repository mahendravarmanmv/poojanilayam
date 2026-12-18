<?php

namespace App\Mail;

/** Acknowledgement to someone who sent the Contact Us form. */
class ContactEnquiryReceivedMail extends TransactionalMail
{
    /** @param  array{name: string, reason: string, subject: string, message: string}  $enquiry */
    public function __construct(public array $enquiry)
    {
    }

    public function subjectLine(): string
    {
        return 'We have received your message - Pooja Go';
    }

    protected function sendsFromSupport(): bool
    {
        return true;
    }

    protected function preheader(): string
    {
        return 'Thank you for writing to us. Our team usually replies within one working day.';
    }

    protected function template(): string
    {
        return 'emails.support.contact-received';
    }

    protected function templateData(): array
    {
        return [
            'name' => self::firstName($this->enquiry['name'] ?? ''),
            'details' => [
                'About' => $this->enquiry['reason'] ?? null,
                'Subject' => $this->enquiry['subject'] ?? null,
                'Your message' => $this->enquiry['message'] ?? null,
            ],
        ];
    }
}
