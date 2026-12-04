<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo\Console;

use Digitalku\Core\Localization\Locales;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Illuminate\Console\Command;

class SitemapCommand extends Command
{
    protected $signature = 'dk:seo:sitemap {--clear : Only forget the cached sitemap}';

    protected $description = 'Rebuild (or clear) the cached sitemap';

    public function handle(SitemapBuilder $builder): int
    {
        $builder->flush();
        if ($this->option('clear')) {
            $this->info(__('seo::seo.console.cleared'));

            return self::SUCCESS;
        }
        foreach (Locales::active() as $locale) {
            $this->line(__('seo::seo.console.built', ['locale' => $locale, 'count' => count($builder->urls($locale))]));
        }

        return self::SUCCESS;
    }
}
