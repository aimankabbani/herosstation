{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $entry)
@foreach (['ar', 'en'] as $locale)
    <url>
        <loc>{{ url($locale . $entry['path']) }}</loc>
        <xhtml:link rel="alternate" hreflang="ar" href="{{ url('ar' . $entry['path']) }}"/>
        <xhtml:link rel="alternate" hreflang="en" href="{{ url('en' . $entry['path']) }}"/>
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('ar' . $entry['path']) }}"/>
@if ($entry['updated'])
        <lastmod>{{ $entry['updated']->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@endforeach
</urlset>
