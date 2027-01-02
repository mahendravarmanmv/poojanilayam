<?php

namespace App\Support;

use App\Models\PoojaMedia;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;

/**
 * Smaller copies of uploaded photos, so lists open quickly on mobile data.
 * A copy is made the first time it is asked for and saved under public/photos/640, at the same address
 * as its route: from then on the web server sends it without starting PHP. The original is never changed.
 */
class SmallPhoto
{
    public const WIDTH = 640;

    /** Folders of public/images whose photos may be made smaller. */
    private const FOLDERS = ['products', 'priests', 'poojas', 'home'];

    private const NAME = '[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp)';

    private const ADMIN = 'https://admin.poojago.com/images/poojas/';

    private const MAX_BYTES = 12_000_000;

    private const MAX_PIXELS = 30_000_000;

    /** The srcset and sizes attributes of an <img>, or nothing when there is no small copy. */
    public static function attributes(?string $url, string $sizes): HtmlString
    {
        $srcset = self::srcset($url);

        return new HtmlString($srcset ? 'srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"' : '');
    }

    /** The srcset value for a photo address, or null when it is not one of ours (the page then uses the photo as it is). */
    public static function srcset(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('#^' . preg_quote(self::ADMIN, '#') . '(' . self::NAME . ')$#i', $url, $m)) {
            $small = route('photo.small', ['folder' => 'admin', 'file' => $m[1] . '.webp']);

            return $small . ' ' . self::WIDTH . 'w, ' . $url . ' 1200w';
        }

        $path = str_starts_with($url, asset('')) ? substr($url, strlen(asset(''))) : $url;
        if (! preg_match('#^/?images/(' . implode('|', self::FOLDERS) . ')/(' . self::NAME . ')$#i', $path, $m)) {
            return null;
        }

        return route('photo.small', ['folder' => $m[1], 'file' => $m[2] . '.webp']) . ' ' . self::WIDTH . 'w, ' . asset(ltrim($path, '/')) . ' 1200w';
    }

    /** Address of the original photo, or null when there is no such photo on this site. */
    public static function original(string $folder, string $name): ?string
    {
        if (! preg_match('#^' . self::NAME . '$#i', $name)) {
            return null;
        }

        if ($folder === 'admin') {
            // Only photos that belong to a pooja, so this address cannot be used to fetch anything else.
            return PoojaMedia::query()->where('is_active', true)->where('file_path', 'like', '%' . addcslashes($name, '%_\\'))->get(['file_path'])
                ->contains(fn ($media) => basename(str_replace('\\', '/', $media->file_path)) === $name) ? self::ADMIN . $name : null;
        }

        return in_array($folder, self::FOLDERS, true) && is_file(public_path("images/{$folder}/{$name}")) ? asset("images/{$folder}/{$name}") : null;
    }

    /** Makes and saves the small copy. Returns its path, or null when it cannot be made (the original is used instead). */
    public static function make(string $folder, string $name): ?string
    {
        $target = public_path('photos/' . self::WIDTH . "/{$folder}/{$name}.webp");
        if (is_file($target)) {
            return $target;
        }
        if (! function_exists('imagewebp')) {
            return null;
        }

        $bytes = self::read($folder, $name);
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        if (! $size || $size[0] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }

        // Photos straight from a phone may carry their turn in EXIF, which the copy would lose: use the original.
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            && (int) (@exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes))['Orientation'] ?? 1) > 1) {
            return null;
        }

        $width = min(self::WIDTH, $size[0]);
        $height = max(1, (int) round($size[1] * $width / $size[0]));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        if (! is_dir(dirname($target)) && ! @mkdir(dirname($target), 0755, true) && ! is_dir(dirname($target))) {
            return null;
        }

        // Written under another name first, so nobody is ever sent half a file.
        $draft = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (! @imagewebp($canvas, $draft, 80) || ! @rename($draft, $target)) {
            @unlink($draft);

            return is_file($target) ? $target : null;
        }

        return $target;
    }

    private static function read(string $folder, string $name): ?string
    {
        if ($folder !== 'admin') {
            $path = public_path("images/{$folder}/{$name}");

            return is_file($path) && filesize($path) <= self::MAX_BYTES ? (string) file_get_contents($path) : null;
        }

        try {
            $response = Http::timeout(8)->connectTimeout(4)->withoutRedirecting()->get(self::ADMIN . $name);
        } catch (\Throwable) {
            return null;
        }

        return $response->successful() && strlen($response->body()) <= self::MAX_BYTES ? $response->body() : null;
    }
}
