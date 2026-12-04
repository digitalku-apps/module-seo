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

    /** @return iterable<SitemapEntry> */
    public function entries(): iterable
    {
        foreach ($this->sources as $source) {
            yield from $source();
        }
    }
}
