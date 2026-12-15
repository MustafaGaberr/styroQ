<?php

namespace App\Http\Controllers\API\Admin\Blog;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;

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



        $success['posts'] = $query->with('category')->latest()->paginate(10)
            ->through(static fn (Post $post) => $post->append('image_url'));
        $success['categories'] = PostCategory::latest()->get();
        return response()->json(['success' => $success], 200);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'title_en' => 'required|string',
            'body' => 'required|string',
            'body_en' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp,bmp|max:10240',
            'category_id' => 'required|exists:post_categories,id',
            'status' => 'nullable|in:draft,published',
            'author_id' => 'nullable|integer|exists:users,id',
        ]);

        $status = $data['status'] ?? 'draft';
        $post = Post::create(array_merge($data, [
            'slug' => $this->setSlug($data['title_en']),
            'excerpt' => $request->excerpt,
            'excerpt_en' => $request->excerpt_en,
            'status' => $status,
            // The API guard authorizes the writer. A post author, when supplied, is a storefront user.
            'author_id' => $data['author_id'] ?? null,
            'meta_title' => $request->meta_title,
            'meta_title_en' => $request->meta_title_en,
            'meta_description' => $request->excerpt,
            'meta_description_en' => $request->excerpt_en,
            'image' => $this->storeImage($request) ?? '',
            'published_at' => $status === 'published' ? now() : null,
        ]));

        return response()->json(['success' => $post], 200);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'title' => 'required',
            'title_en' => 'required',
            'body' => 'required',
            'body_en' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp,bmp|max:10240',
            'category_id' => 'required|exists:post_categories,id',
            'meta_title' => 'nullable',
            'meta_description' => 'nullable',
            'meta_keyword' => 'nullable',
            'meta_title_en' => 'nullable',
            'meta_description_en' => 'nullable',
            'slug' => 'nullable',
            'excerpt' => 'nullable|string',
            'excerpt_en' => 'nullable|string',
            'status' => 'nullable|in:draft,published',
            'canonical_url' => 'nullable',
            'author_id' => 'nullable|integer|exists:users,id',
        ]);

        $post = Post::findOrFail($id);
        $data['status'] = $data['status'] ?? $post->status;
        if (($data['author_id'] ?? null) === null) {
            unset($data['author_id']);
        }
        if (array_key_exists('excerpt_en', $data)) {
            $data['meta_description_en'] = $data['excerpt_en'];
        }
        if (array_key_exists('excerpt', $data)) {
            $data['meta_description'] = $data['excerpt'];
        }
        $data = array_merge($data, [
            'meta_title' => $request->title,
            'meta_title_en' => $request->title_en,
            'image' => $this->storeImage($request) ?? ($post->image ?? ''),
            'slug' => $post->title_en !== $request->title_en ? $this->setSlug($request->title_en) : $post->slug,
            'published_at' => $data['status'] === 'published' ? ($post->published_at ?? now()) : null,
        ]);

        return response()->json(['success' => Post::whereKey($post->id)->update($data)], 200);
    }

    private function storeImage(Request $request): ?string
    {
        $image = $request->file('image');
        if ($image === null) {
            return null;
        }

        $path = $image->store('images/blogs', 'public');
        abort_if($path === false, 503, 'The blog image could not be saved.');

        return $path;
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