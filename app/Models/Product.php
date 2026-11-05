<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    protected $table  = 'products';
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


    public function sections()
    {
        return $this->hasMany(Section::class,'product_id');
    }
    
    public function category()
    {
        return $this->belongsTo(ProductCategory::class,'category_id');
    }
}