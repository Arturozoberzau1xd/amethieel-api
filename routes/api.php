<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| PRODUCTOS PÚBLICOS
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
| LOGIN
|--------------------------------------------------------------------------
*/

Route::post('/admin/login', [
    AuthController::class,
    'login',
])->middleware('throttle:5,1');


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

        Route::get('/me', function (Request $request) {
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

    Route::get('/debug-cloudinary', function () {
    return response()->json([
        'environment' => [
            'cloud_name' =>
                !empty(getenv('CLOUDINARY_CLOUD_NAME')),

            'api_key' =>
                !empty(getenv('CLOUDINARY_API_KEY')),

            'api_secret' =>
                !empty(getenv('CLOUDINARY_API_SECRET')),
        ],

        'laravel_config' => [
            'cloud_name' =>
                !empty(config(
                    'services.cloudinary.cloud_name'
                )),

            'api_key' =>
                !empty(config(
                    'services.cloudinary.api_key'
                )),

            'api_secret' =>
                !empty(config(
                    'services.cloudinary.api_secret'
                )),
        ],
    ]);
});