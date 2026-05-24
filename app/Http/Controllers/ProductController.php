<?php

namespace App\Http\Controllers;

use App\Models\product;
use App\Models\store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function seed()
    {
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\ProductSeeder']);
        return response()->json(['message' => 'Data seeded successfully']);
    }

    public function image()
    {
        $products = product::all();

        foreach ($products as $product) {
            echo '<img src="' . asset($product->image_url) . '" alt="' . $product->product_name . '">';
        }
    }

    public function addToFavorites($productId)
    {
        $product = product::find($productId);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 422);
        }

        Auth::user()->favoriteProducts()->syncWithoutDetaching($productId);

        return response()->json(['message' => 'Product added to favorites'], 200);
    }

    public function removeFromFavorites($productId)
    {
        $product = product::find($productId);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 422);
        }

        Auth::user()->favoriteProducts()->detach($productId);

        return response()->json(['message' => 'Product removed from favorites'], 200);
    }

    public function getFavoriteProducts()
    {
        $favoriteProducts = Auth::user()->favoriteProducts()->get();

        return response()->json($favoriteProducts);
    }
}
