<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    use HasFactory;
    protected $table  = 'resources';
    protected $guarded = [];
    public $timestamps = false;
    protected $appends = ['name'];

    public function getNameAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->name_ar:$this->name_en;
    }

    public function category()
    {
        return $this->belongsTo(Category::class,'category_id');
    }

}