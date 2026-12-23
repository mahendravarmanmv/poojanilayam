<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Pooja;
use App\Models\User;
use App\Services\Email\TransactionalEmails;
use App\Services\Priests\PriestPhoto;
use App\Services\Priests\PriestRegistrar;
use App\Support\SupportContact;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Priests register themselves at /join-as-priest; the team approves them in the admin panel. */
class PriestRegistrationController extends Controller
{
    public const MAX_SERVICES = 10;

    /** Own error bag, so the newsletter form in the footer never shows this form's email error. */
    private const ERROR_BAG = 'priest';

    /** Minutes => label */
    public const DURATIONS = [
        30 => '30 minutes', 45 => '45 minutes', 60 => '1 hour', 90 => '1½ hours', 120 => '2 hours', 150 => '2½ hours',
        180 => '3 hours', 240 => '4 hours', 300 => '5 hours', 360 => '6 hours', 480 => '8 hours',
    ];

    public const SPECIALIZATIONS = [
        'Vedic Poojas', 'Homam', 'Satyanarayana Vratham', 'Griha Pravesham', 'Marriage Ceremonies',
        'Namakarana', 'Rudrabhishekam', 'Vedic Chanting', 'Daily Pooja', 'Shraddha and Pitru Karma',
    ];

    public function create(): View
    {
        return view('frontend.priests.join', [
            'languages' => Language::query()->orderBy('name')->get(['id', 'name']),
            'poojaNames' => Pooja::query()->where('is_active', true)->where('status', 'active')->orderBy('name')->limit(100)->pluck('name'),
            'specializations' => self::SPECIALIZATIONS,
            'durations' => self::DURATIONS,
            'maxServices' => self::MAX_SERVICES,
            'support' => SupportContact::details(),
            'registeredName' => session('priest_registered'),
        ]);
    }

    public function store(Request $request, PriestRegistrar $registrar): RedirectResponse
    {
        // Hidden "website" field: people never see it, spam bots fill it in. Pretend it worked.
        if (filled($request->input('website'))) {
            return $this->thankYou('');
        }

        $this->tidy($request);

        $data = $request->validateWithBag(self::ERROR_BAG, [
            'name' => ['required', 'string', 'min:3', 'max:150', 'not_regex:/https?:|www\.|[<>]/i'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['required', 'email', 'max:191'],
            'location' => ['required', 'string', 'max:150'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:min_width=150,min_height=150,max_width=6000,max_height=6000'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:70'],
            'specialization' => ['required', 'string', 'max:150'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['integer', Rule::exists('languages', 'id')],
            'bio' => ['nullable', 'string', 'max:1000'],
            'services' => ['required', 'array', 'min:1', 'max:' . self::MAX_SERVICES],
            'services.*.name' => ['required', 'string', 'max:150', 'distinct:ignore_case'],
            'services.*.price' => ['required', 'integer', 'min:1', 'max:999999'],
            'services.*.duration' => ['required', 'integer', Rule::in(array_keys(self::DURATIONS))],
            'consent' => ['accepted'],
        ], [
            'name.*' => 'Please enter your full name.',
            'mobile.*' => 'Please enter a valid 10-digit mobile number.',
            'email.*' => 'Please enter a valid email address.',
            'location.*' => 'Please enter your city or area.',
            'photo.max' => 'Please choose a photo smaller than 5 MB.',
            'photo.dimensions' => 'Please choose a clear photo, at least 150 pixels wide and not larger than 6000 pixels.',
            'photo.*' => 'Please choose a JPG, PNG or WebP photo.',
            'experience_years.*' => 'Please enter your years of experience (0 to 70).',
            'specialization.*' => 'Please enter your main specialization.',
            'languages.*' => 'Please choose at least one language.',
            'bio.max' => 'Please keep this under 1000 characters.',
            'services.required' => 'Please add at least one pooja.',
            'services.max' => 'You can add up to ' . self::MAX_SERVICES . ' poojas now, and more later.',
            'services.*.name.distinct' => 'This pooja is already in your list.',
            'services.*.name.*' => 'Please enter the pooja name.',
            'services.*.price.*' => 'Please enter your price in whole rupees.',
            'services.*.duration.*' => 'Please choose how long it takes.',
            'consent.accepted' => 'Please agree before you submit.',
        ]);

        $this->assertNew($data['mobile'], $data['email']);

        $photo = null;
        if ($request->hasFile('photo')) {
            $photo = PriestPhoto::store($request->file('photo'));
            if ($photo === null) {
                $this->fail(['photo' => 'We could not read this photo. Please choose another one, or continue without it.']);
            }
        }

        try {
            $priest = $registrar->register($data, $photo);
        } catch (\Throwable $e) {
            PriestPhoto::delete($photo);

            // The same form sent twice at the same moment.
            if ($e instanceof UniqueConstraintViolationException) {
                $this->fail(['mobile' => $this->alreadyRegistered('mobile number or email')]);
            }

            throw $e;
        }

        // Email to the priest and an alert to the team (failures are logged, never shown).
        TransactionalEmails::priestRegistered($priest);

        return $this->thankYou($data['name']);
    }

    /** Cleans what people type: spaces, "+91" or a leading 0 in the number, and service rows left empty. */
    private function tidy(Request $request): void
    {
        $text = fn ($value) => is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : $value;

        $mobile = $request->input('mobile');
        if (is_string($mobile)) {
            $mobile = preg_replace('/\D/', '', $mobile);
            $mobile = strlen($mobile) > 10 ? preg_replace('/^(0|91|0091)(?=[6-9]\d{9}$)/', '', $mobile) : $mobile;
        }

        $email = $request->input('email');
        $services = $request->input('services');

        $request->merge([
            'name' => $text($request->input('name')),
            'location' => $text($request->input('location')),
            'specialization' => $text($request->input('specialization')),
            'mobile' => $mobile,
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
            'services' => is_array($services)
                ? collect($services)
                    ->filter(fn ($row) => is_array($row) && (filled($row['name'] ?? null) || filled($row['price'] ?? null)))
                    ->map(fn ($row) => ['name' => $text($row['name'] ?? null), 'price' => $row['price'] ?? null, 'duration' => $row['duration'] ?? null])
                    ->values()->all()
                : $services,
        ]);
    }

    /** The number may be saved with +91 when the admin typed it, so look for each spelling. */
    private function assertNew(string $mobile, string $email): void
    {
        $errors = [];

        if (User::withTrashed()->whereIn('mobile', [$mobile, '+91' . $mobile, '+91 ' . $mobile, '+91-' . $mobile, '91' . $mobile, '0' . $mobile])->exists()) {
            $errors['mobile'] = $this->alreadyRegistered('mobile number');
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            $errors['email'] = $this->alreadyRegistered('email');
        }

        if ($errors) {
            $this->fail($errors);
        }
    }

    private function alreadyRegistered(string $what): string
    {
        return "This {$what} is already registered with Pooja Go. Please use another one, or call us on " . SupportContact::details()['phone'] . '.';
    }

    /** @param  array<string, string>  $errors */
    private function fail(array $errors): never
    {
        throw ValidationException::withMessages($errors)->errorBag(self::ERROR_BAG);
    }

    private function thankYou(string $name): RedirectResponse
    {
        return redirect()->to(route('priest.join') . '#join-form')->with('priest_registered', $name !== '' ? $name : 'Pandit ji');
    }
}
