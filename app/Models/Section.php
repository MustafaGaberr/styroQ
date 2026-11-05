<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory;
    protected $table  = 'sections';
    protected $guarded = [];
    public $timestamps = false;
    protected $appends = ['content'];

    public function getContentAttribute()
    {
        return (app()->getLocale() == 'ar')?$this->content_ar:$this->content_en;
    }

}