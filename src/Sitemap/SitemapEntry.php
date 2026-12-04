<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo\Sitemap;

use Closure;
use DateTimeInterface;
use Digitalku\Core\Localization\Locales;

/**
 * One page in the sitemap. Either a named frontend route (registered with
 * Route::dkLocalized(), so every language gets its URL) or a callback that
 * returns the URL per language (null = not available in that language,
 * e.g. per-language slugs).
 */
final class SitemapEntry
{
    private ?string $route = null;

    /** @var array<string, mixed> */
    private array $parameters = [];

    /** @var (Closure(string): ?string)|null */
    private ?Closure $resolver = null;

    public ?DateTimeInterface $lastModified = null;

    public ?string $changeFrequency = null;

    public ?float $priority = null;

    /** @param  array<string, mixed>  $parameters */
    public static function route(string $name, array $parameters = []): self
    {
        $entry = new self;
        $entry->route = $name;
        $entry->parameters = $parameters;

        return $entry;
    }

    /** @param  Closure(string $locale): ?string  $resolver */
    public static function url(Closure $resolver): self
    {
        $entry = new self;
        $entry->resolver = $resolver;

        return $entry;
    }

    public function lastModified(?DateTimeInterface $date): self
    {
        $this->lastModified = $date;

        return $this;
    }

    /** always | hourly | daily | weekly | monthly | yearly | never */
    public function changeFrequency(string $frequency): self
    {
        $this->changeFrequency = $frequency;

        return $this;
    }

    public function priority(float $priority): self
    {
        $this->priority = max(0.0, min(1.0, $priority));

        return $this;
    }

    public function urlFor(string $locale): ?string
    {
        if ($this->resolver !== null) {
            return ($this->resolver)($locale);
        }

        $router = app('router');
        if ($this->route === null || ! $router->has($this->route)) {
            return null;
        }
        if ($locale === Locales::default()) {
            return route($this->route, $this->parameters);
        }
        $localized = Locales::ROUTE_PREFIX.$this->route;

        return $router->has($localized) ? route($localized, ['locale' => $locale, ...$this->parameters]) : null;
    }
}
