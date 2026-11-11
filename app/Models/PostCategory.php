<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_en', 'slug', 'meta_title', 'meta_description'];

    //name_lang

    protected $appends = ['name_lang'];

    public function getNameLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->name_en ?? $this->name;
        }
        return $this->name;
    }

   /* public function setSlugAttribute($value)
    {

        $slug = \Str::slug($value);
        $original = $slug;
        $count = 1;
        $postId = null;

        // check if slug already exists
        while (static::where('slug', $slug)
            ->when($postId, fn($query) => $query->where('id', '!=', $postId))
            ->exists()) 
        {
            $slug = $original . '-' . $count++;
        }


        $this->attributes['slug'] = $slug;
    }*/

    public function posts()
    {
        return $this->hasMany(Post::class, 'category_id');
    }
}
