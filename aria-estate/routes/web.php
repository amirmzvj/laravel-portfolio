<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SupportBotController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');
Route::post('/properties/{property}/inquiry', [PropertyController::class, 'inquiry'])->name('properties.inquiry');

Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
Route::post('/properties/{property}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::post('/properties/{property}/compare', [CompareController::class, 'toggle'])->name('compare.toggle');
Route::post('/compare/clear', [CompareController::class, 'clear'])->name('compare.clear');

Route::get('/estimate', EstimateController::class)->name('estimate');

Route::post('/support/ask', SupportBotController::class)
    ->middleware('throttle:60,1')
    ->name('support.ask');

Route::post('/support/rate', [SupportBotController::class, 'rate'])
    ->middleware('throttle:30,1')
    ->name('support.rate');

// Behind-the-scenes bot report (question/unanswered log, handoffs).
// Set SUPPORT_REPORT_TOKEN in .env to require ?token=… in production.
Route::get('/support/report', [SupportBotController::class, 'report'])
    ->name('support.report');

Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'storeContact'])->name('contact.store');
