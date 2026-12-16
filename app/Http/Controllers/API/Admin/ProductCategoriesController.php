<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ProductCategory};
use App\Repository\Facades\ProductCategoryFacade;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Facades\Image;

class ProductCategoriesController extends Controller
{
    
    public function index(Request $request)
    { 
        $success['categories'] = ProductCategoryFacade::index($request->filter??[]);
        return response()->json(['success' => $success],200);
    }
    
    public function store(Request $request)
    { 
        $request->validate([
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $success = ProductCategoryFacade::create($request);
        return response()->json(['success' => $success],200);
    }
    public function update(Request $request, $product_category_id)
    { 
        $request->validate([
            'name_en' => 'nullable|string',
            'name_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        $product_category = ProductCategory::find($product_category_id);
        $success=ProductCategoryFacade::update($request,$product_category);

        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, ProductCategory $product_category)
    { 
        $success=ProductCategoryFacade::destroy($product_category);
        return response()->json(['success' => $success],200);
    }
    
    
    
    
}
