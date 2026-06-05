<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\CashDrawerController;
use App\Http\Controllers\AuthController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Auth Route (Login)
Route::post('/auth/login', [AuthController::class, 'login']);

// API Routes
Route::apiResource('menus', MenuController::class);
Route::apiResource('categories', CategoryController::class);
Route::apiResource('orders', OrderController::class);
Route::apiResource('payments', PaymentController::class);

// Restaurant Tables (Manajemen Meja)
Route::apiResource('tables', TableController::class);

// Cash Drawer Routes
Route::get('/cash-drawer/active', [CashDrawerController::class, 'getActiveSession']);
Route::post('/cash-drawer/open', [CashDrawerController::class, 'openSession']);
Route::post('/cash-drawer/close', [CashDrawerController::class, 'closeSession']);
Route::post('/cash-drawer/add-cash-sale', [CashDrawerController::class, 'addCashSale']);
Route::get('/cash-drawer/history', [CashDrawerController::class, 'getSessionsHistory']);
Route::get('/cash-drawer/session/{id}', [CashDrawerController::class, 'getSessionDetail']);

// Void / Refund Route
Route::post('/orders/{order}/void-refund', [OrderController::class, 'voidRefundOrder']);

// Midtrans Payment Routes
Route::post('/payments/generate-token', [PaymentController::class, 'generateToken']);
Route::post('/payments/notification', [PaymentController::class, 'handleNotification']);
Route::get('/payments/check-status/{orderId}', [PaymentController::class, 'checkPaymentStatus']);

// Serve upload files through API to support CORS headers (Access-Control-Allow-Origin)
Route::get('uploads/{path}', function ($path) {
    $filePath = public_path('uploads/' . $path);
    if (!file_exists($filePath)) {
        abort(404);
    }
    return response()->file($filePath);
})->where('path', '.*');

// Cross-browser/cross-device Cart Reservations utilizing Laravel Cache
Route::get('/cart-reservations', function () {
    $reservations = Illuminate\Support\Facades\Cache::get('cart_reservations', []);
    
    // Garbage collection: remove reservations older than 15 seconds
    $now = time();
    $activeReservations = [];
    foreach ($reservations as $tabId => $data) {
        if ($now - $data['timestamp'] < 15) {
            $activeReservations[$tabId] = $data;
        }
    }
    
    if (count($reservations) !== count($activeReservations)) {
        Illuminate\Support\Facades\Cache::put('cart_reservations', $activeReservations, 3600);
    }
    
    return response()->json([
        'success' => true,
        'data' => $activeReservations
    ]);
});

Route::post('/cart-reservations', function (Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'tab_id' => 'required|string',
        'cart' => 'nullable|array'
    ]);
    
    $tabId = $validated['tab_id'];
    $cart = $validated['cart'] ?? [];
    
    $reservations = Illuminate\Support\Facades\Cache::get('cart_reservations', []);
    
    if (empty($cart)) {
        unset($reservations[$tabId]);
    } else {
        $reservations[$tabId] = [
            'cart' => $cart,
            'timestamp' => time()
        ];
    }
    
    // Garbage collection: remove reservations older than 15 seconds
    $now = time();
    $activeReservations = [];
    foreach ($reservations as $tId => $data) {
        if ($now - $data['timestamp'] < 15 || $tId === $tabId) {
            $activeReservations[$tId] = $data;
        }
    }
    
    Illuminate\Support\Facades\Cache::put('cart_reservations', $activeReservations, 3600);
    
    return response()->json([
        'success' => true,
        'data' => $activeReservations
    ]);
});

Route::post('/cart-reservations/release', function (Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'tab_id' => 'required|string'
    ]);
    
    $tabId = $validated['tab_id'];
    $reservations = Illuminate\Support\Facades\Cache::get('cart_reservations', []);
    unset($reservations[$tabId]);
    
    Illuminate\Support\Facades\Cache::put('cart_reservations', $reservations, 3600);
    
    return response()->json([
        'success' => true
    ]);
});

