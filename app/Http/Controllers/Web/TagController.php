<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tag;

class TagController extends Controller
{
    public function show(string $slug)
    {
        $tag = Tag::where('slug',$slug)->firstOrFail();
        $posts = $tag->posts()->where(
            'status','=','published'
        )->latest('published_at')->paginate(10);
        return view('web.tags.show', compact('tag','posts'));
    }
}
