<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    use HasFactory;
    protected $table  = 'shop_countries';
    protected $guarded = [];
    public $timestamps = false;

    
    public function orders()
    {
        return $this->hasMany(Order::class,'country_id');
    }
}