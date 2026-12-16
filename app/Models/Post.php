<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id','category_id','title','title_en','slug','excerpt','excerpt_en','body','body_en','image',
        'meta_title','meta_description','meta_keyword','canonical_url','status','published_at','meta_description_en','meta_title_en'
    ];

    protected $casts = ['published_at' => 'datetime'];

    protected $appends = ['name_lang','body_lang','excerpt_lang','meta_title_lang','meta_description_lang'];

    public function getNameLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->title_en ?? $this->title;
        }
        return $this->title;
    }

    public function getBodyLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->body_en ?? $this->body;
        }
        return $this->body;
    }

    public function getExcerptLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->excerpt_en ?? $this->excerpt;
        }
        return $this->excerpt;
    }

    public function getMetaTitleLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->meta_title_en ?? $this->meta_title;
        }
        return $this->meta_title;
    }

    public function getMetaDescriptionLangAttribute()
    {
        $locale = app()->getLocale();
        if ($locale == 'en') {
            return $this->meta_description_en ?? $this->meta_description;
        }
        return $this->meta_description;
    }

    public function getImageUrlAttribute(): ?string
    {
        $image = trim($this->image ?? '');

        if (filter_var($image, FILTER_VALIDATE_URL)
            && in_array(strtolower(parse_url($image, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)) {
            return $image;
        }

        if ($image === '' || preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\\\\:%?#\x00-\x1f]~', $image)
            || ! \Illuminate\Support\Facades\Storage::disk('public')->fileExists($image)) {
            return null;
        }

        return asset('storages/'.$image);
    }

    public function category(){ return $this->belongsTo(PostCategory::class,'category_id'); }
    public function tags(){ return $this->belongsToMany(Tag::class); }
    public function author(){ return $this->belongsTo(User::class,'author_id'); }

    public function scopePublished($q){
        return $q->where('status','published')->where('published_at','<=',now());
    }

    /*public function setSlugAttribute($value)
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
}
