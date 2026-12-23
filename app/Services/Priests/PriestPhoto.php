<?php

namespace App\Services\Priests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Saves a photo a priest uploads on the registration page to public/images/priests
 * (the folder the admin also uses).
 *
 * The picture is always redrawn, never copied: that strips anything hidden inside the file
 * (scripts, the phone's GPS location) and keeps it small for the website.
 */
class PriestPhoto
{
    public const FOLDER = 'images/priests';

    private const MAX_SIDE = 1000;

    /** Returns the path to store in user_profiles.profile_photo, or null if the picture cannot be read. */
    public static function store(UploadedFile $file): ?string
    {
        $size = @getimagesize($file->getRealPath());
        if (! $size || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        // A large phone photo needs more memory than PHP's default while it is being resized.
        if (ini_parse_quantity((string) ini_get('memory_limit')) > 0 && ini_parse_quantity((string) ini_get('memory_limit')) < 268435456) {
            @ini_set('memory_limit', '256M');
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            return null;
        }

        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        unset($image);

        $canvas = self::upright($canvas, $file, $size['mime'] ?? '');

        $folder = public_path(self::FOLDER);
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $webp = function_exists('imagewebp');
        $name = 'priest_' . time() . '_' . Str::random(12) . ($webp ? '.webp' : '.jpg');
        $target = $folder . DIRECTORY_SEPARATOR . $name;
        $saved = $webp ? @imagewebp($canvas, $target, 82) : @imagejpeg($canvas, $target, 84);

        return $saved ? self::FOLDER . '/' . $name : null;
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER . '/')) {
            @unlink(public_path($path));
        }
    }

    /** Phones often save photos sideways with a "rotate me" note; turn the picture the right way up. */
    private static function upright(\GdImage $image, UploadedFile $file, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
