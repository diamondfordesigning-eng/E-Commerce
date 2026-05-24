<?php

namespace App\Http\Controllers;

use App\Models\Cart_Items;
use App\Models\product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartItemsController extends Controller
{
    public function addToCart(Request $request,$productId)
{
    $request->validate([
        'quantity' => 'required|integer|min:1',
    ]);
    $product = product::find($productId);

    if (!$product) {
        return response()->json(['message'=> 'Product not found']);
    }

    DB::transaction(function () use ($request, $productId) {
    $cartItem = Cart_Items::where('user_id', Auth::id())
        ->where('product_id', $productId)
        ->lockForUpdate()
        ->first();

    if ($cartItem) {
        $cartItem->quantity=$request->quantity; 
        $cartItem->save();
    } else {
        Cart_Items::create([
            'user_id' => Auth::id(),
            'product_id' => $productId,
            'quantity' => $request->quantity,
        ]);
    }
    });
    return response()->json(['message'=> 'Product added to cart']);
}

public function showCart() {
    $cartItem = Cart_Items::where('user_id', Auth::id())->get(); 
    return response()->json($cartItem,200);
}

    public function updateCartItem(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer',
            'quantity'   => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {

            $productId = $request->product_id;
            $quantity  = $request->quantity;

            // تأكد أن المنتج موجود
            $product = product::find($productId);
            if (!$product) {
                return response()->json(['error' => 'Product not found'], 404);
            }

            // قفل الصف لمنع التعديل المتزامن
            $cartItem = Cart_Items::where('user_id', Auth::id())
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$cartItem) {
                return response()->json(['error' => 'Cart item not found'], 404);
            }

            $cartItem->quantity = $quantity;
            $cartItem->save();

            return response()->json([
                'message'  => 'Cart item updated successfully',
                'cartItem' => $cartItem
            ]);
        });
    }

    public function deleteCartItem($cartItemId)
    {
        return DB::transaction(function () use ($cartItemId) {

            $cartItem = Cart_Items::lockForUpdate()->find($cartItemId);

            if (!$cartItem) {
                return response()->json(['error' => 'Cart item not found'], 404);
            }

            if ($cartItem->user_id != Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $cartItem->delete();

            return response()->json(['message' => 'Product removed from cart successfully']);
        });
    }
}