<?php

namespace App\Repository;

use App\Models\Shop\Cart;
use App\Repository\Interfaces\ShopCartRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ShopCartRepository implements ShopCartRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Cart $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('shop_carts as cart')
        ->select('cart.*','p.image','p.price','p.name_'.$this->lang. ' as name','p.discount',
        DB::raw('p.price - (p.price * p.discount / 100) as final_price'))
        ->when(isset($filter['user_id']), function ($q) use($filter) {
            $q->where('cart.user_id', auth()->user()->id);
        })
        ->join('shop_products as p', 'p.id', '=', 'cart.product_id')
        // ->join('shop_categories as c', 'c.id', '=', 'p.category_id')
        ->get();

        // $data = $this->model->with('product:id,name_'.$this->lang.',image,price,discount')->where('user_id', auth()->user()->id)->get();
        // dd($data->toArray());
        return $data;
    }
    
    public function create(Request $request): bool {
        $userId = auth()->id();
        
        if (DB::table('shop_carts')->where('user_id', $userId)->count() > 100) { return false; }
        
        $model = $this->model
        ->where('product_id', $request->product_id)
        ->where('user_id', $userId)
        ->first();
        
        if ($model){
            $model->increment('qty', $request->qty);
        }else{
            $this->model->create([
                'user_id' => $userId,
                'product_id' => $request->product_id,
                'qty' => $request->qty,
            ]);
        }
        return true;
    }
    
    
    public function update(Request $request): bool {
        $userId = auth()->id();
        
        $data = [];
        foreach ($request->products as $product) {
            $data[] = [
                'user_id' => $userId,
                'product_id' => $product['product_id'],
                'qty' => $product['qty'],
            ];
        }
        
        DB::transaction(function () use ($userId, $data) {
            $this->model->where('user_id', $userId)->delete();
            $this->model->insert($data);
        });

        return true;
    }
    
    public function destroy(Cart $cart) : bool {
        return $cart->delete();
    }
    
    public function destroyAll(int $user_id) : bool {
        return $this->model->where('user_id', $user_id)->delete();
    }
}