<?php

namespace Database\Seeders;

use App\Models\DailyHoroscope;
use App\Models\ZodiacSign;
use Illuminate\Database\Seeder;

/**
 * Local sample horoscopes for today and the next 6 days, so the Astrology page can be checked.
 * Not called by DatabaseSeeder; run it on purpose:
 *   php artisan db:seed --class=AstrologySampleSeeder
 * Real content is written in the admin panel (Astrology > Daily Horoscopes). Do not run on the live site.
 */
class AstrologySampleSeeder extends Seeder
{
    public function run(): void
    {
        $lines = [
            'aries' => ['Good opportunities at work. Stay confident.', 'Mars lends you drive today; channel it into one clear goal rather than many.'],
            'taurus' => ['Focus on finances and avoid unnecessary expenses.', 'Venus favours patience. Small, steady steps bring the comfort you seek.'],
            'gemini' => ['Good communication brings positive results.', 'Conversations open doors. Speak kindly and listen closely.'],
            'cancer' => ['Family support brings happiness. Take care of your health.', 'The Moon softens your mood; time at home restores your energy.'],
            'leo' => ['Confidence and new opportunities are on the way.', 'The Sun shines on your efforts. Lead with warmth and others will follow.'],
            'virgo' => ['Plan your work well. Avoid overthinking.', 'Mercury sharpens your focus. A tidy plan clears a busy mind.'],
            'libra' => ['Balance work and personal life. Good day for relationships.', 'Harmony comes from honest choices. Give time to those close to you.'],
            'scorpio' => ['Stay calm and avoid conflicts. New opportunities may come.', 'Deep focus helps you see what others miss. Keep your plans private for now.'],
            'sagittarius' => ['A favourable day for learning and travel plans.', 'Jupiter blesses study and pilgrimage. Say yes to new knowledge.'],
            'capricorn' => ['Hard work brings positive results. Be patient.', 'Saturn rewards discipline. Finish what you began earlier this week.'],
            'aquarius' => ['Good time for new ideas and networking.', 'Fresh ideas flow freely. Share them with people who can help.'],
            'pisces' => ['Focus on your goals. Spiritual growth is indicated.', 'Prayer and quiet reflection bring clarity and peace of mind.'],
        ];
        $colours = ['Saffron', 'Maroon', 'Gold', 'White', 'Green', 'Yellow', 'Orange'];
        $times = ['6:00 AM – 7:30 AM', '9:15 AM – 10:45 AM', '11:30 AM – 1:00 PM', '4:00 PM – 5:30 PM', '6:45 PM – 8:00 PM'];

        foreach (range(0, 6) as $offset) {
            $date = today()->addDays($offset);

            foreach (ZodiacSign::query()->ordered()->get() as $i => $sign) {
                [$summary, $overview] = $lines[$sign->slug] ?? ['A balanced day with steady progress.', 'Keep faith and move forward calmly.'];
                $seed = $i + $offset;

                DailyHoroscope::query()->updateOrCreate(
                    ['zodiac_sign_id' => $sign->id, 'horoscope_date' => $date->toDateString()],
                    [
                        'rating' => [3, 3.5, 4, 2.5, 4.5, 3, 5][$seed % 7],
                        'summary' => $summary,
                        'overview' => $overview,
                        'love' => 'Kind words strengthen your bond. Singles may meet someone through family or friends.',
                        'career' => 'Your effort is noticed. Finish pending tasks before taking on new ones.',
                        'finance' => 'Steady income. Avoid lending money today and postpone large purchases.',
                        'health' => 'Good energy overall. Drink enough water and rest your eyes.',
                        'family' => 'Elders offer useful advice. A small celebration at home is likely.',
                        'lucky_number' => (string) (($seed % 9) + 1),
                        'lucky_color' => $colours[$seed % count($colours)],
                        'lucky_time' => $times[$seed % count($times)],
                        'status' => 'published',
                    ]
                );
            }
        }
    }
}
