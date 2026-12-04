<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ShopifyWebhookController;
use App\Http\Controllers\StaffOrderController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminVariantController;
use App\Http\Controllers\AdminPaymentController;
use App\Http\Controllers\AdminProductImageController;
use App\Http\Controllers\OutfitController;

// Estado de la API.
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

// Webhooks externos.
Route::post('/webhooks/shopify/orders', [ShopifyWebhookController::class, 'handle']);

Route::prefix('v1')->group(function () {

    Route::get('/health', function () {
        return response()->json(['status' => 'ok']);
    });

    // Autenticación y recuperación de cuenta.
    Route::prefix('auth')->group(function () {

        Route::middleware('throttle:5,1')->group(function () {

            Route::post('/register', [AuthController::class, 'register']);

            Route::post('/login', [AuthController::class, 'login']);

            Route::post('/forgot-password', [PasswordResetController::class, 'forgot']);

            Route::post('/reset-password', [PasswordResetController::class, 'reset']);

            Route::post('/mfa/verify', [MfaController::class, 'verify']);

            Route::post('/otp/send', [OtpController::class, 'send']);

            Route::post('/otp/verify', [OtpController::class, 'verify']);
        });

        Route::middleware('auth:sanctum')->group(function () {

            Route::post('/logout', [AuthController::class, 'logout']);

            Route::middleware('active')->group(function () {

                Route::get('/me', [AuthController::class, 'me']);

                Route::patch('/me', [AuthController::class, 'updateProfile'])->middleware('role:customer');

                Route::get('/mfa/status', [MfaController::class, 'status']);

                Route::post('/mfa/setup', [MfaController::class, 'setup'])->middleware('throttle:5,1');

                Route::post('/mfa/confirm', [MfaController::class, 'confirm'])->middleware('throttle:5,1');

                Route::post('/mfa/disable', [MfaController::class, 'disable'])->middleware('throttle:5,1');

                Route::post('/mfa/recovery-codes', [MfaController::class, 'regenerateRecoveryCodes'])->middleware('throttle:5,1');

                Route::get('/sessions', [SessionController::class, 'index']);

                Route::delete('/sessions/others', [SessionController::class, 'destroyOthers']);

                Route::delete('/sessions/{id}', [SessionController::class, 'destroy'])->whereNumber('id');
            });
        });
    });

    // Catálogo público.
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/products', [ProductController::class, 'index']);

    Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id');

    Route::get('/variants/{id}/availability', [InventoryController::class, 'availability'])->whereNumber('id');

    // Operaciones autenticadas.
    Route::middleware(['auth:sanctum', 'active'])->group(function () {

        Route::get('/user', [AuthController::class, 'me']);

        // Operaciones del cliente.
        Route::middleware('role:customer')->group(function () {

            // Outfits.
            Route::get('/me/outfits', [OutfitController::class, 'index']);

            Route::post('/me/outfits', [OutfitController::class, 'store']);

            Route::get('/me/outfits/{id}', [OutfitController::class, 'show'])->whereNumber('id');

            Route::patch('/me/outfits/{id}', [OutfitController::class, 'update'])->whereNumber('id');

            Route::delete('/me/outfits/{id}', [OutfitController::class, 'destroy'])->whereNumber('id');

            // Favoritos.
            Route::get('/favorites', [FavoriteController::class, 'index']);

            Route::post('/favorites', [FavoriteController::class, 'store']);

            Route::delete('/favorites/{id}', [FavoriteController::class, 'destroy'])->whereNumber('id');

            // Preferencias
            Route::get('/me/preferences', [PreferenceController::class, 'show']);

            Route::put('/me/preferences', [PreferenceController::class, 'update']);

            // Carrito.
            Route::get('/cart', [CartController::class, 'index']);

            Route::post('/cart/items', [CartController::class, 'store']);

            Route::patch('/cart/items/{id}', [CartController::class, 'update'])->whereNumber('id');

            Route::delete('/cart/items/{id}', [CartController::class, 'destroy'])->whereNumber('id');

            // Pedidos y checkout.
            Route::post('/orders/prepare', [OrderController::class, 'prepare']);

            Route::post('/orders/{ref}/checkout', [CheckoutController::class, 'store']);

            Route::get('/orders/{ref}/status', [OrderController::class, 'status']);

            // Historial de pedidos.
            Route::get('/my/orders', [OrderController::class, 'index']);

            Route::get('/my/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
        });

        // Personal de tienda.
        Route::prefix('staff')->middleware('role:employee')->group(function () {

            Route::get('/orders', [StaffOrderController::class, 'index']);

            Route::patch('/orders/{id}/ready', [StaffOrderController::class, 'ready'])->whereNumber('id');

            Route::patch('/orders/{id}/delivered', [StaffOrderController::class, 'delivered'])->whereNumber('id');
        });

        // Administración.
        Route::prefix('admin')->middleware('role:admin')->group(function () {

            // Productos.
            Route::get('/products', [AdminProductController::class, 'index']);
            Route::post('/products', [AdminProductController::class, 'store']);

            Route::get('/products/{id}', [AdminProductController::class, 'show'])->whereNumber('id');

            Route::patch('/products/{id}', [AdminProductController::class, 'update'])->whereNumber('id');

            Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id');

            // Categorias.
            Route::get('/categories', [AdminCategoryController::class, 'index']);
            Route::post('/categories', [AdminCategoryController::class, 'store']);

            Route::patch('/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id');

            Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id');

            // Variantes.
            Route::get('/variants', [AdminVariantController::class, 'index']);
            Route::post('/variants', [AdminVariantController::class, 'store']);

            Route::patch('/variants/{id}', [AdminVariantController::class, 'update'])->whereNumber('id');

            Route::delete('/variants/{id}', [AdminVariantController::class, 'destroy'])->whereNumber('id');

            // Inventario.
            Route::get('/inventory', [AdminInventoryController::class, 'index']);

            Route::patch('/inventory/{variantId}', [AdminInventoryController::class, 'update'])->whereNumber('variantId');

            Route::get('/inventory/{variantId}/movements', [AdminInventoryController::class, 'movements'])->whereNumber('variantId');

            Route::get('/users', [AdminUserController::class, 'index']);

            Route::post('/users', [AdminUserController::class, 'store']);

            Route::get('/users/{id}', [AdminUserController::class, 'show'])->whereNumber('id');

            Route::patch('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id');

            Route::patch('/users/{id}/role', [AdminUserController::class, 'updateRole'])->whereNumber('id');

            Route::patch('/users/{id}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('id');

            Route::get('/payments', [AdminPaymentController::class, 'index']);

            Route::get('/payments/{id}', [AdminPaymentController::class, 'show'])->whereNumber('id');

            Route::prefix('products/{productId}/images')->whereNumber('productId')->group(function () {
                Route::get('/', [AdminProductImageController::class, 'index']);

                Route::post('/', [AdminProductImageController::class, 'store']);

                Route::patch('/{imageId}', [AdminProductImageController::class, 'update'])->whereNumber('imageId');

                Route::post('/{imageId}/replace', [AdminProductImageController::class, 'replace'])->whereNumber('imageId');

                Route::delete('/{imageId}', [AdminProductImageController::class, 'destroy'])->whereNumber('imageId');
            });
        });
    });
});
