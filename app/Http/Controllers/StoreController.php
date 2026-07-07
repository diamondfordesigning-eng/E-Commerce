<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class StoreController extends Controller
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
       1) store()
       ============================ */
    public function store(Request $request)
    {
        $start = microtime(true);

        $this->log("store_store", "store() started", [
            'store_name' => $request->store_name
        ]);

        $request->validate([
            'store_name'  => 'required|string|max:255',
            'description' => 'required|string',
            'location'    => 'required|string',
            'image'       => 'required|string',
        ]);

        $store = Store::create([
            'store_name'  => $request->store_name,
            'description' => $request->description,
            'location'    => $request->location,
            'image'       => $request->image,
        ]);

        $end = microtime(true);
        $this->log("store_store", "store() success", [
            'store_id' => $store->id,
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($store, 201);
    }

    /* ============================
       2) seed()
       ============================ */
    public function seed()
    {
        $start = microtime(true);

        $this->log("store_seed", "storeSeeder started");

        Artisan::call('db:seed', ['--class' => 'Database\Seeders\StoreSeeder']);

        $end = microtime(true);
        $this->log("store_seed", "storeSeeder finished", [
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json(['message' => 'Data seeded successfully']);
    }

    /* ============================
       3) image()
       ============================ */
    public function image()
    {
        $start = microtime(true);

        $this->log("store_image", "image() started");

        $stores = Store::all();

        foreach ($stores as $store) {
            echo '<img src="' . asset($store->image) . '" alt="' . $store->store_name . '">';
        }

        $end = microtime(true);
        $this->log("store_image", "image() finished", [
            'duration_ms' => ($end - $start) * 1000
        ]);
    }

    /* ============================
       4) index()
       ============================ */
    public function index()
    {
        $start = microtime(true);

        $this->log("store_index", "index() started");

        $stores = Cache::remember('stores_list', 60, function () {
            return Store::all();
        });

        $end = microtime(true);
        $this->log("store_index", "index() finished", [
            'count' => count($stores),
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($stores);
    }

    /* ============================
       5) showProducts()
       ============================ */
    public function showProducts($storeId)
    {
        $start = microtime(true);

        $this->log("store_showProducts", "showProducts() started", [
            'store_id' => $storeId
        ]);

        $store = Cache::remember("store_{$storeId}", 60, function () use ($storeId) {
            return Store::with('products')->find($storeId);
        });

        if (!$store) {
            $end = microtime(true);
            $this->logWarning("store_showProducts", "store not found", [
                'store_id' => $storeId,
                'duration_ms' => ($end - $start) * 1000
            ]);
            return response()->json(['error' => 'Store not found'], 404);
        }

        $store->load('products');

        $end = microtime(true);
        $this->log("store_showProducts", "showProducts() success", [
            'store_id' => $storeId,
            'products_count' => count($store->products),
            'duration_ms' => ($end - $start) * 1000
        ]);

        return response()->json($store->products);
    }
}
