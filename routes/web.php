<?php

declare(strict_types=1);

use App\Http\Controllers\AdminAccessLogExportController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\RegisterSellerController;
use App\Http\Controllers\SellerReportExportController;
use App\Http\Controllers\Webhooks\OzonWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');
Route::get('/demo', DemoController::class)->middleware('throttle:10,1')->name('demo');
Route::get('/register', [RegisterSellerController::class, 'create'])->name('register');
Route::post('/register', [RegisterSellerController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');

Route::get('/admin/access-logs/export', AdminAccessLogExportController::class)
    ->middleware('auth')
    ->name('admin.access-logs.export');

Route::post('/seller/{seller:public_id}/goal', \App\Http\Controllers\SellerGoalController::class)
    ->middleware('auth')
    ->name('seller.goal');

Route::get('/seller/{seller:public_id}/webhooks', fn (\App\Models\Seller $seller) => redirect('/seller/'.$seller->public_id.'/events'))
    ->middleware('auth')
    ->name('seller.events.legacy');

Route::get('/seller/{seller:public_id}/reports/export', SellerReportExportController::class)
    ->middleware(['auth', 'throttle:30,1'])
    ->name('seller.reports.export');

Route::post('/webhooks/ozon', OzonWebhookController::class)
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->middleware('throttle:120,1')
    ->name('webhooks.ozon');
