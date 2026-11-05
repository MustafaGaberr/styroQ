<?php

namespace App\Http\Controllers\Web\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\Category;
use App\Models\Shop\Product;
use App\Repository\Facades\ContactUsFacade;
use App\Repository\Facades\ShopCartFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;

class ProductsController extends Controller
{
    public $lang = 'en';
    
    public function __construct()
    {
        $this->lang = app()->getLocale();
    }

    public function index(Request $request)
    { 
        // dd($request->all());
        $products = Product::with('category')
        ->when($request->cat, function ($query) use ($request) {
            return $query->where('category_id', $request->cat);
        })
        ->when($request->s, function ($query) use ($request) {
            return $query->where('name_en', 'like', '%' . $request->s . '%')
            ->orWhere('name_ar', 'like', '%' . $request->s . '%');
        })
        ->paginate(8);
        Paginator::useBootstrap();
        $shop_categories = Category::all();
        
        return view('web.shop.products',compact('products','shop_categories'));
    }

    public function addToCart(Request $request)
    { 
        $request->validate(['product_id' => 'required|exists:shop_products,id']);
        $request->merge(['qty' => 1]);
        ShopCartFacade::create($request);
        
        return redirect()->back()->with('success_message', true);
    }

    public function removeFromCart (Request $request)
    { 
        $request->validate(['cart_id' => 'required|exists:shop_carts,id']);
        ShopCartFacade::destroy($request->cart_id);
        
        return redirect()->back()->with('success_message', true);
    }

    public function product(Request $request,Product $shop_product)
    { 
        // $product = Product::with('category')->where('slug', $slug)->firstOrFail();
        return view('web.shop.product',compact('shop_product'));
    }
    
}
