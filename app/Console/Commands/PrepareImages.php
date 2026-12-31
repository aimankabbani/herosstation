<?php

namespace App\Console\Commands;

use App\Models\Ads;
use App\Models\Media;
use App\Models\Site;
use App\Support\SiteImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrepareImages extends Command
{
    protected $signature = 'images:prepare';

    protected $description = 'Make the smaller copies of all uploaded pictures now, so the first visitor does not wait for them';

    public function handle(): int
    {
        $jobs = collect();
        $add = function ($path, array $widths, string $format = 'webp') use ($jobs) {
            foreach ($path ? $widths : [] as $width) {
                $jobs->push([$path, $width, $format]);
            }
        };

        foreach (Site::all() as $site) {
            $add($site->hero_image_url, [400, 800, 1200, 1600]);
            $add($site->hero_image_url, [1200], 'jpg');
            $add($site->logo_path, [160]);
        }

        Media::where('type', 'image')->pluck('file_path')->each(fn ($path) => $add($path, [400, 800]));
        Ads::active()->pluck('image_url')->each(fn ($path) => $add($path, [800, 1600]));

        $made = 0;

        $this->info("Preparing {$jobs->count()} pictures. This can take a few minutes.");

        foreach ($jobs as $index => [$path, $width, $format]) {
            $this->line(($index + 1) . "/{$jobs->count()} {$path} ({$width})");

            if (Storage::disk('public')->exists($path) && SiteImage::make($path, $width, $format)) {
                $made++;
            } else {
                $this->warn("Not resized, the original is shown: {$path} ({$width})");
            }
        }

        $this->info("{$made} of {$jobs->count()} smaller pictures are ready.");

        return self::SUCCESS;
    }
}
