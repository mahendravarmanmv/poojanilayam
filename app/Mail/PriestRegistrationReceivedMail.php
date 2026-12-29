<?php

namespace App\Mail;

use App\Models\PujariProfile;

/** Acknowledgement to a priest who registered at /join-as-priest. */
class PriestRegistrationReceivedMail extends TransactionalMail
{
    public function __construct(public PujariProfile $priest)
    {
    }

    public function subjectLine(): string
    {
        return 'We have received your priest registration - Pooja Go';
    }

    protected function preheader(): string
    {
        return 'Our team will call you to check your details before your profile goes live.';
    }

    protected function template(): string
    {
        return 'emails.priests.registration-received';
    }

    protected function templateData(): array
    {
        return [
            'name' => $this->priest->display_name,
            'details' => self::details($this->priest),
        ];
    }

    /** @return array<string, ?string> also used by the team alert */
    public static function details(PujariProfile $priest): array
    {
        return [
            'Mobile' => $priest->user?->mobile,
            'City or area' => $priest->location,
            'Experience' => $priest->experience_years . ' ' . ($priest->experience_years === 1 ? 'year' : 'years'),
            'Specialization' => $priest->experiences->pluck('title')->filter()->implode(', '),
            'Languages' => $priest->languages->map(fn ($item) => $item->language?->name)->filter()->implode(', '),
            'Poojas and prices' => $priest->services
                ->map(fn ($service) => $service->service_name . ': '
                    . $service->offers()->map(fn ($package) => ($package->exists ? $package->title . ' ' : '') . self::money($package->payable()))->implode(', ')
                    . ', ' . $service->duration_minutes . ' minutes' . ($service->pooja?->status === 'pending' ? ' (new pooja, waiting for approval)' : ''))
                ->implode("\n"),
        ];
    }
}
