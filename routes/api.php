<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ApiTokenMiddleware;
use App\Models\User;

Route::middleware(ApiTokenMiddleware::class)->get('/profile', function ($request) {
    $user = User::where('api_token', $request->bearerToken())->first();
    return response()->json($user);
})->name('profile');

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');

// List Activities & Goals
Route::prefix('list')->group(function () {
    Route::get('/activity', [ListController::class, 'activities']);
    Route::get('/goal', [ListController::class, 'goals']);
});

Route::middleware(ApiTokenMiddleware::class)->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::post('/dashboard/food', [DashboardController::class, 'storeFood']);
    Route::post('/dashboard/activities', [DashboardController::class, 'storeActivity']);

    Route::get('/history', [HistoryController::class, 'index']);        // semua riwayat
    Route::get('/history/{id}', [HistoryController::class, 'show']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']); 
    Route::post('/profile/change-photo', [ProfileController::class, 'updatePhoto']);
    Route::post('/profile/change-password', [ProfileController::class, 'updatePassword']);
});

