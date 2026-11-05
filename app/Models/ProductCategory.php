<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasFactory;
    protected $table  = 'product_categories';
    public $timestamps = false;
    protected $guarded = [];
    protected $appends = ['name','description'];

    public function getNameAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->name_ar:$this->name_en;
    }

    public function getDescriptionAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->description_ar:$this->description_en;
    }


    public function products()
    {
        return $this->hasMany(Product::class,'category_id');
    }
}