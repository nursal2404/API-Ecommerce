<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['user_id', 'total', 'status', 'midtrans_order_id'];
    public function order_items()
    {
        return $this->hasMany(\App\Models\OrderItem::class);
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class);
    }

}
