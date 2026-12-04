<?php

use Digitalku\Modules\Seo\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** Frontend routes like an app: home + a page, in every language. */
function frontendRoutes(?Closure $page = null): void
{
    Route::middleware('web')->group(function () use ($page) {
        Route::dkLocalized(function () use ($page) {
            Route::get('/', fn () => Blade::render('<html><head><x-dk::theme.head /></head><body>home</body></html>'))->name('home');
            Route::get('/page', function () use ($page) {
                $page?->__invoke();

                return Blade::render('<html><head><x-dk::theme.head /></head><body>page</body></html>');
            })->name('page');
        });
    });
}
