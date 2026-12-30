<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Spam checks for the Contact Us form, on top of its hidden "website" field and rate limit.
 *
 * Bots put web links in every field and submit within a second of opening the page. Real people get
 * a clear message for either case, and what they typed is kept, so they can correct it and send again.
 */
class ContactSpamGuard
{
    /** Nobody can pick a topic, fill in six fields and tick the box faster than this. */
    public const MIN_SECONDS = 3;

    /** http://..., www..., HTML or forum links, and addresses without http such as example.com/page. */
    private const LINK = '~h(?:tt|xx)ps?\s*:|\bwww\.\w|<\s*a\s|\[\s*(?:url|link)\b'
        . '|(?<![@\w.-])(?:[a-z0-9-]+\.)+(?:com|net|org|in|co|io|info|biz|xyz|ru|top|online|site|shop|store|live|link|click|me|ly|gl|be|app|dev)/\S~iu';

    /** A website name on its own ("example.com"). Fine in a message, never part of a person's name. */
    private const WEBSITE = '~\w\.(?:com|net|org|info|biz|xyz|ru|online|site|shop|store|click)\b~iu';

    /** Hidden form value: when the page was opened, encrypted so it cannot be made up. Kept after a validation error. */
    public static function stamp(mixed $previous = null): string
    {
        return self::openedAt($previous) !== null ? $previous : Crypt::encryptString((string) now()->timestamp);
    }

    /** True when the form came back too fast, or without a stamp this site issued. */
    public static function isTooFast(mixed $stamp): bool
    {
        $openedAt = self::openedAt($stamp);

        return $openedAt === null || now()->timestamp - $openedAt < self::MIN_SECONDS;
    }

    /** Validation rule: no web links. */
    public static function withoutLinks(string $message): Closure
    {
        return fn (string $attribute, mixed $value, Closure $fail) => self::hasLink($value) ? $fail($message) : null;
    }

    /** Validation rule for a person's name: no web links and no website names. */
    public static function personName(string $message): Closure
    {
        return fn (string $attribute, mixed $value, Closure $fail) => self::hasLink($value) || (is_string($value) && preg_match(self::WEBSITE, $value))
            ? $fail($message)
            : null;
    }

    private static function hasLink(mixed $value): bool
    {
        return is_string($value) && preg_match(self::LINK, $value) === 1;
    }

    private static function openedAt(mixed $stamp): ?int
    {
        if (! is_string($stamp) || $stamp === '') {
            return null;
        }

        try {
            $openedAt = Crypt::decryptString($stamp);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($openedAt) ? (int) $openedAt : null;
    }
}
