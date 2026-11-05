<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;
    protected $table  = 'product_images';
    protected $guarded = [];
    public $timestamps = false;
    protected $appends = ['description'];

    public function getDescriptionAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->description_ar:$this->description_en;
    }

    public function product()
    {
        return $this->belongsTo(Product::class,'product_id');
    }

}