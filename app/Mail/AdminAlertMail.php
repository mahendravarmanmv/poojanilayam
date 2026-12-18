<?php

namespace App\Mail;

/**
 * Short alert to the Pooja Go team (MAIL_ADMIN_ADDRESS): new booking, order, enquiry or ticket.
 * Built by App\Services\Email\TransactionalEmails.
 */
class AdminAlertMail extends TransactionalMail
{
    /**
     * @param  array<string, ?string>  $rows
     */
    public function __construct(
        public string $subjectText,
        public string $heading,
        public string $intro,
        public array $rows = [],
        public ?string $note = null,
        public ?string $replyToAddress = null,
        public ?string $replyToName = null,
    ) {
        if ($this->replyToAddress) {
            $this->replyTo($this->replyToAddress, $this->replyToName);
        }
    }

    public function subjectLine(): string
    {
        return $this->subjectText;
    }

    /** Team alerts: Reply-To is the customer (when known), never the support inbox itself. */
    protected function repliesGoToSupport(): bool
    {
        return false;
    }

    protected function preheader(): string
    {
        return $this->intro;
    }

    protected function template(): string
    {
        return 'emails.admin.alert';
    }

    protected function templateData(): array
    {
        return [
            'heading' => $this->heading,
            'intro' => $this->intro,
            'details' => $this->rows,
            'note' => $this->note,
            'adminUrl' => config('mail.admin_panel_url') ?: null,
        ];
    }
}
