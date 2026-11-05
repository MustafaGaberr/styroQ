<?php

namespace App\Repository;

use App\Models\Shop\Category;
use App\Repository\Interfaces\ShopCategoryRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ShopCategoryRepository implements ShopCategoryRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Category $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('shop_categories as c')
        ->select('c.*',DB::raw('count(p.category_id) as products_count'))
        
        ->leftJoin('shop_products as p', 'c.id', '=', 'p.category_id')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('c.name_en', 'like', '%'.$filter['search'].'%')
            ->orWhere('c.name_ar', 'like', '%'.$filter['search'].'%');
        })
        ->groupBy('c.id','c.name_ar','c.name_en')
        ->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        // $filePath = $request->image->store('images/categories', 'public');

        $this->model->create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            // 'image' => basename($filePath)
        ]);
        return true;
    }
    
    public function update(Request $request,Category $category): bool { 
        $data=[
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,            
        ];
        // if ($request->image) {
        //     $filePath = $request->image->store('images/categories', 'public');
        //     $data = array_merge($data,['image' => basename($filePath)]);
        //     Storage::disk('public')->delete('images/categories/'.$category->image);
        // }
        return $category->update($data);
    }
    
    public function destroy(Category $category) : bool {
        // $image = $category->image;
        DB::beginTransaction();        
        $category->delete();
        DB::commit();
        // if ($image) {
        //     Storage::disk('public')->delete('images/categories/'.$image);
        // }
        return true;
    }
    
    
    
    
    
}