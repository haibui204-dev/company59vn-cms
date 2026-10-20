{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($staticPages as $page)
    <url>
        <loc>{{ $page['loc'] }}</loc>
        <changefreq>{{ $page['freq'] }}</changefreq>
        <priority>{{ $page['priority'] }}</priority>
        <xhtml:link rel="alternate" hreflang="vi" href="{{ $page['loc'] }}?lang=vi" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $page['loc'] }}?lang=en" />
    </url>
@endforeach

@foreach($projects as $p)
    <url>
        <loc>{{ $baseUrl }}/cong-trinh/{{ $p->congtrinhxaydung_id }}</loc>
        <lastmod>{{ $p->updated_at ? $p->updated_at->toAtomString() : date('c') }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
@endforeach

@foreach($investments as $inv)
    <url>
        <loc>{{ $baseUrl }}/du-an-dau-tu/{{ $inv->duandautu_id }}</loc>
        <lastmod>{{ $inv->updated_at ? $inv->updated_at->toAtomString() : date('c') }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach

@foreach($newsList as $n)
    <url>
        <loc>{{ $baseUrl }}/tin-tuc/{{ $n->news_id }}</loc>
        <lastmod>{{ $n->updated_at ? $n->updated_at->toAtomString() : date('c') }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach

@foreach($subsidiaries as $sub)
    <url>
        <loc>{{ $baseUrl }}/cong-ty-thanh-vien/{{ $sub->congtythanhvien_id }}</loc>
        <lastmod>{{ $sub->updated_at ? $sub->updated_at->toAtomString() : date('c') }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
@endforeach
</urlset>
