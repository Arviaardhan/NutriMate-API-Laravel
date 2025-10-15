<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SmartMealController;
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
    Route::put('/dashboard/food/{idFood}', [DashboardController::class, 'updateFood']);
    Route::delete('/dashboard/food/{idFood}', [DashboardController::class, 'deleteFood']);

    Route::post('/dashboard/activities', [DashboardController::class, 'storeActivity']);
    Route::put('/dashboard/activities/{idActivity}', [DashboardController::class, 'updateActivity']);
    Route::delete('/dashboard/activities/{idActivity}', [DashboardController::class, 'deleteActivity']);

    Route::get('/history', [HistoryController::class, 'index']);        
    Route::get('/history/{id}', [HistoryController::class, 'show']);

    Route::prefix('smart-meal')->group(function () {
        Route::get('/all', [SmartMealController::class, 'index']);
        Route::get('/{idMeal}', [SmartMealController::class, 'show']);
        Route::post('/save-meal', [SmartMealController::class, 'storeMeal']);
        Route::put('/edit-meal/{idMeal}', [SmartMealController::class, 'updateMeal']);
        Route::delete('/delete-meal/{idMeal}', [SmartMealController::class, 'destroyMeal']);
    });

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/edit-profile', [ProfileController::class, 'update']); 
    Route::put('/profile/change-photo', [ProfileController::class, 'updatePhoto']);
    Route::put('/profile/change-password', [ProfileController::class, 'updatePassword']);

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
