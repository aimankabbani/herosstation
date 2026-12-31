<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use HTMLPurifier;
use HTMLPurifier_Config;

class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'title_en',
        'title_ar',
        'slug',
        'content_en',
        'content_ar',
        'is_published',
        'order',
        'type'
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function getContentEnAttribute($value)
    {
        return $this->purified($value);
    }

    public function getContentArAttribute($value)
    {
        return $this->purified($value);
    }

    /** Cleaning is slow, so the result is kept until the text changes. */
    private function purified($value): string
    {
        if (blank($value)) {
            return '';
        }

        return cache()->remember('purified_' . sha1($value), now()->addMonth(), function () use ($value) {
            return (new HTMLPurifier(HTMLPurifier_Config::createDefault()))->purify($value);
        });
    }
}
