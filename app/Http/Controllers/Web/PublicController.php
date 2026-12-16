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

class PublicController extends Controller
{
    public $lang = 'en';
    
    public function __construct()
    {
        $this->lang = app()->getLocale();
    }
    
    public function home(Request $request)
    { 
        return view('web.home');
    }
    public function category(Request $request,string $slug)
    { 
        $category = ProductCategory::where('slug', $slug)->firstOrFail();
        $products = Product::where('category_id', $category->id)->orderBy("order_id","asc")->get();
        //dd($category);
        return view('web.category',compact('category','products'));
    }
    
    public function resources(Request $request)
    { 
        $resources = Resource::all();
        $all_categories = Category::all();
        return view('web.resources',compact('resources','all_categories'));
    }
    
    public function product(Request $request,string $slug)
    { 
        $product = Product::with('sections')->with('category')->where('slug', $slug)->firstOrFail();
        $next_products = Product::where('category_id', $product->category_id)
        ->where('id', '>', $product->id)->take(3)->get()->toArray();
        // $images = Storage::disk('public')->files("images/products/$product->id");

        $images = ProductImage::where('product_id',$product->id)->get();

        $next_products_count = count($next_products);
        if ($next_products_count<3) {
            $next_products2 = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)->take(3-$next_products_count)->get()->toArray();
            $next_products = array_merge($next_products, $next_products2);
        }
        //dd($images);
        return view('web.product',compact('product','next_products','images'));
    }
    
    public function contact(Request $request)
    { 
        return view('web.contact');
    }
    public function cart(Request $request)
    { 
        return view('web.cart');
    }
    public function store_contact_us_message(Request $request)
    { 
        $request->validate([
            'name' => 'required',
            'phone' => 'required|min:5|max:15',
            'email' => ['bail', 'required', 'string', 'max:254', new \App\Rules\NoEmailLineBreaks($request), 'email'],
            'message' => 'required|min:5|max:200',
        ]);
        ContactUsFacade::create($request);
        return redirect()->back()->with('success_message', true);
    }
    
}
