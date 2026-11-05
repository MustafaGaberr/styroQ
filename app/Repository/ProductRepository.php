<?php

namespace App\Repository;

use App\Models\Product;
use App\Repository\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ProductRepository implements ProductRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Product $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('products')
        ->select('products.*','products.name_'.$this->lang. ' as name',
        'pc.name_'.$this->lang. ' as category_name',
        'products.description_'.$this->lang. ' as description')
        
        ->join('product_categories as pc', 'pc.id', '=', 'products.category_id')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('products.name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        })
        ->when(isset($filter['category_id']), function ($q) use($filter) {
            $q->where('products.category_id', $filter['category_id']);
        })->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        $filePath = $request->image->store('images/products', 'public');
        $this->model->create([
            'slug' =>   Str::slug($request->name_en),
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'category_id' => $request->category_id,
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
            'image' => basename($filePath)
        ]);
        return true;
    }

    public function update(Request $request,Product $product): bool { 
        $data=[
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,            
            'category_id' => $request->category_id,
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
        ];
        if ($request->image) {
            $filePath = $request->image->store('images/products', 'public');
            $data = array_merge($data,['image' => basename($filePath)]);
            Storage::disk('public')->delete('images/products/'.$product->image);
        }
        return $product->update($data);
    }
    
    public function destroy(Product $product) : bool {
        $image = $product->image;
        DB::beginTransaction();
        DB::table('sections')->where('product_id','=',$product->id)->delete();
        $product->delete();
        DB::commit();
        if ($image) {
            Storage::disk('public')->delete('images/products/'.$image);
        }
        return true;
    }
    
    
    
    
    
}