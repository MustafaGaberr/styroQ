<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(string $slug)
    {
        $category = PostCategory::where('slug',$slug)->firstOrFail();
        $posts = $category->posts()->where("status",'=','published')->latest('published_at')->paginate(12);
        return view('web.categories.show', compact('category','posts'));
    }
}
