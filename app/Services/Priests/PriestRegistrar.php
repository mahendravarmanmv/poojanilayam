<?php

namespace App\Services\Priests;

use App\Models\PujariProfile;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a priest from the public registration page (/join-as-priest).
 *
 * The priest is saved as "pending" and not active, so every public page keeps them hidden until
 * the team approves them in the admin panel (Manage Priests), which reads the same tables.
 */
class PriestRegistrar
{
    /** profile_status of a registration the team has not decided on yet. */
    public const SUBMITTED = 'submitted';

    /**
     * @param  array{name: string, mobile: string, email: string, location: string, experience_years: int|string,
     *     specialization: string, languages: array<int, int|string>, bio?: ?string,
     *     services: array<int, array{name: string, price: int|string, duration: int|string}>}  $data
     */
    public function register(array $data, ?string $photoPath = null): PujariProfile
    {
        return DB::transaction(function () use ($data, $photoPath) {
            // No password is asked for: a random one keeps the account closed until priest logins exist.
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'password' => Str::random(40),
                'status' => 'active',
            ]);

            $names = explode(' ', $data['name'], 2);
            UserProfile::create([
                'user_id' => $user->id,
                'first_name' => Str::limit($names[0], 100, ''),
                'last_name' => Str::limit($names[1] ?? '', 100, ''),
                'display_name' => $data['name'],
                'profile_photo' => $photoPath,
            ]);

            $priest = new PujariProfile([
                'user_id' => $user->id,
                'pujari_number' => $this->number(),
                'display_name' => $data['name'],
                'experience_years' => (int) $data['experience_years'],
                'bio' => $data['bio'] ?? null,
                'profile_status' => self::SUBMITTED,
                'verification_status' => 'pending',
                'is_active' => false,
            ]);
            $priest->location = $data['location'];
            $priest->save();

            $priest->experiences()->create([
                'title' => $data['specialization'],
                'experience_years' => (int) $data['experience_years'],
            ]);

            foreach (array_unique(array_map('intval', $data['languages'])) as $languageId) {
                $priest->languages()->create(['language_id' => $languageId]);
            }

            foreach (array_values($data['services']) as $order => $service) {
                $priest->services()->create([
                    'service_name' => $service['name'],
                    'price' => $service['price'],
                    'duration_minutes' => (int) $service['duration'],
                    'is_active' => true,
                    'sort_order' => $order,
                ]);
            }

            $priest->verifications()->create(['status' => 'pending', 'submitted_at' => now()]);

            return $priest;
        });
    }

    private function number(): string
    {
        do {
            $number = 'PUJ-' . Str::upper(Str::random(6));
        } while (PujariProfile::withTrashed()->where('pujari_number', $number)->exists());

        return $number;
    }
}
