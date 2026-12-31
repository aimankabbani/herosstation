<?php

namespace App\Http\Controllers;

use App\Support\SiteImage;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    /** Only reached while the smaller copy does not exist yet; after that the web server finds the file itself. */
    public function show(int $width, string $path, string $format)
    {
        abort_unless(in_array($width, SiteImage::WIDTHS, true), 404);
        abort_if(str_contains($path, '..') || str_starts_with($path, 'thumbs/'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        $copy = SiteImage::make($path, $width, $format);

        if (! $copy) {
            return redirect(asset('storage/' . implode('/', array_map('rawurlencode', explode('/', $path)))));
        }

        return response()->file(Storage::disk('public')->path($copy), [
            'Content-Type' => $format === 'webp' ? 'image/webp' : 'image/jpeg',
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
