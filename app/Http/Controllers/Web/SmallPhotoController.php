<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\SmallPhoto;
use Symfony\Component\HttpFoundation\Response;

/** First visit to a small photo: make it, save it and send it (see SmallPhoto). */
class SmallPhotoController extends Controller
{
    public function __invoke(string $folder, string $file): Response
    {
        $name = substr($file, 0, -strlen('.webp'));
        $original = SmallPhoto::original($folder, $name);
        abort_if($original === null, 404);

        $path = SmallPhoto::make($folder, $name);

        return $path
            ? response()->file($path, ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=604800'])
            : redirect()->away($original);
    }
}
