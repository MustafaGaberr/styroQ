<?php

namespace App\Http\Controllers\API\Admin\Blog;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use App\Repository\Facades\ShopCategoryFacade as CategoryFacade;
use Illuminate\Http\Request;

class PostCategoriesController extends Controller
{

    public function index(Request $request)
    {
        //$request->filter??[]
        $query = PostCategory::query();

        if ($request->has('filter')) {
            $query->where('name_en', 'like', '%' . $request->filter["search"] . '%');
            $query->orWhere('name', 'like', '%' . $request->filter["search"] . '%');
        }

        $success['categories'] = $query->latest()->paginate(10);
        return response()->json(['success' => $success], 200);
    }


    public function store(Request $request)
    {
        //$request->filter??[]
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255|unique:post_categories,slug',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:255',
        ]);


        $slug = $this->setSlug($request->name_en);
        $data = array_merge($data, [
            'slug' => $slug,
        ]);

        $category = PostCategory::create($data);

        return response()->json(['success' => $category], 200);
    }

    public function update(Request $request, $id)
    {
        //$request->filter??[]
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            //'slug' => 'nullable|string|max:255|unique:post_categories,slug',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:255',
        ]);

        /*$slug = $this->setSlug($request->name_en);
        $data = array_merge($data, [
            'slug' => $slug,
        ]);*/

        $category = PostCategory::where("id", "=", $id)->update($data);
        return response()->json(['success' => $category], 200);
    }

    public function deleteCat(Request $request, $id)
    {
        //$request->filter??[]
        $category = PostCategory::destroy($id);
        return response()->json(['success' => $category], 200);
    }


    public function setSlug($value)
    {

        $slug = \Str::slug($value);
        $original = $slug;
        $count = 1;
        $postId = null;

        // check if slug already exists
        while (PostCategory::where('slug', $slug)->when($postId, fn($query) => $query->where('id', '!=', $postId))->exists()) {
            $slug = $original . '-' . $count++;
        }


        return $slug;
    }






}
