<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Core\Health\Result;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Theme\HeadRegistry;
use Digitalku\Core\Theme\PageMeta;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Digitalku\Modules\Seo\Sitemap\SitemapEntry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;

class SeoServiceProvider extends ModuleServiceProvider
{
    public function name(): string
    {
        return 'seo';
    }

    public function register(): void
    {
        parent::register();

        $this->app->singleton(Seo::class);
        $this->app->singleton(SitemapBuilder::class);
        // The home page of every language; modules add their own pages.
        $this->app->singleton(SitemapRegistry::class, fn () => (new SitemapRegistry)
            ->add('home', fn () => [SitemapEntry::route('home')->changeFrequency('daily')->priority(1.0)]));
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(HeadRegistry::class)
            ->resolving(fn (PageMeta $meta) => app(Seo::class)->fillDefaults($meta))
            ->formatTitleUsing(fn (?string $title, string $site) => app(Seo::class)->formatTitle($title, $site))
            ->add('seo', fn (PageMeta $meta) => app(Seo::class)->render($meta), 10);

        if ($this->app->runningInConsole()) {
            $this->commands([Console\SitemapCommand::class]);
        }
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $permissions->group('seo', 'seo::seo.permissions.group')
            ->resource('settings', ['manage'], 'seo::seo.permissions.settings');
        $permissions->grant(PermissionRegistry::ADMIN, 'seo.settings.manage');
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $key) => "seo::seo.settings.{$key}";
        $flush = fn () => app(SitemapBuilder::class)->flush();

        $settings->category('seo', 'seo::seo.settings.label')->icon('search')->order(45)->permission('seo.settings.manage')
            ->card('general', $l('general.label'), function (Card $c) use ($l) {
                $c->description($l('general.description_help'));
                $c->text('title_format')->label($l('general.title_format'))->help($l('general.title_format_help'))->default('{title} · {site}')
                    ->rules(['required', 'string', 'max:100', 'regex:/\{title\}/']);
                $c->text('tagline')->label($l('general.tagline'))->help($l('general.tagline_help'))->translatable()->rules('nullable|array');
                $c->textarea('description')->label($l('general.description'))->help($l('general.description_field_help'))->translatable()->rules('nullable|array');
                $c->image('image')->label($l('general.image'))->help($l('general.image_help'));
                $c->text('twitter')->label($l('general.twitter'))->help($l('general.twitter_help'))->rules(['nullable', 'string', 'max:30', 'regex:/^@?[A-Za-z0-9_]{1,15}$/']);
                $c->keywords(['seo', 'meta', 'open graph', 'judul', 'title', 'deskripsi']);
            })
            ->card('indexing', $l('indexing.label'), function (Card $c) use ($l, $flush) {
                $c->description($l('indexing.description'));
                $c->toggle('indexable')->label($l('indexing.indexable'))->help($l('indexing.indexable_help'))->default(true);
                $c->toggle('sitemap')->label($l('indexing.sitemap'))->help($l('indexing.sitemap_help'))->default(true);
                $c->textarea('robots_extra')->label($l('indexing.robots_extra'))->help($l('indexing.robots_extra_help'))->rules('nullable|string|max:2000');
                $c->keywords(['robots', 'sitemap', 'index', 'google']);
                $c->saved($flush);
            })
            ->card('verification', $l('verification.label'), function (Card $c) use ($l) {
                $c->description($l('verification.description'));
                foreach (['google', 'bing', 'yandex'] as $engine) {
                    $c->text($engine)->label($l('verification.'.$engine))->rules(['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-=.]+$/']);
                }
                $c->keywords(['search console', 'webmaster', 'verifikasi', 'verification']);
            })
            ->card('organization', $l('organization.label'), function (Card $c) use ($l) {
                $c->description($l('organization.description'));
                $c->select('type')->label($l('organization.type'))->default('Organization')
                    ->options(fn () => collect((array) config('dk-seo.organization_types'))->mapWithKeys(fn ($t) => [$t => $t])->all())
                    ->rules('required|string|max:60');
                $c->textarea('same_as')->label($l('organization.same_as'))->help($l('organization.same_as_help'))->rules('nullable|string|max:2000');
                $c->keywords(['schema', 'json-ld', 'structured data', 'organisasi']);
            });
    }

    public function health(HealthRegistry $health): void
    {
        $health->group('seo', 'seo::seo.health.group', 80)
            ->check('seo_indexing', 'seo', 'seo::seo.health.indexing', function (): Result {
                $url = route('dk.admin.settings', ['category' => 'seo']);
                if (! (bool) setting('seo.indexing.indexable', true)) {
                    return Result::warning(__('seo::seo.health.noindex'), __('seo::seo.health.noindex_help'), $url);
                }
                if (is_file(public_path('robots.txt'))) {
                    return Result::warning(__('seo::seo.health.static_robots'), __('seo::seo.health.static_robots_help'));
                }
                if (! (bool) setting('seo.indexing.sitemap', true)) {
                    return Result::warning(__('seo::seo.health.no_sitemap'), null, $url);
                }

                return Result::ok(__('seo::seo.health.ok', ['url' => route('dk.seo.sitemap')]));
            });
    }
}
