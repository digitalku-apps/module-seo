<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Modules\Seo\SeoFields;
use Digitalku\Modules\Seo\SeoMeta;
use Digitalku\Modules\Seo\Sitemap\SitemapEntry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Digitalku\Modules\Seo\Tests\Fixtures\Page;
use Digitalku\Modules\Seo\Tests\Fixtures\User;

beforeEach(function () {
    settings()->set('general.identity.name', 'Kampus Kita');
    settings()->set('language.default.locale', 'id');
});

it('renders open graph, twitter, verification and structured data on the home page', function () {
    frontendRoutes();
    settings()->set('seo.general.tagline', ['id' => 'Unggul dan Berkarakter']);
    settings()->set('seo.general.description', ['id' => 'Kampus terbaik di kota.']);
    settings()->set('seo.general.image', '/storage/settings/share.png');
    settings()->set('seo.general.twitter', 'kampuskita');
    settings()->set('seo.verification.google', 'abc123');
    settings()->set('seo.organization.type', 'CollegeOrUniversity');
    settings()->set('seo.organization.same_as', "https://instagram.com/kampuskita\nbukan url");

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<title>Kampus Kita · Unggul dan Berkarakter</title>')
        ->toContain('<meta name="description" content="Kampus terbaik di kota.">')
        ->toContain('<link rel="canonical" href="http://localhost">')
        ->toContain('<meta property="og:image" content="http://localhost/storage/settings/share.png">')
        ->toContain('<meta property="og:locale" content="id_ID">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<meta name="twitter:site" content="@kampuskita">')
        ->toContain('<meta name="google-site-verification" content="abc123">')
        ->toContain('"@type":"CollegeOrUniversity"')
        ->toContain('"sameAs":["https://instagram.com/kampuskita"]')
        ->not->toContain('noindex');
});

it('uses the page meta and the title format on other pages', function () {
    frontendRoutes(fn () => page_meta()->title('Wisuda 2026')->description('Wisuda <b>angkatan</b> 2026')->type('article')
        ->dates(now()->setDate(2026, 11, 30), null)->with('schema', [['@type' => 'Event', 'name' => 'Wisuda']]));
    settings()->set('seo.general.title_format', '{title} | {site}');

    $html = $this->get('/page?utm=1')->assertOk()->getContent();

    expect($html)->toContain('<title>Wisuda 2026 | Kampus Kita</title>')
        ->toContain('<meta property="og:description" content="Wisuda angkatan 2026">')
        ->toContain('<link rel="canonical" href="http://localhost/page">')
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('article:published_time" content="2026-11-30')
        ->toContain('"@type":"Event"')
        ->not->toContain('"@type":"Organization"');
});

it('hides the site from search engines when indexing is off', function () {
    frontendRoutes();
    settings()->set('seo.indexing.indexable', false);

    $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    expect($this->get('/robots.txt')->assertOk()->getContent())->toBe("User-agent: *\nDisallow: /\n");
    $this->get('/sitemap.xml')->assertNotFound();
});

it('serves robots.txt with the admin path, extra rules and the sitemap', function () {
    settings()->set('seo.indexing.robots_extra', "Disallow: /cari\nSitemap: https://evil.test/x.xml\nhalo");

    $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

    expect($robots)->toContain("Disallow: /admin/\n")->toContain("Disallow: /cari\n")
        ->toContain('Sitemap: http://localhost/sitemap.xml')
        ->not->toContain('evil.test')->not->toContain('halo');

    // Extra sitemaps the app serves itself (e.g. a Google News sitemap) are listed too.
    app(SitemapRegistry::class)->extra('news', fn () => 'http://localhost/sitemap-news.xml')->extra('kosong', fn () => null);
    expect($this->get('/robots.txt')->getContent())->toContain("Sitemap: http://localhost/sitemap.xml\nSitemap: http://localhost/sitemap-news.xml\n");
});

