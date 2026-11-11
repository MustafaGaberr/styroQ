<?php

namespace App\Repository;

use App\Models\Shop\Order;
use App\Repository\Facades\ShopCartFacade;
use App\Repository\Interfaces\ShopOrderRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Mail\OrderSuccessMail;
use Illuminate\Support\Facades\Mail;


class ShopOrderRepository implements ShopOrderRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Order $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = $this->model->with('details.product','shipping_method','country','user')
        ->when(isset($filter['status']), function ($q) use($filter) {
            $q->where('status', $filter['status']);
        })
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('email', 'like', '%'.$filter['search'].'%')
            ->orWhere('phone', 'like', '%'.$filter['search'].'%');
        })
        ->latest()->paginate(10);
        // $data = DB::table('shop_orders as order')
        // ->select('order.*','p.image','p.price','p.name_'.$this->lang. ' as name',
        // 'c.name_'.$this->lang. ' as category_name')
        // ->where('order.user_id', auth()->user()->id)
        // ->join('shop_products as p', 'p.id', '=', 'order.product_id')
        // ->join('shop_categories as c', 'c.id', '=', 'p.category_id')
        // ->get();
        
        return $data;
    }
    
    public function create(Request $request): Order {
        try {
            DB::beginTransaction();
            $user_id = $request->user()->id;
            $order = $this->model->create([
                'user_id' => $user_id,
                'fname' => $request->fname,
                'lname' => $request->lname,
                'email' => $request->email,
                'phone' => $request->phone,
                'address_1' => $request->address_1,
                'company' => $request->company,
                'country_id' => $request->country_id,
                'shipping_method_id' => $request->shipping_method_id,
                'address_2' => $request->address_2,
                'city' => $request->city,
                'postcode' => $request->postcode,
                'notes' => $request->notes,
            ]);
            $products = ShopCartFacade::index(['user_id'=>$user_id]);
            $details=[];
            foreach ($products as $product) {
                $details[] = [
                    'price' => $product->final_price,
                    'product_id' => $product->product_id,
                    'qty' => $product->qty,
                ];
            }
            ShopCartFacade::destroyAll($user_id);
            $order->details()->createMany($details);
            DB::commit();
            
            
            
            return $this->model->with('details')->find($order->id);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    
    public function updateStatus(Order $order, int $status): bool {
        return $order->update(['status' => $status]);
    }
    
    public function update(Request $request): bool {
        $userId = auth()->id();
        
        $this->model->where('user_id', $userId)->delete();
        
        $data = [];
        foreach ($request->products as $product) {
            $data[] = [
                'user_id' => $userId,
                'product_id' => $product['product_id'],
                'qty' => $product['qty'],
            ];
        }
        
        $this->model->insert($data);
        return true;
    }
    
    public function destroy(Order $order) : bool {
        return $order->delete();
    }
    
    public function destroyAll(int $user_id) : bool {
        return $this->model->where('user_id', $user_id)->delete();
    }
}