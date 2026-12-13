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
            $q->where(function ($query) use ($filter) {
                $term = '%'.$filter['search'].'%';
                $query->where('email', 'like', $term)->orWhere('phone', 'like', $term);
            });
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
            // Serialize checkout for the same customer and preserve the original cart on failure.
            DB::table('users')->where('id', $user_id)->lockForUpdate()->first();
            $shipping = DB::table('shop_shipping_methods')->where('id', $request->shipping_method_id)->first();
            abort_if($shipping === null, 422);
            $products = ShopCartFacade::index(['user_id' => $user_id]);
            abort_if($products->isEmpty(), 422);
            $totalFils = (int) round((float) $shipping->cost * 1000);
            abort_if($totalFils < 0, 422);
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
                'payment_shipping' => $shipping->cost,
                'payment_currency' => 'KWD',
            ]);
            $details = [];
            foreach ($products as $product) {
                $unitFils = (int) round((float) $product->final_price * 1000);
                abort_if($unitFils < 0 || (int) $product->qty < 1, 422);
                $totalFils += $unitFils * (int) $product->qty;
                abort_if($totalFils > 999999999999999, 422);
                $details[] = [
                    'price' => number_format($unitFils / 1000, 3, '.', ''),
                    'product_id' => $product->product_id,
                    'qty' => $product->qty,
                ];
            }
            abort_if($totalFils <= 0, 422);
            $order->update(['payment_amount' => number_format($totalFils / 1000, 3, '.', '')]);
            ShopCartFacade::destroyAll($user_id);
            $order->details()->createMany($details);
            DB::commit();
            
            
            
            return $this->model->with('details')->find($order->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    
    public function updateStatus(Order $order, int $status): bool {
        if ($order->payment_amount !== null) {
            abort_unless((int) $order->status === $status, 409);

            return true;
        }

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
        $deleted = $this->model->whereKey($order->id)->whereNull('mf_invoice_started_at')
            ->whereNull('payment_amount')->delete();
        abort_unless($deleted === 1, 409);

        return true;
    }
    
    public function destroyAll(int $user_id) : bool {
        return $this->model->where('user_id', $user_id)->delete();
    }
}