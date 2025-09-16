<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ApiTokenMiddleware;

Route::middleware(ApiTokenMiddleware::class)->get('/profile', function ($request) {
    $user = \App\Models\User::where('api_token', $request->bearerToken())->first();
    return response()->json($user);
})->name('profile');

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login',    [AuthController::class, 'login'])->name('login');

