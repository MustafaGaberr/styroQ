<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    use HasFactory;
    protected $table  = 'shop_shipping_methods';
    protected $guarded = [];
    public $timestamps = false;

    
    public function orders()
    {
        return $this->hasMany(Order::class,'shipping_method_id');
    }
}