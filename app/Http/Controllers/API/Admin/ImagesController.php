<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Resource,Category};
use App\Repository\Facades\ResourceFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImagesController extends Controller
{
    public $successStatus = 200;
    
    public function index(Request $request)
    { 
        $request->validate([
            'path' => 'required|string',
        ]);
        $success['images'] = Storage::disk('public')->files($request->path);
        return response()->json(['success' => $success],200);
    }
    
    public function store(Request $request)
    { 
        $request->validate([
            'file' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf',
            'path' => 'required|string',
        ]);
        
        $filePath = $request->file->store($request->path, 'public');
        return response()->json(['success' => $filePath], $this->successStatus);
    }

    
    public function destroy(Request $request)
    { 
        $request->validate([
            'path' => 'required|string',
        ]);
        
        $success=Storage::disk('public')->delete($request->path);
        return response()->json(['success' => $success], $this->successStatus);
    }
    
}
