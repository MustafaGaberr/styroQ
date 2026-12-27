<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class StorefrontSeo
{
    private const PRIVATE_ROUTE_PREFIXES = [
        'web.account.',
        'web.cart.',
        'web.login',
        'web.register',
        'web.logout',
        'web.password.',
        'password.',
        'myfatoorah',
    ];

    private const PRIVATE_ROUTE_NAMES = [
        'web.checkout',
        'web.invoice.url',
        'web.shop.showorder',
        'web.shop.resume-payment',
        'admin',
    ];

    private const INDEXABLE_PUBLIC_ROUTES = [
        'web.home',
        'web.category',
        'web.product',
        'web.shop',
        'web.shop.show',
        'web.resources',
        'web.blogs',
        'web.post.show',
        'web.category.show',
        'web.tag.show',
        'web.contact',
    ];

    public static function productionBaseUrl(): string
    {
        $configured = rtrim((string) config('app.canonical_url', 'https://styroq.com'), '/');
        if ($configured === '') {
            return 'https://styroq.com';
        }

        // Normalize www.styroq.com to canonical apex https://styroq.com
        $configured = preg_replace('#^https?://www\.styroq\.com\b#i', 'https://styroq.com', $configured) ?? $configured;

        return rtrim($configured, '/');
    }

    public static function productionUrl(string $path, array $query = []): string
    {
        $normalizedPath = '/'.ltrim($path, '/');
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        $url = self::productionBaseUrl().$normalizedPath;

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $url;
    }

    public static function toProductionUrl(?string $candidate): string
    {
        $trimmed = trim((string) $candidate);
        if ($trimmed === '') {
            return self::productionUrl('/'.app()->getLocale());
        }

        if (str_starts_with($trimmed, '/')) {
            return self::productionUrl($trimmed);
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return self::productionUrl('/'.app()->getLocale());
        }

        $host = strtolower((string) $parts['host']);
        $isLocalOrSame = in_array($host, ['styroq.com', 'www.styroq.com', 'localhost', '127.0.0.1'], true);
        if (! $isLocalOrSame) {
            return $trimmed;
        }

        $path = (string) ($parts['path'] ?? '/');
        $query = [];
        if (isset($parts['query']) && is_string($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        return self::productionUrl($path, $query);
    }

    public static function isPrivateOrNonIndexable(?Request $request = null, int $statusCode = 200): bool
    {
        if ($statusCode >= 400) {
            return true;
        }

        $request ??= request();
        $routeName = (string) optional($request->route())->getName();

        if ($routeName !== '') {
            if (in_array($routeName, self::PRIVATE_ROUTE_NAMES, true)) {
                return true;
            }
            foreach (self::PRIVATE_ROUTE_PREFIXES as $prefix) {
                if (str_starts_with($routeName, $prefix)) {
                    return true;
                }
            }
        }

        // Prevent search/filter permutations from creating thin duplicate indexable URLs.
        if ($routeName === 'web.shop' && (filled($request->query('s')) || filled($request->query('cat')))) {
            return true;
        }

        $path = '/'.ltrim($request->path(), '/');
        if (preg_match('#^/(?:(?:en|ar)/)?(?:admin|account|cart|checkout|login|register|forgot-password|reset-password|myfatoorah|auth/|th/orders/)#i', $path)) {
            return true;
        }

        return false;
    }

    public static function robotsDirective(?Request $request = null, int $statusCode = 200): string
    {
        return self::isPrivateOrNonIndexable($request, $statusCode)
            ? 'noindex, nofollow'
            : 'index, follow';
    }

    public static function canonicalForRequest(?Request $request = null): string
    {
        $request ??= request();
        $routeName = (string) optional($request->route())->getName();
        $path = '/'.ltrim($request->path(), '/');

        if ($path === '/' || $path === '') {
            $path = '/'.app()->getLocale();
        }

        $query = [];
        if (in_array($routeName, ['web.shop', 'web.blogs', 'web.category.show', 'web.tag.show'], true)) {
            $page = (int) $request->query('page', 1);
            if ($page > 1) {
                $query['page'] = $page;
            }
        }

        return self::productionUrl($path, $query);
    }

    /**
     * @return array<string, string>
     */
    public static function hreflangAlternates(?Request $request = null): array
    {
        $request ??= request();
        if (self::isPrivateOrNonIndexable($request)) {
            return [];
        }

        $routeName = (string) optional($request->route())->getName();
        if (! in_array($routeName, self::INDEXABLE_PUBLIC_ROUTES, true)) {
            return [];
        }

        $path = ltrim($request->path(), '/');
        $segments = $path === '' ? [] : explode('/', $path);
        $supported = array_keys(config('laravellocalization.supportedLocales', ['en' => [], 'ar' => []]));

        if ($segments !== [] && in_array($segments[0], $supported, true)) {
            array_shift($segments);
        }

        $relativePath = implode('/', $segments);
        $query = [];
        if (in_array($routeName, ['web.shop', 'web.blogs', 'web.category.show', 'web.tag.show'], true)) {
            $page = (int) $request->query('page', 1);
            if ($page > 1) {
                $query['page'] = $page;
            }
        }

        $alternates = [];
        foreach (['en', 'ar'] as $loc) {
            if (in_array($loc, $supported, true)) {
                $localized = '/'.$loc.($relativePath !== '' ? '/'.$relativePath : '');
                $alternates[$loc] = self::productionUrl($localized, $query);
            }
        }

        if (isset($alternates['en'])) {
            $alternates['x-default'] = $alternates['en'];
        }

        return $alternates;
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbSchema(array $items): array
    {
        $listItems = [];
        foreach (array_values($items) as $index => $item) {
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => self::toProductionUrl($item['url']),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    public static function absoluteAssetUrl(string $path): string
    {
        $trimmed = trim($path);
        if (preg_match('#^https?://#i', $trimmed)) {
            return self::toProductionUrl($trimmed);
        }

        return self::productionUrl('/'.ltrim($trimmed, '/'));
    }

    public static function localizedPath(string $locale, string $relative = ''): string
    {
        $rel = ltrim($relative, '/');

        return '/'.$locale.($rel !== '' ? '/'.$rel : '');
    }
}
