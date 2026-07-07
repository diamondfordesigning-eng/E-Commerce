<?php

namespace App\Http\Controllers;

use App\Models\Cart_Items;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CartItemsController extends Controller
{
    private function log($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->info($message, $data);
    }

    private function logWarning($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->warning($message, $data);
    }

    private function logError($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->error($message, $data);
    }

    /* ============================
       1) addToCart()
       ============================ */
    public function addToCart(Request $request, $productId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("addToCart", "addToCart started", [
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        try {

            DB::transaction(function () use ($request, $productId, $userId) {

                $product = Product::lockForUpdate()->findOrFail($productId);

                if ($request->quantity > $product->stock_quantity) {
                    throw new \Exception('Requested quantity exceeds available stock');
                }

                $cartItem = Cart_Items::where('user_id', $userId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                if ($cartItem) {
                    $cartItem->quantity = $request->quantity;
                    $cartItem->save();
                } else {
                    Cart_Items::create([
                        'user_id'    => $userId,
                        'product_id' => $productId,
                        'quantity'   => $request->quantity,
                    ]);
                }
            });

            $end = microtime(true);
            $this->log("addToCart", "addToCart success", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json(['message' => 'Product added to cart successfully'], 200);

        } catch (\Exception $e) {

            $end = microtime(true);
            $this->logError("addToCart", "addToCart failed", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000,
                'error' => $e->getMessage()
            ]);

            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /* ============================
       2) showCart()
       ============================ */
    public function showCart()
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("showCart", "showCart started", ['user_id' => $userId]);

        $cartItems = Cart_Items::where('user_id', $userId)->get();

        $end = microtime(true);
        $this->log("showCart", "showCart finished", [
            'user_id' => $userId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($cartItems, 200);
    }

    /* ============================
       3) updateCartItem()
       ============================ */
    public function updateCartItem(Request $request)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("updateCartItem", "updateCartItem started", [
            'user_id' => $userId,
            'product_id' => $request->product_id
        ]);

        $request->validate([
            'product_id' => 'required|integer',
            'quantity'   => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $userId, $start) {

            $productId = $request->product_id;
            $quantity  = $request->quantity;

            $product = Product::lockForUpdate()->find($productId);

            if (!$product) {
                $end = microtime(true);
                $this->logWarning("updateCartItem", "product not found", [
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Product not found'], 404);
            }

            if ($quantity > $product->stock_quantity) {
                $end = microtime(true);
                $this->logWarning("updateCartItem", "quantity exceeds stock", [
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Requested quantity exceeds available stock'], 400);
            }

            $cartItem = Cart_Items::where('user_id', $userId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$cartItem) {
                $end = microtime(true);
                $this->logWarning("updateCartItem", "cart item not found", [
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Cart item not found'], 404);
            }

            $cartItem->quantity = $quantity;
            $cartItem->save();

            $end = microtime(true);
            $this->log("updateCartItem", "updateCartItem success", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json([
                'message'  => 'Cart item updated successfully',
                'cartItem' => $cartItem
            ], 200);
        });
    }

    /* ============================
       4) deleteCartItem()
       ============================ */
    public function deleteCartItem($cartItemId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("deleteCartItem", "deleteCartItem started", [
            'user_id' => $userId,
            'cart_item_id' => $cartItemId
        ]);

        return DB::transaction(function () use ($cartItemId, $userId, $start) {

            $cartItem = Cart_Items::lockForUpdate()->find($cartItemId);

            if (!$cartItem) {
                $end = microtime(true);
                $this->logWarning("deleteCartItem", "not found", [
                    'user_id' => $userId,
                    'cart_item_id' => $cartItemId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Cart item not found'], 404);
            }

            if ($cartItem->user_id != $userId) {
                $end = microtime(true);
                $this->logWarning("deleteCartItem", "unauthorized", [
                    'user_id' => $userId,
                    'cart_item_id' => $cartItemId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $cartItem->delete();

            $end = microtime(true);
            $this->log("deleteCartItem", "deleteCartItem success", [
                'user_id' => $userId,
                'cart_item_id' => $cartItemId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json(['message' => 'Product removed from cart successfully']);
        });
    }
}
