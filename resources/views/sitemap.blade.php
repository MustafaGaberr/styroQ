<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
@php
    $seoBase = \App\Support\StorefrontSeo::productionBaseUrl();
    $nowAtom = now()->toAtomString();
    $staticPaths = [
        ['path' => '', 'changefreq' => 'daily', 'priority' => '1.0'],
        ['path' => '/shop', 'changefreq' => 'daily', 'priority' => '0.9'],
        ['path' => '/blogs', 'changefreq' => 'daily', 'priority' => '0.9'],
        ['path' => '/resources', 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['path' => '/contact', 'changefreq' => 'monthly', 'priority' => '0.8'],
    ];
    $catList = isset($productCategories) ? $productCategories : collect([]);
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($staticPaths as $entry)
@foreach(['en', 'ar'] as $loc)
    <url>
        <loc>{{ $seoBase }}/{{ $loc }}{{ $entry['path'] }}</loc>
        <lastmod>{{ $nowAtom }}</lastmod>
        <changefreq>{{ $entry['changefreq'] }}</changefreq>
        <priority>{{ $entry['priority'] }}</priority>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $seoBase }}/en{{ $entry['path'] }}" />
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $seoBase }}/ar{{ $entry['path'] }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $seoBase }}/en{{ $entry['path'] }}" />
    </url>
@endforeach
@endforeach

@foreach($catList as $cat)
@if(!empty($cat->slug))
@foreach(['en', 'ar'] as $loc)
    <url>
        <loc>{{ $seoBase }}/{{ $loc }}/products/{{ $cat->slug }}</loc>
        <lastmod>{{ $nowAtom }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $seoBase }}/en/products/{{ $cat->slug }}" />
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $seoBase }}/ar/products/{{ $cat->slug }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $seoBase }}/en/products/{{ $cat->slug }}" />
    </url>
@endforeach
@endif
@endforeach

@foreach($posts as $post)
@if(!empty($post->slug))
@php $lastmod = $post->updated_at ? $post->updated_at->toAtomString() : $nowAtom; @endphp
@foreach(['en', 'ar'] as $loc)
    <url>
        <loc>{{ $seoBase }}/{{ $loc }}/blogs/{{ $post->slug }}</loc>
        <lastmod>{{ $lastmod }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $seoBase }}/en/blogs/{{ $post->slug }}" />
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $seoBase }}/ar/blogs/{{ $post->slug }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $seoBase }}/en/blogs/{{ $post->slug }}" />
    </url>
@endforeach
@endif
@endforeach

@foreach($products as $shopProduct)
@foreach(['en', 'ar'] as $loc)
    <url>
        <loc>{{ $seoBase }}/{{ $loc }}/shop/{{ $shopProduct->id }}</loc>
        <lastmod>{{ $nowAtom }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $seoBase }}/en/shop/{{ $shopProduct->id }}" />
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $seoBase }}/ar/shop/{{ $shopProduct->id }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $seoBase }}/en/shop/{{ $shopProduct->id }}" />
    </url>
@endforeach
@endforeach

@foreach($productsv as $indProduct)
@if(!empty($indProduct->slug))
@foreach(['en', 'ar'] as $loc)
    <url>
        <loc>{{ $seoBase }}/{{ $loc }}/product/{{ $indProduct->slug }}</loc>
        <lastmod>{{ $nowAtom }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $seoBase }}/en/product/{{ $indProduct->slug }}" />
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $seoBase }}/ar/product/{{ $indProduct->slug }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $seoBase }}/en/product/{{ $indProduct->slug }}" />
    </url>
@endforeach
@endif
@endforeach
</urlset>
