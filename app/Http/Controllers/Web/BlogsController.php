<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\Resource;
use App\Repository\Facades\ContactUsFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BlogsController extends Controller
{
    public $lang = 'en';
    
    public function __construct()
    {
        $this->lang = app()->getLocale();
    }
    

    
    public function index(Request $request)
    { 
        //dd("Working");
        $product = Product::with('sections')->with('category')->get();
        
        

        dd($product);

        return view('web.blogs',compact('product','next_products','images'));
    }
    
   
    
}
