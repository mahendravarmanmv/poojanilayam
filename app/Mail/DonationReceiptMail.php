<?php

namespace App\Mail;

use App\Models\Donation;
use App\Services\Donation\DonationReceiptAccess;

/** Thank-you and receipt for a donation. Sent once, when its PayU payment is verified. */
class DonationReceiptMail extends TransactionalMail
{
    public function __construct(public Donation $donation)
    {
    }

    public function subjectLine(): string
    {
        return 'Thank you for your donation - receipt ' . ($this->donation->receipt?->receipt_number ?? $this->donation->reference_id);
    }

    protected function preheader(): string
    {
        return 'We have received your donation of ' . self::money($this->donation->amount) . '. Your receipt is inside.';
    }

    protected function template(): string
    {
        return 'emails.donations.receipt';
    }

    protected function templateData(): array
    {
        $d = $this->donation->loadMissing(['donationType', 'donationCampaign', 'receipt']);

        return [
            'name' => self::firstName($d->donor_name),
            'details' => self::details($d),
            'total' => self::money($d->amount),
            // Opens the full receipt without signing in: the link is signed, the reference alone is not enough.
            'url' => DonationReceiptAccess::emailUrl($d),
            'termsUrl' => route('terms'),
        ];
    }

    /**
     * The same facts as the receipt page (frontend/donations/success). The PAN is always masked.
     *
     * @return array<string, ?string>
     */
    public static function details(Donation $d): array
    {
        return [
            'Receipt number' => $d->receipt?->receipt_number,
            'Donation ID' => $d->donation_id,
            'Reference' => $d->reference_id,
            'Payment ID' => $d->payment_reference,
            'Paid on' => $d->receiptDate(),
            'Occasion' => $d->donationType?->name ?? $d->purpose ?? 'Donation',
            'Campaign' => $d->donationCampaign?->name,
            'Donor' => $d->donor_name,
            'PAN' => $d->maskedPan(),
            'Dedication' => $d->donor_message,
        ];
    }
}
