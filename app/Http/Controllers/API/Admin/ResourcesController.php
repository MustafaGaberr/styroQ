<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Resource,Category};
use App\Repository\Facades\ResourceFacade;
use Illuminate\Http\Request;

class ResourcesController extends Controller
{
    
    public function index(Request $request)
    { 
        $success['resources'] = ResourceFacade::index($request->filter??[]);
        $success['categories'] = Category::select('id','name_en','name_ar')->get();
        return response()->json(['success' => $success],200);
    }
    
    public function store(Request $request)
    { 
        $request->validate([
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
            'category_id' => 'nullable|exists:categories,id',
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,pdf|max:20480',
        ]);

        $success = ResourceFacade::create($request);
        return response()->json(['success' => $success],200);
    }

    public function update(Request $request, $resource_id)
    { 
        $request->validate([
            'name_en' => 'nullable|string',
            'name_ar' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,pdf|max:20480',
        ]);
        $resource = Resource::findOrFail($resource_id);
        $success=ResourceFacade::update($request,$resource);

        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Resource $resource)
    { 
        $success=ResourceFacade::destroy($resource);
        return response()->json(['success' => $success],200);
    }
    
    
    
}
