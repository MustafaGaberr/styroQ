<?php

namespace App\Http\Controllers\API\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\{Category};
use App\Repository\Facades\ShopCategoryFacade as CategoryFacade;
use Illuminate\Http\Request;

class CategoriesController extends Controller
{
    
    public function index(Request $request)
    { 
        $success['categories'] = CategoryFacade::index($request->filter??[]);
        return response()->json(['success' => $success],200);
    }

    public function store(Request $request)
    { 
        $request->validate([
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
        ]);

        $success = CategoryFacade::create($request);
        return response()->json(['success' => $success],200);
    }
    public function update(Request $request,Category $shop_category)
    { 
        $request->validate([
            'name_en' => 'nullable|string',
            'name_ar' => 'nullable|string',
        ]);
        $success=CategoryFacade::update($request,$shop_category);
        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Category $shop_category)
    { 
        $success=CategoryFacade::destroy($shop_category);
        return response()->json(['success' => $success],200);
    }
    
    
    
}