it('builds a sitemap per language with hreflang alternates', function () {
    frontendRoutes();
    settings()->set('language.default.active', ['id', 'en']);
    app(SitemapRegistry::class)->add('pages', fn () => [
        SitemapEntry::route('page')->lastModified(now()->setDate(2026, 12, 1)),
        SitemapEntry::url(fn (string $locale) => $locale === 'id' ? url('/berita/wisuda') : null),
    ]);

    $index = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
    expect($index)->toContain('<loc>http://localhost/sitemap-id-1.xml</loc>')->toContain('<loc>http://localhost/sitemap-en-1.xml</loc>');

    $id = $this->get('/sitemap-id-1.xml')->assertOk()->getContent();
    expect($id)->toContain('<loc>http://localhost</loc>')
        ->toContain('<xhtml:link rel="alternate" hreflang="en" href="http://localhost/en"/>')
        ->toContain('<xhtml:link rel="alternate" hreflang="x-default" href="http://localhost"/>')
        ->toContain('<lastmod>2026-12-01</lastmod>')
        ->toContain('<loc>http://localhost/berita/wisuda</loc>');

    $en = $this->get('/sitemap-en-1.xml')->assertOk()->getContent();
    expect($en)->toContain('<loc>http://localhost/en/page</loc>')->not->toContain('berita');

    $this->get('/sitemap-fr-1.xml')->assertNotFound();
    $this->get('/sitemap-id-2.xml')->assertNotFound();
});

it('splits big sitemaps and rebuilds after settings change', function () {
    frontendRoutes();
    config(['dk-seo.sitemap_per_file' => 1]);
    app(SitemapRegistry::class)->add('pages', fn () => [SitemapEntry::route('page')]);

    expect($this->get('/sitemap.xml')->getContent())->toContain('sitemap-id-2.xml');
    $this->get('/sitemap-id-2.xml')->assertOk()->assertSee('http://localhost/page');

    app(SitemapRegistry::class)->add('more', fn () => [SitemapEntry::url(fn () => url('/baru'))]);
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('sitemap-id-3.xml'); // cached
    $this->artisan('dk:seo:sitemap')->assertSuccessful();
    expect($this->get('/sitemap.xml')->getContent())->toContain('sitemap-id-3.xml');
});

it('applies per-record SEO with fallbacks', function () {
    $page = Page::query()->create(['title' => 'Profil Kampus', 'body' => 'Sejarah singkat kampus.']);
    frontendRoutes(fn () => Page::query()->firstOrFail()->applySeo());

    $html = $this->get('/page')->getContent();
    expect($html)->toContain('<title>Profil Kampus · Kampus Kita</title>')->toContain('content="Sejarah singkat kampus."')->toContain('og:type" content="article"');

    SeoFields::save($page, ['seo_title' => ['id' => 'Tentang Kami'], 'seo_description' => ['id' => ''], 'seo_noindex' => true, 'seo_image' => 'seo/x.png']);
    app()->forgetScopedInstances();
    $html = $this->get('/page')->getContent();
    expect($html)->toContain('<title>Tentang Kami · Kampus Kita</title>')->toContain('content="Sejarah singkat kampus."')
        ->toContain('noindex')->toContain('/storage/seo/x.png');

    expect(SeoFields::values($page)['seo_title'])->toBe(['id' => 'Tentang Kami']);
    expect(collect(SeoFields::fields($page))->pluck('name'))->toContain('seo_image_remove');
    SeoFields::save($page, ['seo_image_remove' => true]);
    expect(SeoMeta::query()->count())->toBe(0);

    SeoFields::save($page, ['seo_title' => ['id' => 'X']]);
    $page->delete();
    expect(SeoMeta::query()->count())->toBe(0);
});

it('adds an SEO settings category for admins and reports health', function () {
    $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'email' => 'a@x.test', 'password' => 'Secret123']);
    app(PermissionRegistry::class)->sync();
    $admin->assignRole(PermissionRegistry::ADMIN);
    $admin->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    $this->actingAs($admin)->get(route('dk.admin.settings', ['category' => 'seo']))->assertOk()
        ->assertSee(__('seo::seo.settings.general.title_format'));

    $result = app(HealthRegistry::class)->run()['seo_indexing'];
    expect($result->status->value)->toBe('ok');
    settings()->set('seo.indexing.indexable', false);
    expect(app(HealthRegistry::class)->run()['seo_indexing']->status->value)->toBe('warning');
});
