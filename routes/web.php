<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\MainSiteController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PhoneNumberController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReserveNow;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->withoutMiddleware('web')->name('sitemap');

Route::get('/storage/thumbs/{width}/{path}.{format}', [ImageController::class, 'show'])
    ->where(['width' => '[0-9]+', 'path' => '.+', 'format' => 'webp|jpg'])
    ->withoutMiddleware('web')
    ->name('image.thumb');

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


Route::middleware('auth')->group(function () {
    Route::post('/rate', [RatingController::class, 'store']);
});

Route::get('/ratings/{site_id}', [RatingController::class, 'get']);

Route::post('/reserve', [ReservationController::class, 'store'])->middleware('throttle:20,1')->name('reserve.store');

Route::group([
    'prefix' => '{locale?}',
    'where' => ['locale' => 'ar|en'],
    'middleware' => 'setLocale'
], function () {

    Route::get('reserve-now', [ReserveNow::class, 'index'])->name('reservation');

    Route::get('/', [MainSiteController::class, 'index'])->name('main.index');

    Route::post('/contact/send', [ContactController::class, 'send'])->middleware('throttle:20,1')->name('contact.send');

    Route::prefix('customer')->group(function () {
        Route::get('/{station}', [PhoneNumberController::class, 'show'])->name('customer.form');
        Route::post('/{station}', [PhoneNumberController::class, 'store'])->middleware('throttle:20,1')->name('customer.store');
        Route::get('/{station}/follow', [PhoneNumberController::class, 'follow'])->name('customer.follow');
    });

    Route::middleware(['web'])->group(function () {
        Route::get('/page/{slug}', [PageController::class, 'page'])->name('page.content');
    });

    Route::middleware(['web', 'resolve.site'])->group(function () {
        Route::get('/{slug}/{page?}', [PageController::class, 'show'])->name('site.page');
    });
});

// Runs the usual web middleware for unknown addresses, so the 404 page knows who is logged in.
Route::fallback(fn () => abort(404));
