<?php

namespace App\Http\Controllers\API\Admin\Blog;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Repository\Facades\ShopCategoryFacade as CategoryFacade;
use Illuminate\Http\Request;
use Exception;

class PostsController extends Controller
{

    public function index(Request $request)
    {
        //$request->filter??[]
        $query = Post::query();

        if ($request->has('filter')) {
            if (isset($request->filter["search"])) {
                $query->where('title', 'like', '%' . $request->filter["search"] . '%');
                $query->orwhere('title_en', 'like', '%' . $request->filter["search"] . '%');
                $query->orWhere('body', 'like', '%' . $request->filter["search"] . '%');
            }

            if (isset($request->filter["category_id"])) {
                $query->where('category_id', $request->filter["category_id"]);
            }
            //$query->where('name_en', 'like', '%' . $request->filter["search"] . '%');
            //$query->orWhere('name', 'like', '%' . $request->filter["search"] . '%');
        }



        $success['posts'] = $query->with("category")->latest()->paginate(10);
        $success['categories'] = PostCategory::latest()->get();
        return response()->json(['success' => $success], 200);
    }


    public function store(Request $request)
    {
        try {
        //$request->filter??[]
        $data = $request->validate([
            'title' => 'required',
            'title_en' => 'required|string',
            //'body' => 'required',
            //'body_en' => 'required',
            'image' => 'nullable',
            'category_id' => 'required|exists:post_categories,id',
            //'slug' => 'nullable|string|unique:posts,slug',
            //'meta_title' => 'nullable',
            //'meta_description' => 'nullable',
            //'meta_keyword' => 'nullable',
            //'meta_title_en' => 'nullable',
            //'meta_description_en' => 'nullable',
            //'excerpt' => 'required',
            //'excerpt_en' => 'required',
            //'status' => 'required|in:draft,published',
            //'canonical_url' => 'nullable',
            //'author_id' => 'nullable|exists:users,id',
        ]);

        $slug = $this->setSlug($request->title_en);
        $meta_title_en = $request->meta_title_en;
        $meta_title = $request->meta_title;
        $meta_description_en = $request->excerpt_en;
        $meta_description = $request->excerpt;

        $data = [
            'title' => $request->title,
            'title_en' => $request->title_en,
            'body' => $request->body,
            'body_en' => $request->body_en,
            'category_id' => $request->category_id,
            'excerpt' => $request->excerpt,
            'excerpt_en' => $request->excerpt_en,
            'status' => $request->status,
            'author_id' => auth()->id(),
            'meta_title' => $meta_title,
            'meta_title_en' => $meta_title_en,
            'meta_description' => $meta_description,
            'meta_description_en' => $meta_description_en,
            'slug' => $slug,
            'image' => $request->file('image') ? $request->image->store('images/blogs', 'public') : null,
            'published_at' => $request->status == 'published' ? now() : null,
        ];

        //dd($data);
        $category = Post::create($data);

        return response()->json(['success' => $category], 200);
        
        } catch (Exception $ex) {
            return response()->json(['success' => json_encode($ex)], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            
            //$request->filter??[]
            $data = $request->validate([
                'title' => 'required',
                'title_en' => 'required',
                'body' => 'required',
                'body_en' => 'required',
                'image' => 'nullable',
                'category_id' => 'required|exists:post_categories,id',
                'meta_title' => 'nullable',
                'meta_description' => 'nullable',
                'meta_keyword' => 'nullable',
                'meta_title_en' => 'nullable',
                'meta_description_en' => 'nullable',
                'slug' => 'nullable',
                'excerpt' => 'required',
                'excerpt_en' => 'required',
                'status' => 'nullable|in:draft,published',
                'canonical_url' => 'nullable',
                'author_id' => 'nullable|exists:users,id',
            ]);

            $post = Post::findOrFail($id);
            $url_new = $post->image;

            if ($request->file('image')) {
                $url_new = $request->image->store('images/blogs', 'public');
                //dd($url_new);
            }

            $slug = $post->slug;
            if ($post->title_en != $request->title_en) {
                $slug = $this->setSlug($request->title_en);
            }

            $meta_title_en = $request->title_en;
            $meta_title = $request->title;
            $meta_description_en = $request->excerpt_en;
            $meta_description = $request->excerpt;

            $data = array_merge($data, [
                'author_id' => auth()->id(),
                'meta_title' => $meta_title,
                'meta_title_en' => $meta_title_en,
                'meta_description' => $meta_description,
                'meta_description_en' => $meta_description_en,
                'image' => $url_new,
                'slug' => $slug,
                'published_at' => $request->status == 'published' ? now() : null,
            ]);
            //dd($data);
            $category = Post::where("id", "=", $id)->update($data);
            
            return response()->json(['success' => $category], 200);
            
        } catch (Exception $ex) {
            return response()->json(['success' => json_encode($ex)], 400);
        }
    }

    public function deleteCat(Request $request, $id)
    {
        //$request->filter??[]
        $category = Post::destroy($id);
        return response()->json(['success' => $category], 200);
    }


    public function setSlug($value)
    {

        $slug = \Str::slug($value);
        $original = $slug;
        $count = 1;
        $postId = null;

        // check if slug already exists
        while (Post::where('slug', $slug)->when($postId, fn($query) => $query->where('id', '!=', $postId))->exists()) {
            $slug = $original . '-' . $count++;
        }


        return $slug;
    }





}