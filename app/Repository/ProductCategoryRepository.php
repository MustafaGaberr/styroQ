<?php

namespace App\Repository;

use App\Models\ProductCategory;
use App\Repository\Interfaces\ProductCategoryRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ProductCategoryRepository implements ProductCategoryRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(ProductCategory $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('product_categories as pc')
        ->select('pc.*','pc.name_'.$this->lang. ' as name',
        DB::raw('count(products.category_id) as products_count'),
        'pc.description_'.$this->lang. ' as description')
        
        ->leftJoin('products', 'pc.id', '=', 'products.category_id')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('pc.name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        })
        ->groupBy('pc.id','pc.slug','pc.image','pc.name_ar','pc.name_en',
       'pc.description_ar','pc.description_en')
        ->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        $filePath = $request->image->store('images/categories', 'public');

        $this->model->create([
            'slug' =>   Str::slug($request->name_en),
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
            'image' => basename($filePath)
        ]);
        return true;
    }
    
    public function update(Request $request,ProductCategory $product_category): bool { 
        $data=[
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,            
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
        ];
        if ($request->image) {
            $filePath = $request->image->store('images/categories', 'public');
            $data = array_merge($data,['image' => basename($filePath)]);
            Storage::disk('public')->delete('images/categories/'.$product_category->image);
        }
        return $product_category->update($data);
    }
    
    public function destroy(ProductCategory $product_category) : bool {
        $image = $product_category->image;
        DB::beginTransaction();        
        DB::table('products')->where('category_id','=',$product_category->id)->update(['category_id' => null]);
        $product_category->delete();
        DB::commit();
        if ($image) {
            Storage::disk('public')->delete('images/categories/'.$image);
        }
        return true;
    }
    
    
    
    
    
}