<?php

namespace App\Services\Priests;

use App\Models\PujariProfile;

/**
 * The details a priest can edit through the private link, as plain values, and the difference
 * between those values and what the priest sent. The team applies the difference in the admin.
 */
class PriestEditableDetails
{
    /** What is saved now. "times" is null when the days have different hours, so one form cannot show them. */
    public static function current(PujariProfile $priest): array
    {
        return [
            'location' => (string) $priest->location,
            'experience_years' => $priest->experience_years,
            'specialization' => (string) $priest->experiences()->orderBy('id')->value('title'),
            'languages' => self::sorted($priest->languages()->pluck('language_id')->all()),
            'bio' => self::lines((string) $priest->bio),
            'services' => $priest->services()->with('packages')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn ($service) => PriestPoojas::row($service))->all(),
            'times' => self::weeklyTimes($priest),
        ];
    }

    /** The saved values with the priest's own unaccepted changes on top: what the form shows. */
    public static function withSent(array $current, array $sent): array
    {
        $values = array_diff_key($sent, ['services' => 1, 'photo' => 1]) + $current;

        if ($services = $sent['services'] ?? null) {
            $services['rows'] = array_map([PriestPoojas::class, 'upgrade'], $services['rows']);
            $edited = array_column(array_filter($services['rows'], fn ($row) => $row['id']), null, 'id');
            $rows = array_filter($current['services'], fn ($row) => !in_array($row['id'], $services['removed'], true));
            $values['services'] = array_merge(
                array_map(fn ($row) => $edited[$row['id']] ?? $row, array_values($rows)),
                array_values(array_filter($services['rows'], fn ($row) => !$row['id'])),
            );
        }

        return $values;
    }

    /** Only what differs from the saved values. */
    public static function changes(array $current, array $sent): array
    {
        $changes = [];

        foreach (['location', 'experience_years', 'specialization', 'languages', 'bio'] as $key) {
            if ($sent[$key] !== $current[$key]) {
                $changes[$key] = $sent[$key];
            }
        }

        $saved = array_column($current['services'], null, 'id');
        $rows = [];
        $kept = [];
        foreach ($sent['services'] as $row) {
            // An id that is not (or no longer) one of this priest's poojas makes the row a new pooja.
            $id = isset($saved[$row['id']]) && !in_array($row['id'], $kept, true) ? $row['id'] : null;
            $row['id'] = $id;
            if ($id) {
                $kept[] = $id;
            }
            if (!$id || $row != $saved[$id]) {
                $rows[] = $row;
            }
        }
        $removed = array_values(array_diff(array_keys($saved), $kept));
        if ($rows || $removed) {
            $changes['services'] = ['rows' => $rows, 'removed' => $removed];
        }

        if ($sent['times'] !== null && $sent['times'] !== $current['times']) {
            $changes['times'] = $sent['times'];
        }

        return $changes;
    }

    /** Text the same way however the browser sent it. */
    public static function lines(string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }

    /** @return array<int, int> */
    public static function sorted(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /** The weekly hours as days plus one or two times, or null when there are none or they differ between days. */
    private static function weeklyTimes(PujariProfile $priest): ?array
    {
        $byDay = $priest->availabilities()->where('availability_type', 'recurring')->where('status', 'available')
            ->orderBy('start_time')->get()
            ->groupBy('day_of_week')
            ->map(fn ($rows) => $rows->map(fn ($row) => [substr((string) $row->start_time, 0, 5), substr((string) $row->end_time, 0, 5)])->all());

        $windows = $byDay->first();

        return $windows && count($windows) <= 2 && $byDay->every(fn ($day) => $day === $windows)
            ? ['days' => self::sorted($byDay->keys()->all()), 'windows' => $windows]
            : null;
    }
}
