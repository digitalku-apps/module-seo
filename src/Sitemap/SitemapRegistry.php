<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo\Sitemap;

use Closure;

/**
 * Sources of sitemap pages, registered by modules and apps:
 * app(SitemapRegistry::class)->add('news', fn () => News::published()->lazy()->map(...));
 */
class SitemapRegistry
{
    /** @var array<string, Closure(): iterable<SitemapEntry>> */
    private array $sources = [];

    /** @var array<string, Closure(): ?string> extra sitemap files (e.g. a Google News sitemap) */
    private array $extra = [];

    /** @param  Closure(): iterable<SitemapEntry>  $source */
    public function add(string $key, Closure $source): self
    {
        $this->sources[$key] = $source;

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->sources[$key]);

        return $this;
    }

    /**
     * Another sitemap file the app serves itself; it is listed in robots.txt.
     *
     * @param  Closure(): ?string  $url
     */
    public function extra(string $key, Closure $url): self
    {
        $this->extra[$key] = $url;

        return $this;
    }

    /** @return list<string> */
    public function extraUrls(): array
    {
        return array_values(array_filter(array_map(fn (Closure $url) => $url(), $this->extra)));
    }

    /** @return iterable<SitemapEntry> */
    public function entries(): iterable
    {
        foreach ($this->sources as $source) {
            yield from $source();
        }
    }
}
