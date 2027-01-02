<?php

namespace App\Services\Booking;

use App\Models\Tax;
use App\Models\Address;
use App\Models\Booking;
use App\Models\BookingAddress;
use App\Models\BookingAssignment;
use App\Models\BookingExtra;
use App\Models\BookingSankalpam;
use App\Models\BookingSankalpamMember;
use App\Models\BookingSlot;
use App\Models\BookingSlotLock;
use App\Models\BookingStatusHistory;
use App\Models\Currency;
use App\Models\FamilyMember;
use App\Models\PoojaExtraOption;
use App\Services\Priests\PoojaPriests;
use App\Services\Priests\PriestPoojas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly BookingAvailabilityService $availability,
        private readonly PoojaPriests $priests,
    ) {
    }

    public function createPendingBooking(int $userId, array $data): Booking
    {
        return DB::transaction(function () use ($userId, $data) {
            // Before anything else is read: the checks below must see every other booking of this priest.
            $priestId = (int) ($data['priest_id'] ?? 0) ?: null;
            if ($priestId) {
                PoojaPriests::visible()->whereKey($priestId)->lockForUpdate()->first(['id']);
            }

            $user = \App\Models\User::query()
                ->with('customerProfile')
                ->findOrFail($userId);

            $customerProfile = $user->customerProfile;

            if (!$customerProfile || !$customerProfile->is_booking_eligible) {
                throw new \DomainException('Your customer profile must be completed before booking a pooja.');
            }

            $pooja = \App\Models\Pooja::query()
                ->whereKey((int) $data['pooja_id'])
                ->where('is_active', true)
                ->firstOrFail();

            $currency = $this->resolveCurrency();

            // The selected package must belong to this Pooja and be active,
            // currently effective, and priced in INR.
            $pricing = \App\Models\PoojaPricing::query()
                ->whereKey((int) $data['pooja_pricing_id'])
                ->where('pooja_id', $pooja->id)
                ->where('currency_id', $currency->id)
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('effective_from')
                        ->orWhere('effective_from', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('effective_until')
                        ->orWhere('effective_until', '>=', now());
                })
                ->first();

            if (!$pricing) {
                throw new \DomainException('The selected package is no longer available. Please select another package.');
            }

            $slot = BookingSlot::query()
                ->whereKey((int) $data['booking_slot_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $slotBelongsToPooja = $slot->templePoojaSchedule()
                ->where('pooja_id', $pooja->id)
                ->where('status', 'active')
                ->exists();

            if (!$slotBelongsToPooja) {
                throw new \DomainException('The selected time slot does not belong to this pooja.');
            }

            // Slot dates and times are Indian time; the app clock runs in UTC.
            $nowLocal = \Carbon\Carbon::now(BookingAvailabilityService::TIMEZONE);
            $slotStart = \Carbon\Carbon::parse(
                $slot->slot_date->toDateString() . ' ' . $slot->start_time,
                BookingAvailabilityService::TIMEZONE
            );

            if ($slot->slot_date->toDateString() < $nowLocal->toDateString()) {
                throw new \DomainException('The selected booking date has already passed. Please choose another date.');
            }

            if ($slotStart->lessThanOrEqualTo($nowLocal)) {
                throw new \DomainException('The selected time has already passed. Please choose a future slot.');
            }

            $this->availability->assertAvailable($slot);

            $picked = $priestId ? $this->priests->free($pooja, $slot->slot_date->toDateString(), (string) $slot->start_time, (string) $slot->end_time,
                null, $customerProfile->id, [$priestId])->first() : null;
            if ($priestId && ! $picked) {
                throw new \DomainException('The priest you chose is no longer free at this time. Please choose another priest, or let us choose one for you.');
            }

            $address = $this->resolveAddress($userId, $data);
            $extraRows = $this->resolveExtras($pooja->id, $data['extras'] ?? [], $currency->id);

            $regularAmount = (float) $pricing->amount;
            $packageDiscount = min($regularAmount, (float) $pricing->discount_amount);
            $poojaAmount = round($regularAmount, 2);
            $discountedPoojaAmount = round(max(0, $poojaAmount - $packageDiscount), 2);
            $extrasAmount = round((float) collect($extraRows)->sum('total_price'), 2);
            $taxableAmount = round($discountedPoojaAmount + $extrasAmount, 2);

            $taxes = Tax::query()
                ->where('is_active', true)
                ->whereHas('modules', function ($query) {
                    $query->where('module', 'poojas')
                        ->where('is_enabled', true);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'percentage']);

            $taxAmount = 0;
            $taxDetails = [];
            foreach ($taxes as $tax) {
                $amount = round($taxableAmount * (float) $tax->percentage / 100, 2);
                $taxAmount += $amount;
                $taxDetails[] = [
                    'tax_id' => $tax->id,
                    'name' => $tax->name,
                    'code' => $tax->code,
                    'percentage' => (float) $tax->percentage,
                    'amount' => $amount,
                ];
            }

            $taxAmount = round($taxAmount, 2);
            $totalAmount = round($taxableAmount + $taxAmount, 2);

            $schedule = $slot->templePoojaSchedule;

            $booking = Booking::query()->create([
                'customer_profile_id' => $customerProfile->id,
                'temple_pooja_id' => null,
                'pooja_id' => $pooja->id,
                'pooja_pricing_id' => $pricing->id,
                'package_name' => \App\Models\PoojaPricing::titleFor($pricing->pricing_type),
                'package_description' => $pricing->description,
                'package_includes_samagri' => (bool) $pricing->includes_samagri,
                'booking_slot_id' => $slot->id,
                'currency_id' => $currency->id,
                'booking_id' => $this->uniqueBookingId(),
                'reference_id' => $this->uniqueReferenceId(),
                'service_mode' => ServiceMode::forNewBooking(),
                'status' => 'pending_payment',
                'booking_date' => $slot->slot_date,
                'devotee_name' => trim((string) ($data['devotee_name'] ?? '')),
                'devotee_phone' => trim((string) ($data['devotee_phone'] ?? '')),
                'devotee_email' => strtolower(trim((string) ($data['devotee_email'] ?? ''))),
                'devotee_dob' => $data['devotee_dob'] ?? null,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
                'timezone' => $schedule?->timezone,
                'pooja_amount' => $poojaAmount,
                'extras_amount' => $extrasAmount,
                'discount_amount' => $packageDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'customer_notes' => $data['customer_notes'] ?? null,
            ] + (Booking::supportsTaxDetails() ? ['tax_details' => $taxDetails] : [])
              + (Booking::supportsDuration() ? ['duration_minutes' => $picked ? PriestPoojas::minutes($pooja, $picked) : null] : []));

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => 'pending_payment',
                'changed_by_user_id' => $userId,
                'remarks' => 'Booking created and awaiting payment.',
                'changed_at' => now(),
            ]);

            BookingSlotLock::query()->create([
                'booking_slot_id' => $slot->id,
                'booking_id' => $booking->id,
                'user_id' => $userId,
                'lock_token' => Str::uuid()->toString(),
                'locked_at' => now(),
                'expires_at' => now()->addMinutes(20),
            ]);

            if ($priestId) {
                BookingAssignment::query()->create([
                    'booking_id' => $booking->id,
                    'pujari_profile_id' => $priestId,
                    'status' => BookingAssignment::REQUESTED,
                    'is_primary' => true,
                ]);
            }

            foreach ($extraRows as $extra) {
                BookingExtra::query()->create([
                    'booking_id' => $booking->id,
                    'pooja_extra_id' => $extra['pooja_extra_id'],
                    'pooja_extra_option_id' => $extra['pooja_extra_option_id'],
                    'name' => $extra['name'],
                    'code' => $extra['code'],
                    'quantity' => $extra['quantity'],
                    'unit_price' => $extra['unit_price'],
                    'total_price' => $extra['total_price'],
                ]);
            }

            $this->createSankalpam($booking, $userId, $data['sankalpam'] ?? []);
            $this->createBookingAddress($booking, $address);

            return $booking->fresh(['statusHistories', 'sankalpam', 'extras', 'address', 'assignments']);
        });
    }

    private function resolveCurrency(): Currency
    {
        $currency = Currency::query()
            ->where('code', 'INR')
            ->where('is_active', true)
            ->first();

        if (!$currency) {
            throw new \DomainException('INR currency is not active or configured.');
        }

        return $currency;
    }

    private function resolveExtras(int $poojaId, array $extras, int $currencyId): array
    {
        $rows = [];
        foreach ($extras as $extra) {
            $option = PoojaExtraOption::query()
                ->with('extra')
                ->whereKey((int) $extra['pooja_extra_option_id'])
                ->where('is_active', true)
                ->whereHas('extra', fn ($query) => $query->where('pooja_id', $poojaId)->where('is_active', true))
                ->first();

            if (! $option) {
                // The add-on was hidden or removed in admin after the page was opened.
                throw new \DomainException('One of the add-ons you picked is no longer offered. Please review your add-ons and try again.');
            }

            if ($option->currency_id !== null && (int) $option->currency_id !== $currencyId) {
                throw new \DomainException("Extra '{$option->name}' is not priced in the selected currency.");
            }

            $quantity = max(1, (int) ($extra['quantity'] ?? 1));
            $unitPrice = (float) $option->price;

            $rows[] = [
                'pooja_extra_id' => $option->pooja_extra_id,
                'pooja_extra_option_id' => $option->id,
                'name' => $option->name,
                'code' => $option->code,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => $unitPrice * $quantity,
            ];
        }

        return $rows;
    }

    private function resolveAddress(int $userId, array $data): ?array
    {
        if (!empty($data['address_id'])) {
            $address = Address::query()->where('user_id', $userId)->whereKey((int) $data['address_id'])->firstOrFail();
            return [
                'recipient_name' => $address->recipient_name ?? $address->name ?? '',
                'phone' => $address->phone ?? null,
                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,
                'landmark' => $address->landmark,
                'city' => $address->city?->name ?? $address->city,
                'state' => $address->state?->name ?? $address->state,
                'country' => $address->country?->name ?? $address->country,
                'postal_code' => $address->postal_code,
                'latitude' => $address->latitude,
                'longitude' => $address->longitude,
            ];
        }

        $raw = $data['address'] ?? [];
        if (!$raw) {
            return null;
        }

        foreach (['recipient_name', 'address_line_1', 'city', 'state', 'country', 'postal_code'] as $required) {
            if (empty($raw[$required])) {
                throw new \DomainException('Please provide all required booking address fields.');
            }
        }

        return $raw;
    }

    private function createBookingAddress(Booking $booking, ?array $address): void
    {
        if (!$address) {
            return;
        }

        BookingAddress::query()->create(array_merge($address, ['booking_id' => $booking->id]));
    }

    private function createSankalpam(Booking $booking, int $userId, array $data): void
    {
        if (!$data) {
            return;
        }

        $members = $data['members'] ?? [];
        $familyIds = collect($members)->pluck('family_member_id')->filter()->map(fn ($id) => (int) $id)->unique();

        if ($familyIds->isNotEmpty()) {
            $allowed = FamilyMember::query()
                ->where('customer_profile_id', $booking->customer_profile_id)
                ->whereIn('id', $familyIds)
                ->pluck('id');

            if ($allowed->count() !== $familyIds->count()) {
                throw new \DomainException('One or more selected family members do not belong to your profile.');
            }
        }

        $sankalpam = BookingSankalpam::query()->create([
            'booking_id' => $booking->id,
            'language_id' => $data['language_id'] ?? null,
            'purpose_type' => $data['purpose_type'] ?? null,
            'purpose_details' => $data['purpose_details'] ?? null,
            'gotram' => $data['gotram'] ?? null,
            'nakshatram' => $data['nakshatram'] ?? null,
            'special_instructions' => $data['special_instructions'] ?? null,
            'sankalpam_text' => $data['sankalpam_text'] ?? null,
            'generated_text' => $data['generated_text'] ?? null,
        ]);

        foreach (array_values($members) as $index => $member) {
            BookingSankalpamMember::query()->create([
                'booking_sankalpam_id' => $sankalpam->id,
                'family_member_id' => $member['family_member_id'] ?? null,
                'name' => $member['name'],
                'relationship' => $member['relationship'] ?? null,
                'sort_order' => $index,
            ]);
        }
    }

    private function uniqueBookingId(): string
    {
        do {
            $id = 'PNB-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
        } while (Booking::query()->where('booking_id', $id)->exists());

        return $id;
    }

    private function uniqueReferenceId(): string
    {
        do {
            $id = 'PNR-' . strtoupper(Str::random(10));
        } while (Booking::query()->where('reference_id', $id)->exists());

        return $id;
    }
}
