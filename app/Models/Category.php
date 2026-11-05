<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $table  = 'categories';
    protected $guarded = [];
    public $timestamps = false;
    protected $appends = ['name'];

    public function getNameAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->name_ar:$this->name_en;
    }

    public function resources()
    {
        return $this->hasMany(Resource::class,'category_id');
    }
}