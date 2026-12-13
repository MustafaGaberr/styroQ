<?php

namespace App\Http\Controllers\Web\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\Cart;
use App\Repository\Facades\ShopCartFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartsController extends Controller
{
    public $lang = 'en';
    
    public function __construct()
    {
        $this->lang = app()->getLocale();
    }

    public function index(Request $request)
    { 
        $products = ShopCartFacade::index(['user_id'=>$request->user()->id]);
       // dd($products);
        return view('web.shop.cart',compact('products'));
    }
    public function checkout(Request $request)
    { 
        $products = ShopCartFacade::index(['user_id'=>$request->user()->id]);
        if (count($products) == 0) {
            return redirect()->route('web.cart.index');
        }
        $countries = DB::table('shop_countries')->select('id','name_'.$this->lang.' as name')->get();
        $shipping_methods = DB::table('shop_shipping_methods')->select('id','name_'.$this->lang.' as name','cost')->get();

        return view('web.shop.checkout',compact('products','shipping_methods','countries'));
    }

    public function store(Request $request)
    { 
        $request->validate(['product_id' => 'required|exists:shop_products,id']);
        $request->merge(['qty' => 1]);

       // dd($request);

        abort_unless(ShopCartFacade::create($request), 422);

        return response()->json([
            'status' => true,
            'message' => __('web.product_added_to_cart'),
        ],200);
    }

    public function update(Request $request)
    { 
        // dd($request->all());
        $request->validate([
            'products' => 'required|array|max:100',
            'products.*.product_id' => 'required|exists:shop_products,id',
            'products.*.qty' => 'required|integer|min:1|max:2147483647',
        ]);
        
        ShopCartFacade::update($request);
        
        return redirect()->back()->with('success_message', true);
    }

    public function destroy (Request $request,Cart $cart)
    { 
        abort_unless((string) $cart->user_id === (string) $request->user()->getAuthIdentifier(), 404);
        ShopCartFacade::destroy($cart);
        return redirect()->back()->with('success_message', true);
    }

    public function destroyAll (Request $request)
    { 
        ShopCartFacade::destroyAll($request->user()->id);
        return redirect()->back()->with('success_message', true);
    }
}
