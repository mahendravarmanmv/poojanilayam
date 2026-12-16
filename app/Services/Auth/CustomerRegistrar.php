<?php

namespace App\Services\Auth;

use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Str;

/**
 * Creates a new customer (devotee) account: the user row, its profile, its customer profile and the customer role.
 * Shared by email/mobile registration and "Continue with Google". Call it inside a DB transaction.
 */
class CustomerRegistrar
{
    /**
     * @param  array{name: string, email?: ?string, mobile?: ?string, password: string}  $attributes
     */
    public function create(array $attributes): User
    {
        $user = User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'] ?? null,
            'mobile' => $attributes['mobile'] ?? null,
            'password' => $attributes['password'],
            'status' => 'active',
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'display_name' => $user->name,
        ]);

        CustomerProfile::create([
            'user_id' => $user->id,
            'customer_number' => $this->customerNumber(),
            'profile_status' => 'incomplete',
            'is_booking_eligible' => false,
        ]);

        $customerRole = Role::firstOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer (Devotee)', 'is_active' => true]
        );

        if (!$customerRole->is_active) {
            throw new \RuntimeException('The customer role exists but is inactive. Please check the role configuration.');
        }

        $user->roles()->syncWithoutDetaching([$customerRole->id]);

        return $user;
    }

    private function customerNumber(): string
    {
        do {
            $number = 'CUS-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (CustomerProfile::where('customer_number', $number)->exists());

        return $number;
    }
}
