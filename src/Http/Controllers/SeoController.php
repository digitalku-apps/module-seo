<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo\Http\Controllers;

use Digitalku\Core\Localization\Locales;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Http\Response;

class SeoController
{
    public function robots(): Response
    {
        $indexable = (bool) setting('seo.indexing.indexable', true);
        $lines = ['User-agent: *'];
        if (! $indexable) {
            $lines[] = 'Disallow: /';
        } else {
            $lines[] = 'Disallow: /'.trim((string) config('dk.admin.prefix', 'admin'), '/').'/';
            $lines[] = 'Disallow: /livewire';
            foreach (preg_split('/\R/', (string) setting('seo.indexing.robots_extra', '')) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '' && preg_match('/^(User-agent|Allow|Disallow|Crawl-delay|#)/i', $line) === 1) {
                    $lines[] = $line;
                }
            }
        }
        if ($indexable && (bool) setting('seo.indexing.sitemap', true)) {
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('dk.seo.sitemap');
            foreach (app(SitemapRegistry::class)->extraUrls() as $url) {
                $lines[] = 'Sitemap: '.$url;
            }
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(SitemapBuilder $builder): Response
    {
        abort_unless($this->enabled(), 404);

        return $this->xml($builder->index());
    }

    public function page(string $locale, int $page, SitemapBuilder $builder): Response
    {
        abort_unless($this->enabled() && Locales::isActive($locale) && $page >= 1, 404);
        $xml = $builder->page($locale, $page);
        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    private function enabled(): bool
    {
        return (bool) setting('seo.indexing.sitemap', true) && (bool) setting('seo.indexing.indexable', true);
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }
}
