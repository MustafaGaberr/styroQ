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
            $q->where('cart.user_id', $filter['user_id']);
        })
        ->join('shop_products as p', 'p.id', '=', 'cart.product_id')
        // ->join('shop_categories as c', 'c.id', '=', 'p.category_id')
        ->get();

        // $data = $this->model->with('product:id,name_'.$this->lang.',image,price,discount')->where('user_id', auth()->user()->id)->get();
        // dd($data->toArray());
        return $data;
    }
    
    public function count(int $userId): int {
        return (int) DB::table('shop_carts as cart')
            ->join('shop_products as p', 'p.id', '=', 'cart.product_id')
            ->where('cart.user_id', $userId)
            ->sum('cart.qty');
    }

    public function create(Request $request): bool
    {
        $userId = $request->user()->id;

        return DB::transaction(function () use ($request, $userId) {
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $query = $this->model->where('user_id', $userId);
            $item = (clone $query)->where('product_id', $request->product_id)->first();
            if ($item !== null) {
                return $item->qty < 2147483647 && $item->increment('qty') === 1;
            }
            if ($query->count() >= 100) {
                return false;
            }

            $this->model->create(['user_id' => $userId, 'product_id' => $request->product_id, 'qty' => 1]);

            return true;
        });
    }

    public function update(Request $request): bool {
        $userId = $request->user()?->id ?? auth()->id();
        
        $byProduct = [];
        foreach ($request->input('products', []) as $product) {
            $productId = (int) $product['product_id'];
            $qty = max(1, (int) $product['qty']);
            $byProduct[$productId] = [
                'user_id' => $userId,
                'product_id' => $productId,
                'qty' => $qty,
            ];
        }
        $data = array_values($byProduct);
        
        DB::transaction(function () use ($userId, $data) {
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $this->model->where('user_id', $userId)->delete();
            if ($data !== []) {
                $this->model->insert($data);
            }
        });

        return true;
    }
    
    public function destroy(Cart $cart) : bool {
        return DB::transaction(function () use ($cart) {
            DB::table('users')->where('id', $cart->user_id)->lockForUpdate()->first();

            return $this->model->whereKey($cart->id)->where('user_id', $cart->user_id)->delete() === 1;
        });
    }
    
    public function destroyAll(int $user_id) : bool {
        return DB::transaction(function () use ($user_id) {
            DB::table('users')->where('id', $user_id)->lockForUpdate()->first();

            return $this->model->where('user_id', $user_id)->delete() > 0;
        });
    }
}