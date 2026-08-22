<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [
    AuthController::class,
    'login',
])->middleware('throttle:5,1');

Route::post('/logout', [
    AuthController::class,
    'logout',
])->middleware('auth');