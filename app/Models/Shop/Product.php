<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    protected $table  = 'shop_products';
    public $timestamps = false;
    protected $guarded = [];
    protected $appends = ['name','description','final_price'];

    public function getNameAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->name_ar:$this->name_en;
    }

    public function getFinalPriceAttribute()
    {
        $total = ($this->price - ($this->price * $this->discount / 100));
        return number_format($total, 3, '.', "");
    }

    public function getDescriptionAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->description_ar:$this->description_en;
    }

    public function category()
    {
        return $this->belongsTo(Category::class,'category_id');
    }
}