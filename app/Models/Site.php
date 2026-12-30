<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    /** @use HasFactory<\Database\Factories\SiteFactory> */
    use HasFactory;


    protected $fillable = [
        'name_en',
        'name_ar',
        'slug',
        'customer_slug',
        'domain',
        'path_prefix',
        'logo_path',
        'favicon_path',
        'branding',
        'settings',
        'hero_title_en',
        'hero_title_ar',
        'slogan_en',
        'slogan_ar',
        'hero_image_url'
    ];

    protected $casts = [
        'branding' => 'array',
        'settings' => 'array',
    ];

    protected $appends = ['phone_number', 'facebook', 'instagram'];

    protected static function booted(): void
    {
        // Every new site gets its own customer form address.
        static::creating(function (Site $site) {
            $site->customer_slug = $site->customer_slug ?: strtolower($site->slug);
        });
    }

    public function getLocalNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function menus()
    {
        return $this->hasMany(Menu::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class);
    }

    // Only images
    public function images()
    {
        return $this->media()->where('type', 'image');
    }

    // Only videos
    public function videos()
    {
        return $this->media()->where('type', 'video');
    }

    public function getPhoneNumberAttribute()
    {
        return $this->settings['phone_number'] ?? null;
    }

    public function getFacebookAttribute()
    {
        return $this->settings['facebook'] ?? null;
    }

    public function getInstagramAttribute()
    {
        return $this->settings['instagram'] ?? null;
    }

    public function services()
    {
        return $this->hasMany(Page::class)
            ->where('type', 'service') // Only pages where type = 'service'
            ->orderBy('order');       // Optional: order by `order` column
    }
}
