<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart_Items extends Model
{
    protected $guarded =[];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
}
