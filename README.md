# Module SEO

SEO for the public front of Digitalku apps: meta, Open Graph, Twitter card, canonical, structured data (JSON-LD),
per-language sitemaps with `hreflang`, `robots.txt`, and per-record SEO fields.

## Features

- **Settings → SEO**: the title format (`{title} · {site}`), the home tagline, the default share description and image
  (per language), the X/Twitter account, Google/Bing/Yandex verification codes, the organization type + official profiles (schema.org).
- **Indexing**: one switch for test sites (every page `noindex`, `robots.txt` disallows everything).
- A dynamic **`/robots.txt`**: blocks `/admin/`, extra lines from the settings (valid rules only), the sitemap address.
  Delete `public/robots.txt` in the app; a static file overrides this route (checked in System Health).
- **`/sitemap.xml`** → `sitemap-{language}-{page}.xml`, containing `xhtml:link` hreflang + `x-default`, cached
  (`dk-seo.sitemap_cache_minutes`), split per `sitemap_per_file` URLs. `php artisan dk:seo:sitemap [--clear]`.
- The home page automatically gets JSON-LD `Organization` + `WebSite` (name, address, phone, email from Settings → General).

## For modules/apps

Page meta (core; applies with or without this module):

```php
page_meta()->title($post->title)->description($post->excerpt)->image($post->cover_url)
    ->type('article')->dates($post->published_at, $post->updated_at)
    ->with('schema', [['@type' => 'NewsArticle', 'headline' => $post->title]]);
```

Pages in the sitemap:

```php
if (class_exists(SitemapRegistry::class)) {
    app(SitemapRegistry::class)->add('news', fn () => News::published()->lazy()->map(
        fn (News $n) => SitemapEntry::url(fn (string $locale) => $n->urlFor($locale)) // null = not available in that language
            ->lastModified($n->updated_at)->changeFrequency('weekly')
    ));
}
// or a named route from Route::dkLocalized(): SitemapEntry::route('pmb')
```

Per-record SEO fields (title/description per language, share image, canonical, noindex):

```php
class Page extends Model { use HasSeo; public function seoDefaults(): array { return ['title' => $this->title]; } }

// form:  [..., SeoFields::section($this->record)]   load: + SeoFields::values($record)   save: SeoFields::save($record, $data)
// display: $page->applySeo();
```

Permission: `seo.settings.manage` (Admin).

## License
AGPL-3.0-only. See `LICENSE`.
