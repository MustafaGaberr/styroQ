<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteData;
use App\Repository\Facades\SiteDataFacade;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SiteDataController extends Controller
{
    
    public function index(Request $request)
    { 
        $response = SiteDataFacade::index([]);

        return response()->json([
            'status' => true,
            'message' => 'site data retrieved successfully',
            'data' => $response
        ],200);
    }
    public function update(Request $request,SiteData $site_datum)
    { 
        $request->validate([
            'value_en' => 'nullable|string',
            'value_ar' => 'nullable|string',
            'title' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);
        $response = SiteDataFacade::update($request,$site_datum);

        return response()->json([
            'status' => true,
            'message' => 'site data updated successfully',
            'data' => $response
        ],200);
    }

   

    
}
