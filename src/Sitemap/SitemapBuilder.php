<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo\Sitemap;

use Digitalku\Core\Localization\Locales;
use Illuminate\Support\Facades\Cache;

/**
 * sitemap.xml (index) → sitemap-{locale}-{page}.xml with hreflang alternates.
 * Results are cached; saving SEO settings or calling flush() rebuilds them.
 */
class SitemapBuilder
{
    public function __construct(private readonly SitemapRegistry $registry) {}

    public function index(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (Locales::active() as $locale) {
            $pages = max(1, (int) ceil(count($this->urls($locale)) / $this->perFile()));
            for ($page = 1; $page <= $pages; $page++) {
                $xml .= '  <sitemap><loc>'.e(route('dk.seo.sitemap.page', ['locale' => $locale, 'page' => $page])).'</loc></sitemap>'."\n";
            }
        }

        return $xml.'</sitemapindex>'."\n";
    }

    public function page(string $locale, int $page): ?string
    {
        $urls = $this->urls($locale);
        $chunk = array_slice($urls, ($page - 1) * $this->perFile(), $this->perFile());
        if ($chunk === [] && $page > 1) {
            return null;
        }
        $multi = count(Locales::active()) > 1;

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'.($multi ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '').'>'."\n";
        foreach ($chunk as $url) {
            $xml .= "  <url>\n    <loc>".e($url['loc'])."</loc>\n";
            if ($url['lastmod'] !== null) {
                $xml .= '    <lastmod>'.$url['lastmod']."</lastmod>\n";
            }
            if ($url['changefreq'] !== null) {
                $xml .= '    <changefreq>'.e($url['changefreq'])."</changefreq>\n";
            }
            if ($url['priority'] !== null) {
                $xml .= '    <priority>'.number_format($url['priority'], 1, '.', '')."</priority>\n";
            }
            if ($multi) {
                foreach ($url['alternates'] as $code => $href) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="'.e($code).'" href="'.e($href).'"/>'."\n";
                }
            }
            $xml .= "  </url>\n";
        }

        return $xml.'</urlset>'."\n";
    }

    /**
     * @return list<array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: array<string, string>}>
     */
    public function urls(string $locale): array
    {
        $key = 'dk-seo.sitemap.'.Cache::get('dk-seo.sitemap.version', 0).'.'.$locale;

        return Cache::remember($key, now()->addMinutes((int) config('dk-seo.sitemap_cache_minutes', 60)), function () use ($locale) {
            $locales = Locales::active();
            $default = Locales::default();
            $urls = [];
            $seen = [];
            foreach ($this->registry->entries() as $entry) {
                $loc = $entry->urlFor($locale);
                if ($loc === null || isset($seen[$loc])) {
                    continue;
                }
                $seen[$loc] = true;
                $alternates = [];
                foreach ($locales as $code) {
                    if (($href = $code === $locale ? $loc : $entry->urlFor($code)) !== null) {
                        $alternates[$code] = $href;
                    }
                }
                if (isset($alternates[$default])) {
                    $alternates['x-default'] = $alternates[$default];
                }
                $urls[] = [
                    'loc' => $loc,
                    'lastmod' => $entry->lastModified?->format('Y-m-d'),
                    'changefreq' => $entry->changeFrequency,
                    'priority' => $entry->priority,
                    'alternates' => $alternates,
                ];
            }

            return $urls;
        });
    }

    /** Forget cached sitemaps (all languages). */
    public function flush(): void
    {
        Cache::forever('dk-seo.sitemap.version', (int) Cache::get('dk-seo.sitemap.version', 0) + 1);
    }

    private function perFile(): int
    {
        return max(1, min(50000, (int) config('dk-seo.sitemap_per_file', 10000)));
    }
}
