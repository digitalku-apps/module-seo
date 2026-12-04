<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Theme\PageMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;

/**
 * Fills page meta defaults from Settings → SEO and renders the extra head
 * tags: canonical, Open Graph, Twitter card, verification codes and
 * structured data (JSON-LD).
 */
class Seo
{
    /** Resolver for core's HeadRegistry: defaults for anything the page did not set. */
    public function fillDefaults(PageMeta $meta): void
    {
        if (! (bool) setting('seo.indexing.indexable', true)) {
            $meta->noindex();
        }
        if ($meta->description === null) {
            $meta->description($this->translated('seo.general.description'));
        }
        if ($meta->image === null) {
            $meta->image($this->stringSetting('seo.general.image') ?? $this->stringSetting('branding.logos.logo_light'));
        }
    }

    public function formatTitle(?string $title, string $site): string
    {
        if ($title === null) {
            $tagline = $this->translated('seo.general.tagline');

            return $tagline !== null ? $site.' · '.$tagline : $site;
        }
        $format = $this->stringSetting('seo.general.title_format') ?? '{title} · {site}';

        return str_replace(['{title}', '{site}'], [$title, $site], str_contains($format, '{title}') ? $format : '{title} · {site}');
    }

    public function render(PageMeta $meta): HtmlString
    {
        $site = (string) setting('general.identity.name', config('app.name'));
        $canonical = $meta->canonical ?? url()->current();
        $title = $meta->title ?? $site;
        $image = $meta->image !== null ? $this->absolute($meta->image) : null;
        $locale = app()->getLocale();

        $tags = [
            ['link', ['rel' => 'canonical', 'href' => $canonical]],
            ['meta', ['property' => 'og:site_name', 'content' => $site]],
            ['meta', ['property' => 'og:title', 'content' => $title]],
            ['meta', ['property' => 'og:type', 'content' => $meta->type]],
            ['meta', ['property' => 'og:url', 'content' => $canonical]],
            ['meta', ['property' => 'og:locale', 'content' => $this->ogLocale($locale)]],
        ];
        foreach (Locales::active() as $code) {
            if ($code !== $locale) {
                $tags[] = ['meta', ['property' => 'og:locale:alternate', 'content' => $this->ogLocale($code)]];
            }
        }
        if ($meta->description !== null) {
            $tags[] = ['meta', ['property' => 'og:description', 'content' => $meta->description]];
        }
        if ($image !== null) {
            $tags[] = ['meta', ['property' => 'og:image', 'content' => $image]];
        }
        if ($meta->type === 'article') {
            if ($meta->publishedAt !== null) {
                $tags[] = ['meta', ['property' => 'article:published_time', 'content' => $meta->publishedAt->format(DATE_ATOM)]];
            }
            if ($meta->modifiedAt !== null) {
                $tags[] = ['meta', ['property' => 'article:modified_time', 'content' => $meta->modifiedAt->format(DATE_ATOM)]];
            }
        }
        $tags[] = ['meta', ['name' => 'twitter:card', 'content' => $image !== null ? 'summary_large_image' : 'summary']];
        if (($handle = $this->stringSetting('seo.general.twitter')) !== null) {
            $tags[] = ['meta', ['name' => 'twitter:site', 'content' => '@'.ltrim($handle, '@')]];
        }
        foreach (['google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification'] as $key => $name) {
            if (($code = $this->stringSetting('seo.verification.'.$key)) !== null) {
                $tags[] = ['meta', ['name' => $name, 'content' => $code]];
            }
        }

        $html = implode("\n", array_map(fn (array $tag) => $this->tag($tag[0], $tag[1]), $tags));

        $schemas = $this->isHome() ? $this->homeSchemas($site) : [];
        foreach ((array) ($meta->extra['schema'] ?? []) as $schema) {
            if (is_array($schema)) {
                $schemas[] = $schema;
            }
        }
        foreach ($schemas as $schema) {
            $json = json_encode(['@context' => 'https://schema.org'] + $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
            $html .= "\n".'<script type="application/ld+json">'.$json.'</script>';
        }

        return new HtmlString($html."\n");
    }

    /** Page meta from a model using HasSeo (overrides first, then its defaults). */
    public function applyModel(Model $model): void
    {
        $defaults = method_exists($model, 'seoDefaults') ? (array) $model->seoDefaults() : [];
        $override = $model->relationLoaded('seoMeta') ? $model->getRelation('seoMeta') : (method_exists($model, 'seoMeta') ? $model->seoMeta()->first() : null);
        $meta = page_meta();

        $title = $override instanceof SeoMeta ? $override->getTranslation('title', app()->getLocale(), true) : null;
        $description = $override instanceof SeoMeta ? $override->getTranslation('description', app()->getLocale(), true) : null;

        $meta->title(filled($title) ? (string) $title : ($defaults['title'] ?? null))
            ->description(filled($description) ? (string) $description : ($defaults['description'] ?? null))
            ->image($override instanceof SeoMeta && filled($override->image) ? $override->image : ($defaults['image'] ?? null))
            ->type((string) ($defaults['type'] ?? $meta->type))
            ->dates($defaults['published'] ?? null, $defaults['modified'] ?? null);

        if ($override instanceof SeoMeta) {
            if (filled($override->canonical)) {
                $meta->canonical($override->canonical);
            }
            if ($override->noindex) {
                $meta->noindex();
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function homeSchemas(string $site): array
    {
        $organization = array_filter([
            '@type' => $this->stringSetting('seo.organization.type') ?? 'Organization',
            'name' => $site,
            'url' => url('/'),
            'logo' => ($logo = $this->stringSetting('branding.logos.logo_light')) !== null ? $this->absolute($logo) : null,
            'email' => $this->stringSetting('general.identity.email'),
            'telephone' => $this->stringSetting('general.identity.phone'),
            'address' => $this->stringSetting('general.identity.address'),
            'sameAs' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) setting('seo.organization.same_as', '')) ?: []), fn ($u) => filter_var($u, FILTER_VALIDATE_URL) !== false)) ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        return [
            $organization,
            ['@type' => 'WebSite', 'name' => $site, 'url' => url('/'), 'inLanguage' => Locales::active()],
        ];
    }

    private function isHome(): bool
    {
        $name = Route::currentRouteName();

        return $name === 'home' || $name === Locales::ROUTE_PREFIX.'home';
    }

    /** @param  array<string, string>  $attributes */
    private function tag(string $name, array $attributes): string
    {
        $parts = [];
        foreach ($attributes as $key => $value) {
            $parts[] = $key.'="'.e($value).'"';
        }

        return '<'.$name.' '.implode(' ', $parts).'>';
    }

    private function ogLocale(string $code): string
    {
        $code = str_replace('-', '_', $code);
        if (str_contains($code, '_')) {
            return $code;
        }

        return $code.'_'.match ($code) {
            'en' => 'US', 'ar' => 'SA', 'ms' => 'MY', 'zh' => 'CN', 'ja' => 'JP', 'ko' => 'KR',
            default => strtoupper($code),
        };
    }

    public function absolute(string $url): string
    {
        return preg_match('#^https?://#i', $url) === 1 ? $url : url($url);
    }

    public function translated(string $key): ?string
    {
        $value = setting($key);
        if (is_array($value)) {
            $value = $value[app()->getLocale()] ?? $value[Locales::default()] ?? reset($value);
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function stringSetting(string $key): ?string
    {
        $value = setting($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
