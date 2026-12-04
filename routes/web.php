<?php

use Digitalku\Modules\Seo\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('sitemap-{locale}-{page}.xml', [SeoController::class, 'page'])
    ->where(['locale' => '[a-z]{2,3}(?:_[A-Za-z]{2,4})?', 'page' => '[0-9]+'])->name('sitemap.page');
