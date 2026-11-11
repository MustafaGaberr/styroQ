<?php

namespace App\Repository;

use App\Models\Shop\Product;
use App\Repository\Interfaces\ShopProductRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ShopProductRepository implements ShopProductRepositoryInterface {
    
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
        $data = $this->model->with('category')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        })
        ->when(isset($filter['category_id']), function ($q) use($filter) {
            $q->where('category_id', $filter['category_id']);
        })
        ->paginate(10);
        
        
        
        // $data = DB::table('shop_products as p')
        // ->select('p.*','p.name_'.$this->lang. ' as name',
        // 'c.name_'.$this->lang. ' as category_name',
        // 'p.description_'.$this->lang. ' as description')
        
        // ->join('shop_categories as c', 'c.id', '=', 'p.category_id')
        // ->when(isset($filter['search']), function ($q) use($filter) {
        //     $q->where('p.name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        // })
        // ->when(isset($filter['category_id']), function ($q) use($filter) {
        //     $q->where('p.category_id', $filter['category_id']);
        // })->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        $filePath = $request->image->store('images/shop', 'public');
        $this->model->create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'price' => $request->price,            
            'discount' => $request->discount,            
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
            'price' => $request->price,            
            'discount' => $request->discount,            
            'category_id' => $request->category_id,
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
        ];
        if ($request->image) {
            $filePath = $request->image->store('images/shop', 'public');
            $data = array_merge($data,['image' => basename($filePath)]);
            Storage::disk('public')->delete('images/shop/'.$product->image);
        }
        return $product->update($data);
    }
    
    public function destroy(Product $product) : bool {
        $image = $product->image;
        DB::beginTransaction();
        $product->delete();
        DB::commit();
        if ($image) {
            Storage::disk('public')->delete('images/shop/'.$image);
        }
        return true;
    }
    
    
    
    
    
}