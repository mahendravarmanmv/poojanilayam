<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Country;
use App\Models\CustomerProfile;
use App\Models\Booking;
use App\Models\DigitalPooja;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Language;
use App\Models\State;
use App\Models\City;
use App\Models\Timezone;
use App\Services\Account\CustomerAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function index(CustomerAccount $account): View
    {
        $orders = $account->ordersQuery();
        $donations = $account->donationsQuery()->whereIn('status', ['successful', 'success', 'paid', 'completed']);
        $upcoming = $account->upcomingBookings();

        return view('frontend.account.dashboard', [
            'upcoming' => $upcoming->take(3)->values(),
            'nextBooking' => $upcoming->first(),
            'awaitingPayment' => $account->bookings()->where('bucket', 'unpaid')->values(),
            'recentOrders' => (clone $orders)
                ->with(['items.product.images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
                ->latest('id')->limit(3)->get(),
            'recentDonations' => $account->donationsQuery()->with('donationType:id,name')->latest('id')->limit(3)->get(),
            'stats' => [
                'upcoming' => $upcoming->count(),
                'bookings' => $account->bookings()->count(),
                'activeOrders' => (clone $orders)->whereRaw("LOWER(COALESCE(NULLIF(fulfillment_status, ''), status, 'pending')) NOT IN ('delivered', 'completed', 'cancelled', 'canceled', 'returned', 'refunded')")->count(),
                'orders' => (clone $orders)->count(),
                'donated' => (float) (clone $donations)->sum('amount'),
                'donations' => (clone $donations)->count(),
                'wishlist' => $account->wishlistCount(),
            ],
            'completion' => $account->profileCompletion(),
        ]);
    }

    public function profile(CustomerAccount $account): View
    {
        $user = $account->user()->loadMissing(['profile.preferredLanguage', 'customerProfile']);

        return view('frontend.account.profile.show', [
            'user' => $user,
            'profile' => $user->profile,
            'defaultAddress' => $user->addresses()->with(['city', 'state'])->orderByDesc('is_default')->latest('id')->first(),
            'addressCount' => $user->addresses()->count(),
            'completion' => $account->profileCompletion(),
            'familyCount' => $user->customerProfile ? $user->customerProfile->familyMembers()->count() : 0,
        ]);
    }

    public function editProfile(Request $request): View
    {
        $user = $request->user()->loadMissing(['profile', 'customerProfile']);

        $notificationPreferences = DB::table('notification_preferences')
            ->where('user_id', $user->id)
            ->get()
            ->mapWithKeys(function ($preference) {
                $enabled = (bool) ($preference->email_enabled || $preference->sms_enabled || $preference->whatsapp_enabled || $preference->push_enabled);
                $type = strtolower((string) $preference->notification_type);

                if (str_contains($type, 'booking')) {
                    return ['booking' => $enabled];
                }
                if (str_contains($type, 'order')) {
                    return ['order' => $enabled];
                }
                if (str_contains($type, 'offer') || str_contains($type, 'promo')) {
                    return ['offers' => $enabled];
                }

                return [];
            })
            ->all();

        return view('frontend.account.profile.edit', [
            'user' => $user,
            'profile' => $user->profile,
            'customerProfile' => $user->customerProfile,
            'notificationPreferences' => $notificationPreferences,
            'languages' => Language::where('is_active', true)->orderBy('name')->get(),
            'timezones' => Timezone::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'display_name' => ['nullable', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'preferred_language_id' => ['required', 'integer', 'exists:languages,id'],
            'timezone_id' => ['nullable', 'integer', 'exists:timezones,id'],
            'email' => ['required', 'email:rfc', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'mobile' => ['required', 'regex:/^[0-9]{10}$/', \Illuminate\Validation\Rule::unique('users', 'mobile')->ignore($user->id)],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_photo' => ['nullable', 'boolean'],
            'booking_notifications' => ['nullable', 'boolean'],
            'order_notifications' => ['nullable', 'boolean'],
            'offer_notifications' => ['nullable', 'boolean'],
        ], [
            'mobile.regex' => 'Please enter a valid 10-digit mobile number.',
            'profile_photo.max' => 'The profile photo must not exceed 2 MB.',
        ]);

        $firstName = trim($validated['first_name']);
        $lastName = trim($validated['last_name'] ?? '');
        $displayName = trim($validated['display_name'] ?? '') ?: trim($firstName . ' ' . $lastName);
        $profile = $user->profile()->firstOrNew([]);
        $oldPhoto = $profile->profile_photo;
        $newPhotoPath = null;

        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $removePhoto = $request->boolean('remove_profile_photo') && ! $request->hasFile('profile_photo');

        try {
            DB::transaction(function () use ($user, $profile, $validated, $firstName, $lastName, $displayName, $newPhotoPath, $removePhoto): void {
                $profile->first_name = $firstName;
                $profile->last_name = $lastName !== '' ? $lastName : null;
                $profile->display_name = $displayName;
                $profile->date_of_birth = $validated['date_of_birth'] ?? null;
                $profile->gender = $validated['gender'] ?? null;
                $profile->preferred_language_id = $validated['preferred_language_id'];
                $profile->timezone_id = $validated['timezone_id'] ?? null;

                if ($newPhotoPath !== null) {
                    $profile->profile_photo = $newPhotoPath;
                } elseif ($removePhoto) {
                    $profile->profile_photo = null;
                }

                $profile->user_id = $user->id;
                $profile->save();

                $user->name = $displayName;
                $newEmail = trim($validated['email']);
                if (mb_strtolower($newEmail) !== mb_strtolower((string) $user->email)) {
                    // A changed email is unverified until the devotee confirms it with a sign-in code.
                    $user->email_verified_at = null;
                }
                $user->email = $newEmail;
                $user->mobile = trim($validated['mobile']);
                $user->save();

                if ($user->customerProfile) {
                    $user->customerProfile->preferred_language_id = $validated['preferred_language_id'];
                    $user->customerProfile->save();
                }

                // The existing schema stores preferences as one row per notification type.
                $preferenceTypes = [
                    'booking' => (bool) ($validated['booking_notifications'] ?? false),
                    'order' => (bool) ($validated['order_notifications'] ?? false),
                    'offers' => (bool) ($validated['offer_notifications'] ?? false),
                ];

                foreach ($preferenceTypes as $type => $enabled) {
                    $existingPreference = DB::table('notification_preferences')
                        ->where('user_id', $user->id)
                        ->where('notification_type', $type)
                        ->exists();

                    $preferenceValues = [
                        'email_enabled' => $enabled,
                        'sms_enabled' => $enabled,
                        'whatsapp_enabled' => $enabled,
                        'push_enabled' => $enabled,
                        'updated_at' => now(),
                    ];

                    if (! $existingPreference) {
                        $preferenceValues['created_at'] = now();
                    }

                    DB::table('notification_preferences')->updateOrInsert(
                        ['user_id' => $user->id, 'notification_type' => $type],
                        $preferenceValues
                    );
                }
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath !== null) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($newPhotoPath);
            }
            throw $exception;
        }

        if (($newPhotoPath !== null || $removePhoto) && $oldPhoto && $oldPhoto !== $newPhotoPath) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()
            ->route('dashboard.profile')
            ->with('success', 'Profile updated successfully.');
    }

    /** The signed-in devotee's own photo. Its address changes with every new photo, so the browser may keep it. */
    public function photo(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $path = (string) $request->user()->profile?->profile_photo;
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        abort_unless(str_starts_with($path, 'profile-photos/') && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    // ------------------------------------------------------------------
    // Address book
    // ------------------------------------------------------------------

    private const ADDRESS_TYPES = ['home' => 'Home', 'office' => 'Office', 'other' => 'Other'];

    public function addresses(Request $request): View
    {
        return view('frontend.account.addresses.index', [
            'addresses' => $request->user()->addresses()
                ->with(['city:id,name', 'state:id,name', 'country:id,name'])
                ->orderByDesc('is_default')
                ->latest('id')
                ->get(),
            'addressTypes' => self::ADDRESS_TYPES,
        ]);
    }

    public function createAddress(Request $request): View
    {
        return $this->addressForm($request, new Address([
            'address_type' => 'home',
            'name' => $request->user()->name,
            'phone' => $request->user()->mobile,
            'country_id' => Country::query()->where('is_active', true)->orderBy('name')->value('id'),
        ]));
    }

    /** Active cities of one state, for the address form. */
    public function cities(Request $request)
    {
        $validated = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
        ]);

        return response()->json(
            City::query()
                ->where('state_id', $validated['state_id'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
        );
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->addressRules(), $this->addressMessages());

        if ($error = $this->addressPlaceError($validated)) {
            return back()->withErrors($error)->withInput();
        }

        $user = $request->user();

        DB::transaction(function () use ($user, $validated): void {
            $makeDefault = (bool) ($validated['is_default'] ?? false) || ! $user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $validated['is_default'] = $makeDefault;
            $user->addresses()->create($validated);
        });

        return redirect()
            ->route('dashboard.addresses')
            ->with('success', 'Address added successfully.');
    }

    public function editAddress(Request $request, Address $address): View
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        return $this->addressForm($request, $address);
    }

    public function updateAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $validated = $request->validate($this->addressRules(), $this->addressMessages());

        if ($error = $this->addressPlaceError($validated)) {
            return back()->withErrors($error)->withInput();
        }

        DB::transaction(function () use ($request, $address, $validated): void {
            // The default stays the default unless another address is made default.
            $makeDefault = (bool) ($validated['is_default'] ?? false) || $address->is_default;

            if ($makeDefault) {
                $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $validated['is_default'] = $makeDefault;
            $address->update($validated);
        });

        return redirect()
            ->route('dashboard.addresses')
            ->with('success', 'Address updated successfully.');
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest('id')->first()?->update(['is_default' => true]);
        }

        return redirect()
            ->route('dashboard.addresses')
            ->with('success', 'Address removed successfully.');
    }

    public function makeDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $address): void {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return redirect()
            ->route('dashboard.addresses')
            ->with('success', 'Default address updated successfully.');
    }

    private function addressForm(Request $request, Address $address): View
    {
        $stateId = (int) old('state_id', $address->state_id);

        return view('frontend.account.addresses.form', [
            'address' => $address,
            'addressTypes' => self::ADDRESS_TYPES,
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'states' => State::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'country_id']),
            'cities' => $stateId
                ? City::query()->where('state_id', $stateId)->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'isDefaultOnly' => ! $request->user()->addresses()->where('id', '!=', $address->id ?? 0)->exists(),
        ]);
    }

    private function addressRules(): array
    {
        return [
            'address_type' => ['required', 'string', 'in:' . implode(',', array_keys(self::ADDRESS_TYPES))],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'postal_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\- ]{3,10}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    private function addressMessages(): array
    {
        return [
            'name.required' => 'Please enter the name of the person at this address.',
            'phone.required' => 'Please enter a contact number.',
            'phone.regex' => 'Please enter a valid phone number.',
            'address_line_1.required' => 'Please enter the house number and street.',
            'state_id.required' => 'Please choose a state.',
            'city_id.required' => 'Please choose a city.',
            'postal_code.required' => 'Please enter the pincode.',
            'postal_code.regex' => 'Please enter a valid pincode.',
        ];
    }

    /** The state must be in the country and the city in the state, all active. */
    private function addressPlaceError(array $validated): ?array
    {
        $country = Country::query()->whereKey($validated['country_id'])->where('is_active', true)->first();
        if (! $country) {
            return ['country_id' => 'The selected country is not available.'];
        }

        $state = State::query()->whereKey($validated['state_id'])->where('country_id', $country->id)->where('is_active', true)->first();
        if (! $state) {
            return ['state_id' => 'The selected state does not belong to the selected country.'];
        }

        $city = City::query()->whereKey($validated['city_id'])->where('state_id', $state->id)->where('is_active', true)->exists();
        if (! $city) {
            return ['city_id' => 'The selected city does not belong to the selected state.'];
        }

        return null;
    }
}