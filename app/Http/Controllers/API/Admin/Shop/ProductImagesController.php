<?php

namespace App\Http\Controllers\API\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\{Product,ProductCategory, ProductImage};
use App\Repository\Facades\ProductFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;
class ProductImagesController extends Controller
{
    
    public $successStatus = 200;

    public function store(Request $request)
    { 
        $request->validate([
            'file' => 'required|mimes:jpeg,png,jpg,gif,svg,pdf',
            'product_id' => 'required|exists:shop_products,id',
        ]);

        $fileName = Str::uuid() . '.' . $request->file->getClientOriginalExtension();
        $filePath = $request->file->storeAs('images/shop_products', $fileName, 'public');

        $productImage = DB::table('shop_product_images')->insert([
            'product_id'=> $request->product_id,
            'image' =>  basename($filePath),
        ]);

        return response()->json(['success' => $productImage], $this->successStatus);
    }
    
    public function destroy(Request $request, $product_image_id)
    { 
        $product_image = DB::table('shop_product_images')->where('id',$product_image_id)->first();
        if (!$product_image) { abort(404); }
        
        Storage::disk('public')->delete("images/shop_products/$product_image->image");
        
        $success = DB::table('shop_product_images')->where('id',$product_image_id)->delete();
        return response()->json(['success' => $success],200);
    }

    
    
}
