<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Category;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::with(['category','author'])->where("status","=","published")->latest('published_at')->paginate(12);
        //dd($posts);
        return view('web.posts.index', compact('posts'));
    }

    public function show(string $postSlug)
    {
        
        $post = Post::with(['category','tags','author'])->where("status","=","published")->where('slug',$postSlug)->firstOrFail();
        $post->increment('views');
        return view('web.posts.show', compact('post'));
    }
}
