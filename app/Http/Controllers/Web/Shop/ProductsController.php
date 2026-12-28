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
use Illuminate\Support\Facades\Storage;
use App\Models\Shop\Order;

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
        return $query->where(function ($q) use ($request) {
            $q->where('name_en', 'like', '%' . $request->s . '%')
              ->orWhere('name_ar', 'like', '%' . $request->s . '%');
        });
    })
    ->orderBy('discount', 'desc')
    ->orderBy('id', 'asc')
    ->paginate(24);
        // dd($products->toArray());
        // Paginator::useBootstrap();
        $shop_categories = Category::all();
        
        
        $slides = Storage::disk('public')->files("images/sliders");
        //dd($slides);
        
        return view('web.shop.products',compact('products','shop_categories','slides'));
    }

    public function show(Request $request,Product $shop_product)
    { 
        $product = Product::with('category')->find($shop_product->id);
        $next_products = Product::where('category_id', $shop_product->category_id)
        ->where('id', '>', $product->id)->take(3)->get()->toArray();

        $next_products_count = count($next_products);
        if ($next_products_count<3) {
            $next_products2 = Product::where('category_id', $shop_product->category_id)
            ->where('id', '!=', $product->id)->take(3-$next_products_count)->get()->toArray();
            $next_products = array_merge($next_products, $next_products2);
        }
        $images = DB::table('shop_product_images')->where('product_id',$shop_product->id)->get()->pluck('image')->toArray();
       
        
        
        return view('web.shop.product',compact('product','next_products','images'));
        // $images = ProductImage::where('product_id',$product->id)->get();


    }
    
    public function showOrders(Request $request, $order_id)
    {
        $order = Order::with('details.product', 'shipping_method', 'country')
            ->where('user_id', $request->user('web')->getAuthIdentifier())
            ->findOrFail($order_id);

        return response()->view('web.shop.thankyou', compact('order'), 200, [
            'Cache-Control' => 'private, no-store',
        ]);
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
