<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\CartController;

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::prefix('v1')->group(function () {

    Route::get('/health', function () {
        return response()->json(['status' => 'ok']);
    });

    Route::prefix('auth')->group(function () {

        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {

            Route::get('/me', [AuthController::class, 'me'])->middleware('active');

            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {

        Route::get('/user', [AuthController::class, 'me']);

        // Favoritos, carrito y pedidos propios.
        Route::middleware('role:customer')->group(function () {

            Route::get('/favorites', [FavoriteController::class, 'index']);

            Route::post('/favorites', [FavoriteController::class, 'store']);

            Route::delete('/favorites/{id}', [FavoriteController::class, 'destroy'])->whereNumber('id');

            // Carrito
            Route::get('/cart', [CartController::class, 'index']);

            Route::post('/cart/items', [CartController::class, 'store']);

            Route::patch('/cart/items/{id}', [CartController::class, 'update'])->whereNumber('id');

            Route::delete('/cart/items/{id}', [CartController::class, 'destroy'])->whereNumber('id');
        });

        // Operaciones del personal de tienda.
        Route::prefix('staff')->middleware('role:employee')->group(function () {
            //
        });

        // Administración del catálogo e inventario.
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            //
        });
    });

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/products', [ProductController::class, 'index']);

    Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id');

    Route::get('/variants/{id}/availability', [InventoryController::class, 'availability'])->whereNumber('id');
});
