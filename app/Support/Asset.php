<?php

namespace App\Support;

class Asset
{
    /** Address of a file in public/, with a version that changes when the file does, so browsers can keep it for long. */
    public static function url(string $path): string
    {
        return asset($path) . '?v=' . (@filemtime(public_path($path)) ?: 1);
    }
}
