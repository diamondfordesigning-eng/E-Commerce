<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class product extends Model
{
    protected $guarded =[];



    public function orders()
    {
        return $this->belongsToMany(Order::class,'order_products')->withPivot('quantity');
    }
    public function favoriteByUser(){
        return $this->belongsToMany(User::class,'favorites');
    }

public function safeDecrementStock($quantity)
{
    return DB::transaction(function () use ($quantity) {

        $product = self::where('id', $this->id)->lockForUpdate()->first();

        if ($product->stock_quantity < $quantity) {
            throw new \Exception("Insufficient stock for product ID: {$product->id}");
        }

        $product->stock_quantity -= $quantity;
        $product->save();

        return $product;
    });
}

    public function updateWithOptimisticLock(array $attributes)
{
    $currentUpdatedAt = $this->updated_at;

    $updated = self::where('id', $this->id)
        ->where('updated_at', $currentUpdatedAt)
        ->update($attributes);

    if ($updated === 0) {
        throw new \Exception("Optimistic Locking Conflict: Product was updated by another user.");
    }

    return $this->fresh();
}




    // public function getStockQuantityAttribute($value)
    // {
    //     return $value; 
    // }

    // public function setStockQuantityAttribute($value)
    // {
    //     $this->attributes['stock_quantity'] = $value; 
    // }


}


