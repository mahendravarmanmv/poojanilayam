<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Indian words are spelled many ways in English (Ganapathi, Ganapati; Pooja, Puja). This reduces a text to
 * simple sound-alike words, and knows a few names that mean the same, so a search matches them all.
 */
class SearchWords
{
    /** Words with the same meaning. The first stands for the whole group. */
    private const SAME = [
        ['ganesh', 'ganesha', 'ganapati', 'ganapathy', 'ganpati', 'vinayaka', 'vinayak', 'vinayagar', 'vigneshwara'],
        ['pooja', 'puja', 'pujan', 'poojan', 'pujai'],
        ['homam', 'homa', 'havan', 'hawan', 'yagam', 'yagya', 'yagna', 'yajna', 'yajnam'],
        ['priest', 'priests', 'pandit', 'pandits', 'pandith', 'pundit', 'panditji', 'pujari', 'poojari', 'purohit', 'purohith', 'purohitulu', 'pantulu'],
        ['marriage', 'wedding', 'vivah', 'vivaham', 'kalyanam', 'pelli', 'shaadi', 'shadi'],
        ['satyanarayana', 'satyanarayan', 'sathyanarayana'],
        ['vratham', 'vratam', 'vrat', 'vrata', 'katha'],
        ['lakshmi', 'laxmi', 'mahalakshmi'],
        ['shiva', 'siva', 'shiv', 'shivji'],
        ['abhishekam', 'abhishek', 'abhisheka'],
        ['birthday', 'janmadina', 'janmadinam'],
        ['grihapravesam', 'gruhapravesam', 'grihapravesh', 'housewarming'],
        ['samagri', 'samagiri', 'saamagri'],
        ['diya', 'deepam', 'lamp', 'deepak'],
        ['agarbatti', 'incense', 'dhoop', 'agarbathi'],
    ];

    /** Words that say nothing about what is wanted. */
    private const IGNORE = ['for', 'the', 'and', 'of', 'in', 'at', 'to', 'a', 'my', 'me', 'near', 'online', 'book', 'booking', 'sri', 'shri', 'swamy', 'swami'];

    /** @return list<string> */
    public static function of(?string $text): array
    {
        $text = Str::ascii(Str::lower(strip_tags((string) $text)));
        $text = preg_replace(['/\bg[ru][iu]ha?\s+prav\w*/', '/\bhouse\s+warming\b/'], 'grihapravesam', $text) ?? $text;
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_map(self::same(...), array_diff($words, self::IGNORE))));
    }

    /** Is every word of the search somewhere in the text? A longer search word also matches by its beginning. */
    public static function match(array $wanted, ?string $text): bool
    {
        if (! $wanted) {
            return false;
        }
        $words = self::of($text);

        foreach ($wanted as $want) {
            $found = false;
            foreach ($words as $word) {
                if ($word === $want || (strlen($want) >= 4 && str_starts_with($word, $want))) {
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                return false;
            }
        }

        return true;
    }

    private static function same(string $word): string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (self::SAME as $group) {
                foreach ($group as $member) {
                    $map[self::sound($member)] = self::sound($group[0]);
                }
            }
        }
        $sound = self::sound($word);

        return $map[$sound] ?? $sound;
    }

    /** ganapathi, ganapathy, ganapati => ganapati; sathyanarayana => satyanarayan. */
    private static function sound(string $word): string
    {
        $word = strtr($word, ['ksh' => 'x', 'th' => 't', 'dh' => 'd', 'sh' => 's', 'bh' => 'b', 'ph' => 'f', 'kh' => 'k', 'gh' => 'g', 'ee' => 'i', 'oo' => 'u', 'aa' => 'a', 'w' => 'v', 'z' => 'j']);
        $word = preg_replace('/(.)\1+/', '$1', $word) ?? $word;
        if (strlen($word) > 4) {
            $word = preg_replace(['/y$/', '/(?<=[a-z]{4})am?$/'], ['i', ''], $word) ?? $word;
        }

        return $word;
    }
}
