<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    protected $table  = 'shop_orders';
    protected $guarded = [];
    protected $appends = ['total'];
    protected $hidden = ['mf_session', 'mf_invoice_url'];
    protected $casts = [
        'payment_shipping' => 'decimal:3',
        'payment_amount' => 'decimal:3',
    ];

    public function getTotalAttribute()
    {
        if ($this->payment_amount !== null) {
            return (float) $this->payment_amount;
        }

        $total = 0;
        foreach ($this->details as $detail) {
            $total += $detail->price * $detail->qty;
        }
        // dd($total);
        $total += $this->shipping_method->cost;
        return $total;
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class,'order_id');
    }
    public function shipping_method()
    {
        return $this->belongsTo(ShippingMethod::class,'shipping_method_id');
    }
    public function country()
    {
        return $this->belongsTo(Country::class,'country_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }
}