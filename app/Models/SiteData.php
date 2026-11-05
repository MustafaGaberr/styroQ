<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use function PHPUnit\Framework\isEmpty;

class SiteData extends Model
{
    use HasFactory;

    protected $table = 'site_data';
    public $timestamps = false;
    protected $guarded = [];
    protected $appends = ['value'];

    public function getValueAttribute()
    {
        //get lang from url
        // $lang = app()->getLocale();
        $lang = request()->segment(1);
        return ($lang == 'ar'&&!empty($this->value_ar))?$this->value_ar:$this->value_en;
    }
}
