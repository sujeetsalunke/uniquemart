<?php

use App\Http\Controllers\Api\PublicTrackingController;
use App\Http\Controllers\Api\WebsiteCatalogController;
use App\Http\Controllers\Api\WebsiteLeadController;
use App\Http\Middleware\VerifyWebsiteToken;
use Illuminate\Support\Facades\Route;

Route::prefix('public')
    ->middleware([VerifyWebsiteToken::class])
    ->group(function () {
        // Read & Discovery Endpoints (120 req/min per IP)
        Route::middleware('throttle:website-read')->group(function () {
            Route::get('/health', [WebsiteCatalogController::class, 'health']);
            Route::get('/bootstrap', [WebsiteCatalogController::class, 'bootstrap']);
            Route::get('/home', [WebsiteCatalogController::class, 'home']);
            Route::get('/categories', [WebsiteCatalogController::class, 'categories']);
            Route::get('/products', [WebsiteCatalogController::class, 'products']);
            Route::get('/products/search-suggest', [WebsiteCatalogController::class, 'searchSuggest']);
            Route::get('/products/{slug}', [WebsiteCatalogController::class, 'productShow']);

            Route::get('/cms/faqs', [WebsiteCatalogController::class, 'faqs']);
            Route::get('/cms/clients', [WebsiteCatalogController::class, 'clients']);
            Route::get('/cms/catalogs', [WebsiteCatalogController::class, 'catalogs']);
            Route::get('/cms/blogs', [WebsiteCatalogController::class, 'blogs']);
            Route::get('/cms/blogs/{slug}', [WebsiteCatalogController::class, 'blogShow']);
            Route::get('/cms/city/{slug}', [WebsiteCatalogController::class, 'cityShow']);
            Route::get('/cms/sitemap-data', [WebsiteCatalogController::class, 'sitemapData']);
        });

        // Write & Lookup Endpoints (10 req/min per IP)
        Route::post('/website-leads', [WebsiteLeadController::class, 'store'])
            ->middleware('throttle:website-lead');

        Route::post('/track-status', [PublicTrackingController::class, 'lookup'])
            ->middleware('throttle:website-track');
    });
