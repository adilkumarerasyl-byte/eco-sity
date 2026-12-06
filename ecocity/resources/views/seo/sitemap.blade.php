<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
    </url>
    <url>
        <loc>{{ url('/about') }}</loc>
    </url>
    <url>
        <loc>{{ url('/events') }}</loc>
    </url>
    <url>
        <loc>{{ url('/volunteer') }}</loc>
    </url>
    @foreach($events as $event)
    <url>
        <loc>{{ url('/events/' . $event->id) }}</loc>
        <lastmod>{{ $event->updated_at->toAtomString() }}</lastmod>
    </url>
    @endforeach
</urlset>
