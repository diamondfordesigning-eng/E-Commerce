<?php

use App\Http\Controllers\CartItemsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Jobs\DailySalesReportJob;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/send_code',[UserController::class,'sendVerificationCode']);
Route::post('/check_code',[UserController::class,'verifyCode']);
Route::post('/register',[UserController::class,'register']);
Route::post('/login',[UserController::class,'login']);
Route::post('/logout',[UserController::class,'logout'])->middleware('auth:sanctum');


Route::post('/seed',[StoreController::class,'seed']);
Route::get('/image',[StoreController::class,'image']);
Route::get('/stores',[StoreController::class,'index']);

Route::post('/seedpro',[ProductController::class,'seed']);
Route::get('/imagepro',[ProductController::class,'image']);
Route::get('/stores/{storeId}/products', [StoreController::class, 'showProducts']);

Route::post('/profile',[ProfileController::class,'store']);
Route::get('/profile_index',[ProfileController::class,'index']);
Route::post('/profile_update/{id}',[ProfileController::class,'update']);
Route::delete('/profile_destroy/{id}',[ProfileController::class,'destroy']);

Route::post('products/{id}/favorite',[ProductController::class,'addToFavorites']);
Route::delete('products/{id}/favorite_delete',[ProductController::class,'removeFromFavorites']);
Route::get('products/{id}/favorite_show',[ProductController::class,'getFavoriteProducts']);


// عرض تفاصيل المنتج
Route::get('/products/{product}', [ProductController::class, 'showProduct']);
Route::middleware(['auth:sanctum'])
    ->post('/cart/add/{productId}', [CartItemsController::class, 'addToCart']);


//Route::post('/cart/{productId}', [CartItemsController::class, 'addToCart'])->middleware('auth:sanctum');
Route::get('/cart', [CartItemsController::class, 'showCart'])->middleware('auth:sanctum');
Route::middleware('auth:sanctum','throttle:30,1')->post('/cart/update', [CartItemsController::class, 'updateCartItem']);

//Route::put('/cart', [CartItemsController::class, 'updateCartItem'])->middleware('auth:sanctum');
Route::delete('/cart/{cartItemId}', [CartItemsController::class, 'deleteCartItem'])->middleware('auth:sanctum');


Route::get('/orders', [OrderController::class, 'index'])->middleware('auth:sanctum'); // لمعاينة جميع الطلبات
//Route::post('/orders', [OrderController::class, 'storeOrder'])->middleware('auth:sanctum'); // لإنشاء طلب جديد
Route::middleware('auth:sanctum')->post('/order', [OrderController::class, 'storeOrder']);

Route::middleware('auth:sanctum','throttle:10,1')->post('/order/cancel/{id}', [OrderController::class, 'cancelOrder']);

//Route::get('/orders/{order}/cancel', [OrderController::class, 'cancelOrder'])->middleware('auth:sanctum'); // لإلغاء طلب معين
Route::middleware('auth:sanctum')->post('/order/update/{id}', [OrderController::class, 'updateOrder']);

//Route::put('/orders/{orderId}', [OrderController::class, 'updateOrder'])->middleware('auth:sanctum');
Route::patch('/orders/{orderId}/confirm', [OrderController::class, 'confirmOrder'])->middleware('auth:sanctum');


Route::get('/user/{id}/profile',[UserController::class,'show']);
Route::get('/order/{id}/product',[OrderController::class,'getOrdersAtProduct']);
Route::get('/user/{id}/orders',[UserController::class,'getusersorders']);

Route::get('/daily-report', function () {

    dispatch(new DailySalesReportJob());

    return response()->json([
        'message' => 'Daily report started in background'
    ]);

});

Route::get('/daily-reports', function () {

    for ($i = 0; $i < 10; $i++) {

        dispatch(new DailySalesReportJob());

    }

    return response()->json([
        'message' => '10 Jobs dispatched successfully'
    ]);

});
Route::post('/test-stock/{product}', function (\App\Models\Product $product) {

    $product->safeDecrementStock(1);

    return response()->json([
        'stock' => $product->fresh()->stock_quantity
    ]);
});
Route::get('/reset-stock', function () {

    \App\Models\Product::where('id', 1)
        ->update([
            'stock_quantity' => 20
        ]);

    return response()->json([
        'message' => 'Stock Reset Successfully'
    ]);
});