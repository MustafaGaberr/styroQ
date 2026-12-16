<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteData;
use App\Repository\Facades\SiteDataFacade;
use App\Support\StorefrontHtml;
use Illuminate\Http\Request;

class SiteDataController extends Controller
{
    
    public function index(Request $request)
    { 
        $response = SiteDataFacade::index([]);
        foreach ($response->where('type', 'long_text') as $entry) {
            $entry->value_en = StorefrontHtml::clean($entry->value_en);
            $entry->value_ar = StorefrontHtml::clean($entry->value_ar);
        }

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
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        if ($site_datum->type === 'long_text') {
            $request->merge([
                'value_en' => StorefrontHtml::clean($request->input('value_en')),
                'value_ar' => StorefrontHtml::clean($request->input('value_ar')),
            ]);
        }
        $response = SiteDataFacade::update($request,$site_datum);

        return response()->json([
            'status' => true,
            'message' => 'site data updated successfully',
            'data' => $response
        ],200);
    }

   

    
}
