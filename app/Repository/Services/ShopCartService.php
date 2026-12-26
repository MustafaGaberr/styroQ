<?php

namespace App\Repository\Services;

use App\Models\Shop\Cart;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ShopCartRepositoryInterface;

class ShopCartService extends Facade
{
    protected $CartRepositoryInterface;
    public function __construct(ShopCartRepositoryInterface $CartRepositoryInterface)
    {
        $this->CartRepositoryInterface = $CartRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->CartRepositoryInterface->index($filter);
    }

    public function count(int $userId): int {
        return $this->CartRepositoryInterface->count($userId);
    }

    public function create(Request $request): bool {
        //dd($request);
        return $this->CartRepositoryInterface->create($request);
    }
    public function update(Request $request): bool {
        //dd($request);
        return $this->CartRepositoryInterface->update($request);
    }

    public function destroy(Cart $cart) : bool {
        return $this->CartRepositoryInterface->destroy($cart);
    }

    public function destroyAll(int $user_id) : bool {
        return $this->CartRepositoryInterface->destroyAll($user_id);
    }

}