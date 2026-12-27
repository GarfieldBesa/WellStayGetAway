<?php

use App\Http\Controllers\Api\ChannelWebhookController;
use App\Http\Controllers\Api\InquiryApiController;
use App\Http\Controllers\Api\PropertyApiController;
use Illuminate\Support\Facades\Route;

Route::get('/stats', [PropertyApiController::class, 'stats']);
Route::get('/properties', [PropertyApiController::class, 'index']);
Route::get('/properties/{slug}', [PropertyApiController::class, 'show']);
Route::get('/properties/{slug}/availability', [PropertyApiController::class, 'availability']);
Route::post('/inquiries', [InquiryApiController::class, 'store']);

// Real-time OTA Webhook endpoint (Airbnb, Booking.com, Vrbo, or external channel bridge)
Route::post('/webhooks/channels/{webhookToken}', [ChannelWebhookController::class, 'handle'])
    ->name('api.webhooks.channels');
