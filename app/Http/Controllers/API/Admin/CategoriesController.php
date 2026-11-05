<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category};
use App\Repository\Facades\CategoryFacade;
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
    public function update(Request $request,Category $category)
    { 
        $request->validate([
            'name_en' => 'nullable|string',
            'name_ar' => 'nullable|string',
        ]);

        $success=CategoryFacade::update($request,$category);
        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Category $category)
    { 
        $success=CategoryFacade::destroy($category);
        return response()->json(['success' => $success],200);
    }
    
    
    
}
