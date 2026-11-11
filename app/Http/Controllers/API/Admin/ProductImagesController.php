<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Product,ProductCategory, ProductImage};
use App\Repository\Facades\ProductFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ProductImagesController extends Controller
{
    
    public $successStatus = 200;

    public function store(Request $request)
    { 
        $request->validate([
            'file' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf',
            'product_id' => 'required|exists:products,id',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'link' => 'nullable|string',
            'link_en' => 'nullable|string',
        ]);

        $filePath = $request->file->store('images/products/'.$request->product_id, 'public');
       
        $productImage = ProductImage::create([
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
            'product_id'=> $request->product_id,
            'link' => $request->link,
            'link_en' => $request->link_en,
            'image' =>  basename($filePath),
        ]);

        return response()->json(['success' => $productImage], $this->successStatus);
    }
    public function update(Request $request, ProductImage $productImage)
    { 
        $request->validate([
            'file' => 'nullable|mimes:jpeg,png,jpg,gif,svg,pdf',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'link' => 'nullable|string',
            'link_en' => 'nullable|string',
        ]);

        if ($request->file) {
            $filePath = $request->file->store('images/products/'.$request->product_id, 'public');
            Storage::disk('public')->delete("images/products/$productImage->product_id/$productImage->image");

        }

        $productImage->update([
            'description_en' => $request->description_en,
            'description_ar' => $request->description_ar,
            'image' => $filePath??$productImage->image,
            'link' => $request->link,
            'link_en' => $request->link_en,
        ]);

        return response()->json(['success' => true], $this->successStatus);
    }
    
    public function destroy(Request $request, ProductImage $productImage)
    { 
        Storage::disk('public')->delete("images/products/$productImage->product_id/$productImage->image");

        $success=$productImage->delete();
        return response()->json(['success' => $success],200);
    }

    
    
}
