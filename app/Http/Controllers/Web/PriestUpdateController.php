<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\PriestUpdate;
use App\Models\PujariProfile;
use App\Models\PujariServicePackage;
use App\Services\Email\TransactionalEmails;
use App\Services\Priests\PriestEditableDetails;
use App\Services\Priests\PriestPhoto;
use App\Services\Priests\PriestPoojas;
use App\Services\Priests\PriestProfilePage;
use App\Services\Priests\PriestSlotService;
use App\Support\SupportContact;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The private link (/priest-update/...) a registered priest gets from the team to add or correct details.
 *
 * The priest first confirms the registered mobile number. Name, mobile number and email are shown but never
 * read from the form: only the team changes them. Everything else waits for the team in the admin, so the
 * website never shows anything the team has not accepted.
 */
class PriestUpdateController extends Controller
{
    private const ERROR_BAG = 'priest';

    private const SESSION_KEY = 'priest_update';

    /** Sunday is 0, as in pujari_availabilities. */
    private const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];

    public function show(Request $request, string $token): Response
    {
        $update = PriestUpdate::findByToken($token);

        if (!$update) {
            return $this->page(['state' => 'closed'], 404);
        }

        if (!$this->confirmed($request, $update)) {
            return $this->page(['state' => 'confirm', 'token' => $token]);
        }

        $priest = $update->priest;
        $current = PriestEditableDetails::current($priest);
        $values = PriestEditableDetails::withSent($current, $update->details ?? []);
        $mobile = (string) $priest->user?->mobile;

        return $this->page([
            'state' => 'form',
            'token' => $token,
            'seen' => $this->fingerprint($current),
            'locked' => array_filter([
                ['bi-person', 'Full name', $priest->display_name],
                ['bi-telephone', 'Mobile number', Str::mask($mobile, '•', 0, -4)],
                ['bi-envelope', 'Email', $priest->user?->email ? Str::mask($priest->user->email, '•', 2, max(0, strpos($priest->user->email, '@') - 2)) : ''],
            ], fn ($row) => filled($row[2])),
            'name' => $priest->display_name,
            'values' => $values,
            'missing' => $missing = PriestUpdate::missing($priest),
            'stillMissing' => array_diff($missing, array_keys($update->details ?? [])),
            'photo' => PriestProfilePage::imageUrl($update->details['photo'] ?? $priest->user?->profile?->profile_photo),
            'photoWaiting' => isset($update->details['photo']),
            'waiting' => array_values(array_intersect_key(PriestUpdate::DETAILS, $update->details ?? [])),
            'hours' => PriestProfilePage::groupHours((new PriestSlotService)->weeklyHours($priest)),
            'expires' => $update->expires_at->copy()->timezone(PriestSlotService::TIMEZONE),
            'languages' => Language::query()->orderBy('name')->get(['id', 'name']),
            'choices' => PriestPoojas::choices(),
            'requests' => $this->requests($priest),
            'minServices' => $current['services'] ? 1 : 0,
            'specializations' => PriestRegistrationController::SPECIALIZATIONS,
            'durations' => $this->durations($values['services']),
            'maxServices' => $this->maxServices($current),
            'days' => self::DAYS,
            'times' => $this->times($values['times']),
        ]);
    }

    /** The registered mobile number opens the page, so a forwarded link alone shows nothing. */
    public function confirm(Request $request, string $token): RedirectResponse
    {
        $back = redirect()->route('priest.update', $token);
        $update = PriestUpdate::findByToken($token);

        // Counted before comparing, so many tries at the same moment cannot get past the limit.
        if (!$update || !PriestUpdate::query()->whereKey($update->id)->where('attempts', '<', PriestUpdate::MAX_ATTEMPTS)->increment('attempts')) {
            return $back;
        }

        $digits = fn ($value) => is_string($value) ? substr(preg_replace('/\D/', '', $value), -10) : '';
        $registered = $digits($update->priest->user?->mobile);

        if (strlen($registered) !== 10 || !hash_equals($registered, $digits($request->input('mobile')))) {
            return $back->withErrors(['mobile' => 'This is not the mobile number you registered with. Please check it and try again.'], self::ERROR_BAG);
        }

        PriestUpdate::query()->whereKey($update->id)->update(['attempts' => 0, 'opened_at' => $update->opened_at ?? now()]);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $update->token_hash);

        return $back;
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $back = redirect()->to(route('priest.update', $token) . '#join-form');
        $update = PriestUpdate::findByToken($token);

        if (!$update || !$this->confirmed($request, $update)) {
            return $back;
        }

        $current = PriestEditableDetails::current($update->priest);
        if ($this->fingerprint($current) !== $request->input('seen')) {
            return $back->with('priest_update_result', 'refreshed');
        }

        $sent = $this->validated($request, $update->priest, $current, $back->getTargetUrl());

        $photo = null;
        if ($request->hasFile('photo')) {
            $photo = PriestPhoto::store($request->file('photo'))
                ?? $this->fail(['photo' => 'We could not read this photo. Please choose another one, or continue without it.'], $back->getTargetUrl());
        }

        $unused = null;
        try {
            $result = DB::transaction(function () use ($request, $update, $sent, $photo, &$unused) {
                $unused = $photo;
                $row = PriestUpdate::query()->whereKey($update->id)->lockForUpdate()->first();

                // The team cancelled the link, or sent a new one, while this page was open.
                if (!$row || !$row->linkWorks() || $row->token_hash !== $update->token_hash) {
                    return 'closed';
                }

                // The team saved something meanwhile: never offer the old value back to them as a change.
                $current = PriestEditableDetails::current($row->priest()->firstOrFail());
                if ($this->fingerprint($current) !== $request->input('seen')) {
                    return 'refreshed';
                }

                $earlier = $row->details['photo'] ?? null;
                $chosen = $photo ?? ($request->boolean('remove_photo') ? null : $earlier);
                $unused = $earlier !== $chosen ? $earlier : null;
                // Poojas missing from the list are saved now, hidden, for the team to approve one by one.
                [$new, $listed] = collect($sent['services'])->partition(fn ($service) => ! empty($service['new']))->map(fn ($part) => $part->values()->all())->all();
                $changedRequests = $this->saveRequests($row->priest, $new, $sent['take_back']);
                $details = ($chosen ? ['photo' => $chosen] : []) + PriestEditableDetails::changes($current, ['services' => $listed] + $sent);

                if ($details == ($row->details ?? [])) {
                    if ($changedRequests) {
                        return $new ? 'sent' : 'removed';
                    }

                    return $details ? 'same' : 'nothing';
                }

                $row->update(['details' => $details ?: null, 'submitted_at' => $details ? now() : null]);

                return $details || $new ? 'sent' : 'removed';
            });
        } catch (\Throwable $e) {
            PriestPhoto::delete($photo);

            throw $e;
        }

        PriestPhoto::delete($unused);

        if ($result === 'sent') {
            $changed = array_keys($update->fresh()?->details ?? []);
            TransactionalEmails::priestEditedDetails($update->priest, array_filter($sent['services'], fn ($row) => ! empty($row['new'])) ? array_unique([...$changed, 'services']) : $changed);
        }

        return $result === 'closed' ? $back : $back->with('priest_update_result', $result);
    }

    /** The priest's poojas that wait for approval: [['id', 'name', 'packages' => ['Standard: ₹3,100', ...]], ...]. */
    private function requests(PujariProfile $priest): array
    {
        return $priest->services()->with(['packages', 'pooja'])->whereHas('pooja', fn ($pooja) => $pooja->whereIn('status', [PriestPoojas::PENDING, PriestPoojas::REJECTED]))->orderBy('id')->get()
            ->map(fn ($service) => [
                'id' => $service->id,
                'name' => $service->service_name,
                'rejected' => $service->pooja->status === PriestPoojas::REJECTED,
                'note' => (string) $service->pooja->review_note,
                'packages' => $service->packages->map(fn (PujariServicePackage $package) => $package->title . ': ' . PriestProfilePage::money($package->payable())
                    . ($package->includes_samagri ? ', samagri included' : ''))->all(),
            ])->all();
    }

    /** @return bool whether anything changed */
    private function saveRequests(PujariProfile $priest, array $new, array $takeBack): bool
    {
        $mine = array_intersect(array_column($this->requests($priest), 'id'), $takeBack);
        PriestPoojas::remove($priest, $mine);
        PriestPoojas::save($priest, array_map(fn ($row) => ['id' => null] + $row, $new));

        return $mine || $new;
    }

    private function confirmed(Request $request, PriestUpdate $update): bool
    {
        return hash_equals($update->token_hash, (string) $request->session()->get(self::SESSION_KEY));
    }

    /** Private page: never stored by browsers or the CDN, never in search results, address never sent to other sites. */
    private function page(array $data, int $status = 200): Response
    {
        return response()->view('frontend.priests.update', $data + ['support' => SupportContact::details()], $status, [
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'same-origin',
        ]);
    }

    private function fingerprint(array $current): string
    {
        return sha1((string) json_encode($current));
    }

    private function maxServices(array $current): int
    {
        return max(PriestRegistrationController::MAX_SERVICES, count($current['services']));
    }

    /** The usual choices, plus any other length the team already saved. */
    private function durations(array $services): array
    {
        $durations = PriestRegistrationController::DURATIONS;
        foreach ($services as $service) {
            $durations += [$service['duration'] => $service['duration'] . ' minutes'];
        }
        ksort($durations);

        return $durations;
    }

    /** Half-hour choices from 4 AM to 11 PM, plus the saved times: ['04:00' => '4:00 AM', ...]. */
    private function times(?array $saved): array
    {
        $values = array_merge(...($saved['windows'] ?? [[]]));
        for ($minutes = 240; $minutes <= 1380; $minutes += 30) {
            $values[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }
        $values = array_unique($values);
        sort($values);

        return array_combine($values, array_map(fn ($time) => Carbon::parse($time)->format('g:i A'), $values));
    }

    /** The checked values, in the same shape as PriestEditableDetails::current(). A saved detail cannot be emptied. */
    private function validated(Request $request, PujariProfile $priest, array $current, string $back): array
    {
        $text = fn ($value) => is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : $value;
        $request->merge([
            'location' => $text($request->input('location')),
            'specialization' => $text($request->input('specialization')),
            'bio' => is_string($request->input('bio')) ? PriestEditableDetails::lines($request->input('bio')) : $request->input('bio'),
            'services' => PriestPoojas::tidy($request->input('services')),
        ]);

        $need = fn (string $key) => blank($current[$key]) ? 'nullable' : 'required';
        $time = ['nullable', Rule::in(array_keys($this->times($current['times'])))];
        $plain = 'not_regex:/https?:|www\.|[<>]/i';

        $validator = validator($request->all(), [
            'photo' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:min_width=150,min_height=150,max_width=6000,max_height=6000'],
            'location' => [$need('location'), 'string', 'max:150', $plain],
            'experience_years' => [$need('experience_years'), 'integer', 'min:0', 'max:70'],
            'specialization' => [$need('specialization'), 'string', 'max:150', $plain],
            'languages' => [$need('languages'), 'array'],
            'languages.*' => ['integer', Rule::exists('languages', 'id')],
            'bio' => ['nullable', 'string', 'max:' . max(1000, mb_strlen($current['bio']))],
            'services' => [$need('services'), 'array', 'max:' . $this->maxServices($current)],
            'take_back' => ['nullable', 'array'],
            'take_back.*' => ['integer'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:0,6'],
            'from1' => $time, 'to1' => $time, 'from2' => $time, 'to2' => $time,
        ], [
            'photo.max' => 'Please choose a photo smaller than 5 MB.',
            'photo.dimensions' => 'Please choose a clear photo, at least 150 pixels wide and not larger than 6000 pixels.',
            'photo.*' => 'Please choose a JPG, PNG or WebP photo.',
            'location.*' => 'Please enter your city or area.',
            'experience_years.*' => 'Please enter your years of experience (0 to 70).',
            'specialization.*' => 'Please enter your main specialization.',
            'languages.*' => 'Please choose at least one language.',
            'bio.*' => 'Please keep this under 1000 characters.',
            'services.required' => 'Please keep at least one pooja.',
            'services.max' => 'You can have up to ' . $this->maxServices($current) . ' poojas.',
        ]);

        $validator->after(function ($validator) use ($request, $current, $priest) {
            if (is_array($rows = $request->input('services')) && ! $validator->errors()->has('services')) {
                $validator->errors()->merge(PriestPoojas::errors($rows, array_keys($this->durations($current['services'])), $priest));
                $new = count(array_filter($rows, fn ($row) => $row['pooja'] === 'new'));
                if ($new && $new + count($this->requests($priest)) > PriestRegistrationController::MAX_SERVICES) {
                    $validator->errors()->add('services', 'You can have up to ' . PriestRegistrationController::MAX_SERVICES . ' poojas waiting for approval.');
                }
            }
            if ($validator->errors()->hasAny(['days', 'days.*', 'from1', 'to1', 'from2', 'to2'])) {
                $validator->errors()->add('times', 'Please choose the days and times from the lists.');
            } elseif ($problem = $this->timesProblem($request, $current['times'] !== null)) {
                $validator->errors()->add('times', $problem);
            }
        });

        if ($validator->fails()) {
            throw (new ValidationException($validator))->errorBag(self::ERROR_BAG)->redirectTo($back);
        }

        $data = $validator->validated();

        return [
            'location' => (string) ($data['location'] ?? ''),
            'experience_years' => filled($data['experience_years'] ?? null) ? (int) $data['experience_years'] : null,
            'specialization' => (string) ($data['specialization'] ?? ''),
            'languages' => PriestEditableDetails::sorted($data['languages'] ?? []),
            'bio' => (string) ($data['bio'] ?? ''),
            'services' => PriestPoojas::values($data['services'] ?? [], $priest),
            'take_back' => array_map('intval', $data['take_back'] ?? []),
            'times' => empty($data['days']) ? null : [
                'days' => PriestEditableDetails::sorted($data['days']),
                'windows' => array_values(array_filter([[$data['from1'], $data['to1']], [$data['from2'] ?? null, $data['to2'] ?? null]], fn ($window) => filled($window[0]))),
            ],
        ];
    }

    /** Days, a first time, and an optional second time after it. All empty is fine unless times are saved. */
    private function timesProblem(Request $request, bool $needed): ?string
    {
        [$from1, $to1, $from2, $to2] = array_map(fn ($key) => (string) $request->input($key), ['from1', 'to1', 'from2', 'to2']);
        $days = (array) $request->input('days', []);

        return match (true) {
            !$needed && !$days && $from1 . $to1 . $from2 . $to2 === '' => null,
            !$days => 'Please choose the days you are free.',
            $from1 === '' || $to1 === '' => 'Please choose the start and end time.',
            $to1 <= $from1 => 'The end time must be after the start time.',
            ($from2 === '') !== ($to2 === '') => 'Please choose both times for the second part of the day, or leave both empty.',
            $from2 !== '' && $to2 <= $from2 => 'The second end time must be after its start time.',
            $from2 !== '' && $from2 < $to1 => 'The second time must begin after the first one ends.',
            default => null,
        };
    }

    /** @param  array<string, string>  $errors */
    private function fail(array $errors, string $back): never
    {
        throw ValidationException::withMessages($errors)->errorBag(self::ERROR_BAG)->redirectTo($back);
    }
}
