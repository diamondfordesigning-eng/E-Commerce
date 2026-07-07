<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use App\Jobs\SendOrderInvoiceJob;
use App\Models\Cart_Items;
use App\Models\Order;
use App\Models\Product;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    private function log($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->info($message, $data);
    }

    private function logError($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->error($message, $data);
    }

    private function logWarning($file, $message, $data = [])
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path("logs/{$file}.log"),
        ])->warning($message, $data);
    }

    /* ============================
       1) index()
       ============================ */
    public function index()
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("index", "index started", ['user_id' => $userId]);

        $orders = Cache::remember("orders_user_" . $userId, 60, function () use ($userId) {
            return Order::where('user_id', $userId)->get();
        });

        $end = microtime(true);
        $this->log("index", "index finished", [
            'user_id' => $userId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($orders, 200);
    }
/*
public function index() {
    $orders = Order::where('user_id', Auth::id())->get();
    return response()->json($orders,200);
}*/
    /* ============================
       2) storeOrder()
       ============================ */
    public function storeOrder(Request $request)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("storeOrder", "storeOrder started", ['user_id' => $userId]);

        try {
            $lockKey = "lock_user_{$userId}";
            $lock = Cache::lock($lockKey, 10);

            if (!$lock->get()) {
                $end = microtime(true);
                $this->logWarning("storeOrder", "storeOrder locked", [
                    'user_id' => $userId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Another order is being processed'], 429);
            }

            DB::beginTransaction();

            $cartItems = Cart_Items::where('user_id', $userId)->get();

            if ($cartItems->isEmpty()) {
                $end = microtime(true);
                $this->log("storeOrder", "empty cart", [
                    'user_id' => $userId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Your cart is empty'], 400);
            }

            $totalAmount = 0;
            $productsData = [];
            $storeId = null;

            foreach ($cartItems as $cartItem) {
                $product = Product::findOrFail($cartItem->product_id);

                if ($storeId === null) {
                    $storeId = $product->store_id;
                } elseif ($storeId !== $product->store_id) {
                    throw new Exception("Products belong to different stores");
                }
            }

            foreach ($cartItems as $cartItem) {
                $product = Product::lockForUpdate()->findOrFail($cartItem->product_id);

                if ($product->stock_quantity < $cartItem->quantity) {
                    throw new Exception("Insufficient stock for product {$product->id}");
                }

                $totalAmount += $product->price * $cartItem->quantity;

                $productsData[] = [
                    'product_id' => $product->id,
                    'quantity' => $cartItem->quantity
                ];
            }

            $order = Auth::user()->orders()->create([
                'order_date' => now(),
                'total_amount' => $totalAmount,
                'store_id' => $storeId,
                'status' => 'pending',
            ]);

            dispatch(new SendOrderInvoiceJob($order->id));

            foreach ($productsData as $productData) {
                $product = Product::lockForUpdate()->findOrFail($productData['product_id']);
                $order->products()->attach($product->id, ['quantity' => $productData['quantity']]);
                $product->safeDecrementStock($productData['quantity']);
                Cache::forget("product_{$product->id}");
            }

            Cart_Items::where('user_id', $userId)->delete();
            Cache::forget("orders_user_" . $userId);

            DB::commit();

            $end = microtime(true);
            $this->log("storeOrder", "storeOrder success", [
                'user_id' => $userId,
                'order_id' => $order->id,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json([
                'message' => 'Order created successfully',
                'orderId' => $order->id,
                'totalAmount' => $totalAmount
            ], 201);

        } catch (Exception $e) {

            DB::rollBack();

            $end = microtime(true);
            $this->logError("storeOrder", "storeOrder failed", [
                'user_id' => $userId,
                'duration_ms' => ($end - $start) * 1000,
                'error' => $e->getMessage()
            ]);

            return response()->json(['error' => $e->getMessage()], 500);

        } finally {
            optional($lock)->release();
        }
    }

    /* ============================
       3) confirmOrder()
       ============================ */
    public function confirmOrder($orderId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("confirmOrder", "confirmOrder started", [
            'user_id' => $userId,
            'order_id' => $orderId
        ]);

        $order = Order::findOrFail($orderId);

        if ($order->user_id !== $userId) {
            $end = microtime(true);
            $this->logWarning("confirmOrder", "unauthorized", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $order->status = 'confirmed';
        $order->save();
        Cache::forget("orders_user_" . $userId);

        $end = microtime(true);
        $this->log("confirmOrder", "confirmOrder success", [
            'user_id' => $userId,
            'order_id' => $orderId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json(['message' => 'Order confirmed'], 200);
    }

    /* ============================
       4) cancelOrder()
       ============================ */
    public function cancelOrder($orderId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("cancelOrder", "cancelOrder started", [
            'user_id' => $userId,
            'order_id' => $orderId
        ]);

        $order = Auth::user()->orders()->find($orderId);

        if (!$order) {
            $end = microtime(true);
            $this->logWarning("cancelOrder", "not found", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($order->status === 'cancelled') {
            $end = microtime(true);
            $this->log("cancelOrder", "already cancelled", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Order already cancelled'], 400);
        }

        if ($order->status === 'confirmed') {
            $end = microtime(true);
            $this->log("cancelOrder", "cannot cancel confirmed", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Confirmed orders cannot be cancelled'], 400);
        }

        $lockKey = "cancel_order_{$orderId}";
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            $end = microtime(true);
            $this->logWarning("cancelOrder", "locked", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Order is already being cancelled'], 429);
        }

        DB::beginTransaction();
        try {

            foreach ($order->products as $product) {
                $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);
                $lockedProduct->stock_quantity += $product->pivot->quantity;
                $lockedProduct->save();
                Cache::forget("product_{$product->id}");
            }

            $order->status = 'cancelled';
            $order->save();
            Cache::forget("orders_user_" . $userId);

            DB::commit();

            $end = microtime(true);
            $this->log("cancelOrder", "cancelOrder success", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json(['message' => 'Order cancelled'], 201);

        } catch (Exception $e) {

            DB::rollBack();

            $end = microtime(true);
            $this->logError("cancelOrder", "cancelOrder failed", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000,
                'error' => $e->getMessage()
            ]);

            return response()->json(['error' => $e->getMessage()], 500);

        } finally {
            optional($lock)->release();
        }
    }

    /* ============================
       5) updateOrder()
       ============================ */
    public function updateOrder(Request $request, $orderId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("updateOrder", "updateOrder started", [
            'user_id' => $userId,
            'order_id' => $orderId
        ]);

        $validated = $request->validate([
            'products' => 'array',
            'products.*.product_id' => 'exists:products,id',
            'products.*.quantity' => 'integer|min:1',
        ]);

        $lockKey = "lock_order_{$orderId}";
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            $end = microtime(true);
            $this->logWarning("updateOrder", "locked", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Order is being updated'], 429);
        }

        DB::beginTransaction();
        try {

            $order = Order::findOrFail($orderId);

            if ($order->user_id != $userId) {
                $end = microtime(true);
                $this->logWarning("updateOrder", "unauthorized", [
                    'user_id' => $userId,
                    'order_id' => $orderId,
                    'duration_ms' => ($end - $start) * 1000
                ]);
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $oldProducts = $order->products()->withPivot('quantity')->get();

            foreach ($validated['products'] ?? [] as $productData) {

                $product = Product::lockForUpdate()->findOrFail($productData['product_id']);

                $newQuantity = $productData['quantity'];
                $oldQuantity = $oldProducts->firstWhere('id', $product->id)?->pivot->quantity ?? 0;

                $difference = $newQuantity - $oldQuantity;

                if ($difference > 0 && $product->stock_quantity < $difference) {
                    throw new Exception("Insufficient stock for product {$product->id}");
                }
            }

            $order->products()->detach();

            foreach ($validated['products'] ?? [] as $productData) {

                $product = Product::lockForUpdate()->findOrFail($productData['product_id']);

                $newQuantity = $productData['quantity'];
                $oldQuantity = $oldProducts->firstWhere('id', $product->id)?->pivot->quantity ?? 0;

                $difference = $newQuantity - $oldQuantity;

                $order->products()->attach($product->id, ['quantity' => $newQuantity]);

                $product->updateWithOptimisticLock([
                    'stock_quantity' => $product->stock_quantity - $difference
                ]);

                Cache::forget("product_{$product->id}");
            }

            Cache::forget("orders_user_" . $userId);
            DB::commit();

            $end = microtime(true);
            $this->log("updateOrder", "updateOrder success", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json(['message' => 'Order updated'], 200);

        } catch (Exception $e) {

            DB::rollBack();

            $end = microtime(true);
            $this->logError("updateOrder", "updateOrder failed", [
                'user_id' => $userId,
                'order_id' => $orderId,
                'duration_ms' => ($end - $start) * 1000,
                'error' => $e->getMessage()
            ]);

            return response()->json(['error' => $e->getMessage()], 500);

        } finally {
            optional($lock)->release();
        }
    }

    /* ============================
       6) getOrdersAtProduct()
       ============================ */
    public function getOrdersAtProduct($orderId)
    {
        $start = microtime(true);

        $this->log("getOrdersAtProduct", "started", [
            'order_id' => $orderId
        ]);

        $product = Order::findOrFail($orderId)->products;

        $end = microtime(true);
        $this->log("getOrdersAtProduct", "finished", [
            'order_id' => $orderId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($product, 200);
    }
}
