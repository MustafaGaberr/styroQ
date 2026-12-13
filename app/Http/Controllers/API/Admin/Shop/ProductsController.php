<?php

namespace App\Http\Controllers\API\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\{Product,Category};
use App\Repository\Facades\ShopProductFacade as ProductFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ProductsController extends Controller
{
    
    public $successStatus = 200;

    public function index(Request $request)
    { 
        $success['products'] = ProductFacade::index($request->filter??[]);
        $success['categories'] = Category::select('id','name_en','name_ar')->get();
        return response()->json(['success' => $success],200);
    }
    
    public function show(Request $request,Product $shop_product)
    { 
        $success['product'] = $shop_product;
        $success['images'] = DB::table('shop_product_images')->where('product_id',$shop_product->id)->get();
        return response()->json(['success' => $success],200);
    }
    
    public function store(Request $request)
    { 
        $request->validate([
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
            'price' => ['bail', 'required', 'regex:/\A(?:[0-9]{1,7}(?:\.[0-9]{1,3})?|\.[0-9]{1,3})\z/', 'numeric', 'min:0.001'],
            'description_ar' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'category_id' => 'required|exists:shop_categories,id',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $success = ProductFacade::create($request);
        return response()->json(['success' => $success],200);
    }
    public function update(Request $request, $product_id)
    { 
        $request->validate([
            'name_en' => 'nullable|string',
            'name_ar' => 'nullable|string',
            'price' => ['bail', 'required', 'regex:/\A(?:[0-9]{1,7}(?:\.[0-9]{1,3})?|\.[0-9]{1,3})\z/', 'numeric', 'min:0.001'],
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'category_id' => 'required|exists:shop_categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        $product = Product::find($product_id);
        $success=ProductFacade::update($request,$product);

        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Product $shop_product)
    { 
        $success=ProductFacade::destroy($shop_product);
        return response()->json(['success' => $success],200);
    }
    
}
