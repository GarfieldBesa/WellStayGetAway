<?php

use App\Http\Controllers\Admin\AirbnbListingController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChannelCalendarController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\OtaSyncListingController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\ICalExportController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

// Public Vue 3 Storefront SPA (Single-Domain Production Mode)
Route::get('/', SpaController::class)->name('storefront.home');
Route::get('/properties/{slug}', SpaController::class)
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('storefront.property');

// Public RFC 5545 iCal export feed (paste this URL into Airbnb, Agoda, Booking.com, Expedia, Vrbo)
Route::get('/ical/properties/{slug}/{token}.ics', [ICalExportController::class, 'show'])
    ->name('ical.export');

// Serve uploaded listing images directly from public storage (avoids Laravel 12 signed /storage route & needs no symlink)
Route::get('/media/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('public.media');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::resource('properties', PropertyController::class)->except(['show']);
        Route::get('/ota/create', [AirbnbListingController::class, 'create'])
            ->name('ota.create');
        Route::post('/ota', [AirbnbListingController::class, 'store'])
            ->name('ota.store');
        Route::get('/airbnb/create', [AirbnbListingController::class, 'create'])
            ->name('airbnb.create');
        Route::post('/airbnb', [AirbnbListingController::class, 'store'])
            ->name('airbnb.store');
        Route::patch('/properties/{property}/featured', [PropertyController::class, 'toggleFeatured'])
            ->name('properties.toggle-featured');
        Route::patch('/properties/{property}/status', [PropertyController::class, 'updateStatus'])
            ->name('properties.status');

        // OTA-Only Listings (Calendar Sync Without Public Frontend Visibility)
        Route::get('/ota-sync', [OtaSyncListingController::class, 'index'])
            ->name('ota-sync.index');
        Route::get('/ota-sync/create', [OtaSyncListingController::class, 'create'])
            ->name('ota-sync.create');
        Route::post('/ota-sync', [OtaSyncListingController::class, 'store'])
            ->name('ota-sync.store');
        Route::get('/ota-sync/{property}/edit', [OtaSyncListingController::class, 'edit'])
            ->name('ota-sync.edit');
        Route::put('/ota-sync/{property}', [OtaSyncListingController::class, 'update'])
            ->name('ota-sync.update');
        Route::post('/ota-sync/{property}/sync', [OtaSyncListingController::class, 'sync'])
            ->name('ota-sync.sync');
        Route::patch('/ota-sync/{property}/promote', [OtaSyncListingController::class, 'promote'])
            ->name('ota-sync.promote');
        Route::delete('/ota-sync/{property}', [OtaSyncListingController::class, 'destroy'])
            ->name('ota-sync.destroy');

        // Multi-Channel Sync & Availability Calendar
        Route::get('/calendar', [ChannelCalendarController::class, 'masterCalendar'])
            ->name('calendar.master');
        Route::post('/calendar/sync-all', [ChannelCalendarController::class, 'syncAll'])
            ->name('calendar.sync-all');
        Route::get('/properties/{property}/calendar', [ChannelCalendarController::class, 'propertyCalendar'])
            ->name('properties.calendar');
        Route::post('/properties/{property}/channels', [ChannelCalendarController::class, 'storeConnection'])
            ->name('properties.channels.store');
        Route::put('/channels/{channelConnection}', [ChannelCalendarController::class, 'updateConnection'])
            ->name('channels.update');
        Route::post('/channels/{channelConnection}/sync', [ChannelCalendarController::class, 'syncConnection'])
            ->name('channels.sync');
        Route::post('/channels/{channelConnection}/import-ics', [ChannelCalendarController::class, 'importRawIcs'])
            ->name('channels.import-ics');
        Route::delete('/channels/{channelConnection}', [ChannelCalendarController::class, 'destroyConnection'])
            ->name('channels.destroy');
        Route::post('/properties/{property}/blocks', [ChannelCalendarController::class, 'storeBlock'])
            ->name('properties.blocks.store');
        Route::delete('/blocks/{calendarBlock}', [ChannelCalendarController::class, 'destroyBlock'])
            ->name('blocks.destroy');

        Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->name('inquiries.show');
        Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
        Route::delete('/inquiries/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');
    });
});
