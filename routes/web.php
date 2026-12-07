<?php

use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

// Один маршрут: GET показує сторінку, POST підбирає фільм.
Route::match(['get', 'post'], '/', RecommendationController::class)->name('recommendations');
