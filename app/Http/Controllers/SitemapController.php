<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Site;

class SitemapController extends Controller
{
    public function index()
    {
        $entries = collect([
            ['path' => '', 'updated' => null],
            ['path' => '/reserve-now', 'updated' => null],
        ]);

        foreach (Site::select('slug', 'updated_at')->orderBy('id')->get() as $site) {
            $entries->push(['path' => '/' . $site->slug, 'updated' => $site->updated_at]);
        }

        $pages = Page::select('slug', 'updated_at')
            ->where('slug', 'like', 'page/%')
            ->where('is_published', true)
            ->orderBy('id')
            ->get()
            ->unique('slug');

        foreach ($pages as $page) {
            $entries->push(['path' => '/' . $page->slug, 'updated' => $page->updated_at]);
        }

        // The first line is added here: PHP with short tags on would read it as code in the view.
        return response('<?xml version="1.0" encoding="UTF-8"?>' . "\n" . view('sitemap', ['entries' => $entries])->render())
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
