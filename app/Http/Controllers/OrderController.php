<?php

namespace App\Http\Controllers;
use App\Jobs\SendOrderInvoiceJob;
use App\Models\Cart_Items;
use App\Models\Order;
use App\Models\product;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index() {
        $orders = Order::where('user_id', Auth::id())->get(); 
        return response()->json($orders,200);
    }
    public function storeOrder(Request $request)
    {

        DB::beginTransaction();
        try {
            $cartItems = Cart_Items::where('user_id', Auth::id())->get();

            if ($cartItems->isEmpty()) {
                return response()->json(['error' => 'Your cart is empty'], 400);
            }
             $totalAmount = 0;
             $productsData = [];
             $storeId = null; // Initialize storeId

              foreach ($cartItems as $cartItem) {
              $product = Product::findOrFail($cartItem->product_id);
              if ($storeId === null) {
             $storeId = $product->store_id;
             } elseif ($storeId !== $product->store_id) {
                 throw new Exception("Products in cart belong to different stores.");
             }
             }


         if ($storeId === null) {
             throw new Exception("Could not determine store ID from cart items.");
             }


            foreach ($cartItems as $cartItem) {
                  //// Transaction + Row Lock ليمنع اي جلسة من قراءة نفس الصف حتى تنتهي المعاملةاستخدمنا 
               $product = Product::lockForUpdate()->findOrFail($cartItem->product_id);
                $quantity = $cartItem->quantity;

                if ($product->stock_quantity < $quantity) {
                    throw new \Exception("Insufficient stock for product ID: {$product->id}");
                }

                $totalAmount += $product->price * $quantity; //حساب السعر هنا
                $productsData[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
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
                $product = Product::findOrFail($productData['product_id']);
                $order->products()->attach($product->id, ['quantity' => $productData['quantity']]);
                $product->safeDecrementStock($productData['quantity']);
            }

            Cart_Items::where('user_id', Auth::id())->delete();

            DB::commit();
            return response()->json(['message' => 'Order created successfully, status: pending', 'orderId' => $order->id, 'totalAmount' => $totalAmount], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

        public function confirmOrder( $orderId)
        {
            $order = Order::findOrFail($orderId);
    
            if (Auth::id() !== $order->user_id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
    
            $order->status = 'confirmed';
            $order->save();
    
            return response()->json(['message' => 'Order confirmed successfully'], 200);
        }
    
    
        public function cancelOrder($orderId)
        {
        
            $user = Auth::user();
            $order = $user->orders()->find($orderId);
        
            if (!$order) {
                return response()->json(['message' => 'Order not fund'], 404);
            }
        
            DB::beginTransaction();
            try {
        
        $products = $order->products;
        /*
        foreach ($products as $product) {
            /////حتى لا يحدث تضارب عند ارجاع المخزون
        $product = Product::lockForUpdate()->findOrFail($product->id);

        }
    */
        foreach ($products as $product) {
    $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);
    $lockedProduct->stock_quantity += $product->pivot->quantity;
    $lockedProduct->save();
}

                $order->status = 'cancelled';
                $order->save();
                
                DB::commit();
                return response()->json(['message' => 'Order cancelled successfully'], 201);
            } catch (Exception $e) {
                DB::rollBack();
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }
        
        public function updateOrder(Request $request, $orderId)
        {
            $validated = $request->validate([
                'products' => 'array',
                'products.*.product_id' => 'exists:products,id',
                'products.*.quantity' => 'integer|min:1',
            ]);
        
            DB::beginTransaction();
            try {
                $order = Order::findOrFail($orderId);

                if ($order->user_id != Auth::id()) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
        
                $oldProducts = $order->products()->withPivot('quantity')->get();
        
                $order->products()->detach();

                foreach ($validated['products'] ?? [] as $productData) {
                   ///// تحديث الطلب قد يغير المخزون
                $product = Product::lockForUpdate()->findOrFail($productData['product_id']);

                    $newQuantity = $productData['quantity'];
        
                    // حساب الفرق في الكمية
                    $oldQuantity = $oldProducts->firstWhere('id', $product->id)?->pivot->quantity ?? 0;
                    $quantityDifference = $newQuantity - $oldQuantity;
        
        /*
                    if ($product->stock_quantity < $newQuantity) {
                        throw new \Exception("Insufficient stock for product ID: {$product->id}");
                    }
        */
                    if ($quantityDifference > 0 && $product->stock_quantity < $quantityDifference) {
    throw new \Exception("Insufficient stock for product ID: {$product->id}");
}

                    $order->products()->attach($product->id, ['quantity' => $newQuantity]);
        
                    $product->safeDecrementStock($quantityDifference);
        
        
                }
        
                DB::commit();
                return response()->json(['message' => 'Order updated successfully'], 200);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }
        
    public function getOrdersAtProduct($orderId) 
    {
         $product=Order::findorfail($orderId)->products;
         return response()->json($product,200);
    }
}
