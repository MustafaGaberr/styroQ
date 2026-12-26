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
            'cart_count' => ShopCartFacade::count($request->user()->id),
        ],200);
    }

    public function update(Request $request)
    { 
        // dd($request->all());
        $request->validate([
            'products' => 'present|array|max:100',
            'products.*.product_id' => 'required|exists:shop_products,id',
            'products.*.qty' => 'required|integer|min:1|max:2147483647',
        ]);
        
        ShopCartFacade::update($request);

        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'status' => true,
                'message' => __('web.success_message'),
            ], $this->cartSummary($request->user()->id)), 200);
        }
        
        return redirect()->back()->with('success_message', true);
    }

    public function destroy (Request $request,Cart $cart)
    { 
        abort_unless((string) $cart->user_id === (string) $request->user()->getAuthIdentifier(), 404);
        ShopCartFacade::destroy($cart);

        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'status' => true,
            ], $this->cartSummary($request->user()->id)), 200);
        }

        return redirect()->back()->with('success_message', true);
    }

    public function destroyAll (Request $request)
    { 
        ShopCartFacade::destroyAll($request->user()->id);
        return redirect()->back()->with('success_message', true);
    }

    private function cartSummary(int $userId): array
    {
        $products = ShopCartFacade::index(['user_id' => $userId]);

        return [
            'products' => $products,
            'cart_count' => ShopCartFacade::count($userId),
            'subtotal' => round($products->sum(fn ($item) => (float) $item->price * (int) $item->qty), 3),
            'total' => round($products->sum(fn ($item) => (float) $item->final_price * (int) $item->qty), 3),
        ];
    }
}
