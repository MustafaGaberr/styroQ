<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Product,ProductCategory};
use App\Repository\Facades\ProductFacade;
use App\Support\StorefrontHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductsController extends Controller
{
    
    public $successStatus = 200;

    public function index(Request $request)
    { 
        $success['products'] = ProductFacade::index($request->filter??[]);
        $success['categories'] = ProductCategory::select('id','name_en','name_ar')->get();
        return response()->json(['success' => $success],200);
    }

    public function edit(Request $request,Product $product)
    { 
        $success['product'] = $product;
        $success['sections'] = $product->sections;
        foreach ($success['sections'] as $section) {
            $section->content_en = StorefrontHtml::clean($section->content_en);
            $section->content_ar = StorefrontHtml::clean($section->content_ar);
        }
        $success['images'] = DB::table('product_images')->where('product_id',$product->id)->get();

        return response()->json(['success' => $success],200);
    }
    
    public function updateSections(Request $request,$product_id)
    { 
        $data = $request->validate([
            'sections' => 'present|array',
            'sections.*.class' => 'required|in:col-md-6,col-md-12',
            'sections.*.content_en' => 'nullable|string',
            'sections.*.content_ar' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $product_id) {
            Product::query()->lockForUpdate()->findOrFail($product_id);
            DB::table('sections')->where('product_id', $product_id)->delete();
            foreach ($data['sections'] as $section) {
                DB::table('sections')->insert([
                    'product_id' => $product_id,
                    'class' => $section['class'],
                    'content_en' => StorefrontHtml::clean($section['content_en'] ?? null),
                    'content_ar' => StorefrontHtml::clean($section['content_ar'] ?? null),
                ]);
            }
        });

        return response()->json(['success' => 'done'],200);
    }
    public function store(Request $request)
    { 
        $request->validate([
            'name_en' => 'required|string',
            'name_ar' => 'required|string',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'category_id' => 'required|exists:product_categories,id',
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
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'category_id' => 'required|exists:product_categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        $product = Product::find($product_id);
        $success=ProductFacade::update($request,$product);

        return response()->json(['success' => $success],200);
    }
    
    public function destroy(Request $request, Product $product)
    { 
        $success=ProductFacade::destroy($product);
        return response()->json(['success' => $success],200);
    }
    
}
