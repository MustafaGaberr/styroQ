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
            'path' => 'required|in:images/sliders,images/logos',
        ]);
        $success['images'] = Storage::disk('public')->files($request->path);
        return response()->json(['success' => $success],200);
    }
    
    public function store(Request $request)
    { 
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'path' => 'required|in:images/sliders,images/logos',
        ]);
        
        $filePath = $request->file('file')->store($request->path, 'public');
        abort_if($filePath === false, 503);
        return response()->json(['success' => $filePath], $this->successStatus);
    }

    
    public function destroy(Request $request)
    { 
        $request->validate([
            'path' => ['required', 'string', 'regex:~\Aimages/(?:sliders|logos)/[^/\\\\]+\z~'],
        ]);
        
        $success=Storage::disk('public')->delete($request->path);
        return response()->json(['success' => $success], $this->successStatus);
    }
    
}
