<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $table  = 'shop_categories';
    protected $guarded = [];
    public $timestamps = false;
    protected $appends = ['name'];

    public function getNameAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->name_ar:$this->name_en;
    }

    public function products()
    {
        return $this->hasMany(Product::class,'category_id');
    }
}