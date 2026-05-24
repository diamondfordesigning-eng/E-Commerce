<?php

namespace App\Http\Controllers;

use App\Models\store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class StoreController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'store_name'  => 'required|string|max:255',
            'description' => 'required|string',
            'location'    => 'required|string',
            'image'       => 'required|string',
        ]);

        $store = store::create([
            'store_name'  => $request->store_name,
            'description' => $request->description,
            'location'    => $request->location,
            'image'       => $request->image,
        ]);

        return response()->json($store, 201);
    }

    public function seed()
    {
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\StoreSeeder']);
        return response()->json(['message' => 'Data seeded successfully']);
    }

    public function image()
    {
        $stores = store::all();

        foreach ($stores as $store) {
            echo '<img src="' . asset($store->image) . '" alt="' . $store->store_name . '">';
        }
    }

    public function index()
    {
        $stores = store::all();
        return response()->json($stores);
    }

    public function showProducts($storeId)
    {
        $store = store::find($storeId);

        if (!$store) {
            return response()->json(['error' => 'Store not found'], 404);
        }

        $store->load('products');

        return response()->json($store->products);
    }
}
