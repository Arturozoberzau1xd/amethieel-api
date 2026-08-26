<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| CATÁLOGO PÚBLICO
|--------------------------------------------------------------------------
*/

Route::get('/products', [
    ProductController::class,
    'index',
]);

Route::get('/products/{product}', [
    ProductController::class,
    'show',
]);


/*
|--------------------------------------------------------------------------
| LOGIN ADMIN
|--------------------------------------------------------------------------
*/

Route::post('/admin/login', [
    AuthController::class,
    'login',
])
    ->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| SUPER ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    'superadmin',
])
    ->prefix('admin')
    ->group(function () {

        Route::get('/me', function (
            Request $request
        ) {
            return response()->json([
                'user' => $request->user(),
            ]);
        });

        Route::post('/logout', [
            AuthController::class,
            'logout',
        ]);

        Route::get('/products', [
            ProductController::class,
            'adminIndex',
        ]);

        Route::post('/products', [
            ProductController::class,
            'store',
        ]);

        Route::put('/products/{product}', [
            ProductController::class,
            'update',
        ]);

        Route::patch('/products/{product}', [
            ProductController::class,
            'update',
        ]);

        Route::delete('/products/{product}', [
            ProductController::class,
            'destroy',
        ]);
    });