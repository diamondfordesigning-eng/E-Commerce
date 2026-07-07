<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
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
       1) seed()
       ============================ */
    public function seed()
    {
        $start = microtime(true);
        $this->log("seed", "seed started");

        Artisan::call('db:seed', ['--class' => 'Database\Seeders\ProductSeeder']);

        $end = microtime(true);
        $this->log("seed", "seed finished", [
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json(['message' => 'Data seeded successfully']);
    }

    /* ============================
       2) image()
       ============================ */
    public function image()
    {
        $start = microtime(true);
        $this->log("image", "image started");

        $products = Cache::remember('products_list', 60, function () {
            return Product::all();
        });

        foreach ($products as $product) {
            echo '<img src="' . asset($product->image_url) . '" alt="' . $product->product_name . '">';
        }

        $end = microtime(true);
        $this->log("image", "image finished", [
            'duration_ms' => ($end - $start) * 1000
        ]);
    }

    /* ============================
       3) addToFavorites()
       ============================ */
    public function addToFavorites($productId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("addToFavorites", "started", [
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        $product = Product::find($productId);

        if (!$product) {
            $end = microtime(true);
            $this->logWarning("addToFavorites", "product not found", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Product not found'], 422);
        }

        $lock = Cache::lock("favorite_{$userId}_{$productId}", 5);

        if (!$lock->get()) {
            $end = microtime(true);
            $this->logWarning("addToFavorites", "locked", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'This product is already being added'], 429);
        }

        try {
            Auth::user()->favoriteProducts()->syncWithoutDetaching($productId);

            $end = microtime(true);
            $this->log("addToFavorites", "success", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);

            return response()->json(['message' => 'Product added to favorites'], 200);

        } finally {
            optional($lock)->release();
        }
    }

    /* ============================
       4) removeFromFavorites()
       ============================ */
    public function removeFromFavorites($productId)
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("removeFromFavorites", "started", [
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        $product = Product::find($productId);

        if (!$product) {
            $end = microtime(true);
            $this->logWarning("removeFromFavorites", "product not found", [
                'user_id' => $userId,
                'product_id' => $productId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Product not found'], 422);
        }

        Auth::user()->favoriteProducts()->detach($productId);

        $end = microtime(true);
        $this->log("removeFromFavorites", "success", [
            'user_id' => $userId,
            'product_id' => $productId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json(['message' => 'Product removed from favorites'], 200);
    }

    /* ============================
       5) getFavoriteProducts()
       ============================ */
    public function getFavoriteProducts()
    {
        $userId = Auth::id();
        $start = microtime(true);

        $this->log("getFavoriteProducts", "started", ['user_id' => $userId]);

        $favoriteProducts = Auth::user()->favoriteProducts()->get();

        $end = microtime(true);
        $this->log("getFavoriteProducts", "finished", [
            'user_id' => $userId,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($favoriteProducts);
    }

    /* ============================
       6) showProduct()
       ============================ */
    public function showProduct($id)
    {
        $start = microtime(true);

        $this->log("showProduct", "started", ['product_id' => $id]);

       $product = Cache::remember("product_{$id}", 60, function () use ($id) {
            return Product::findOrFail($id);
        });

        $end = microtime(true);
        $this->log("showProduct", "finished", [
            'product_id' => $id,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($product, 200);
    }
}
