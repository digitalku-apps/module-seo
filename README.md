# Module SEO

SEO untuk halaman depan app Digitalku: meta, Open Graph, Twitter card, canonical, data terstruktur (JSON-LD),
sitemap per bahasa dengan `hreflang`, `robots.txt`, dan field SEO per data.

## Fitur

- **Pengaturan → SEO**: format judul (`{title} · {site}`), slogan beranda, deskripsi dan gambar bagikan bawaan
  (per bahasa), akun X/Twitter, kode verifikasi Google/Bing/Yandex, jenis organisasi + profil resmi (schema.org).
- **Pengindeksan**: satu sakelar untuk situs uji coba (semua halaman `noindex`, `robots.txt` menolak semua).
- **`/robots.txt`** dinamis: menutup `/admin/`, baris tambahan dari pengaturan (hanya aturan yang valid), alamat sitemap.
  Hapus `public/robots.txt` di app; file statis menimpa route ini (dicek di Kesehatan sistem).
- **`/sitemap.xml`** → `sitemap-{bahasa}-{halaman}.xml`, berisi `xhtml:link` hreflang + `x-default`, di-cache
  (`dk-seo.sitemap_cache_minutes`), dipecah per `sitemap_per_file` URL. `php artisan dk:seo:sitemap [--clear]`.
- Beranda otomatis mendapat JSON-LD `Organization` + `WebSite` (nama, alamat, telepon, email dari Pengaturan → Umum).

## Untuk modul/app

Meta halaman (core, berlaku dengan atau tanpa modul ini):

```php
page_meta()->title($post->title)->description($post->excerpt)->image($post->cover_url)
    ->type('article')->dates($post->published_at, $post->updated_at)
    ->with('schema', [['@type' => 'NewsArticle', 'headline' => $post->title]]);
```

Halaman di sitemap:

```php
if (class_exists(SitemapRegistry::class)) {
    app(SitemapRegistry::class)->add('news', fn () => News::published()->lazy()->map(
        fn (News $n) => SitemapEntry::url(fn (string $locale) => $n->urlFor($locale)) // null = tidak ada di bahasa itu
            ->lastModified($n->updated_at)->changeFrequency('weekly')
    ));
}
// atau rute bernama dari Route::dkLocalized(): SitemapEntry::route('pmb')
```

Field SEO per data (judul/deskripsi per bahasa, gambar bagikan, canonical, noindex):

```php
class Page extends Model { use HasSeo; public function seoDefaults(): array { return ['title' => $this->title]; } }

// form:  [..., SeoFields::section($this->record)]   load: + SeoFields::values($record)   save: SeoFields::save($record, $data)
// tampil: $page->applySeo();
```

Izin: `seo.settings.manage` (Admin).

## Lisensi
AGPL-3.0-only + syarat atribusi Pasal 7(b). Lihat `LICENSE`.
