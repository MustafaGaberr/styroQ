<?php

namespace App\Repository\Services;

use App\Models\Shop\Order;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ShopOrderRepositoryInterface;

class ShopOrderService extends Facade
{
    protected $OrderRepositoryInterface;
    public function __construct(ShopOrderRepositoryInterface $OrderRepositoryInterface)
    {
        $this->OrderRepositoryInterface = $OrderRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->OrderRepositoryInterface->index($filter);
    }

    public function create(Request $request): Order {
        return $this->OrderRepositoryInterface->create($request);
    }
    public function update(Request $request): bool {
        return $this->OrderRepositoryInterface->update($request);
    }
    public function updateStatus(Order $order, int $status): bool {
        return $this->OrderRepositoryInterface->updateStatus($order, $status);
    }

    public function updateFulfillmentStatus(Order $order, string $fulfillmentStatus): Order {
        return $this->OrderRepositoryInterface->updateFulfillmentStatus($order, $fulfillmentStatus);
    }

    public function archive(Order $order): Order {
        return $this->OrderRepositoryInterface->archive($order);
    }

    public function restore(Order $order): Order {
        return $this->OrderRepositoryInterface->restore($order);
    }

    public function destroy(Order $order) : bool {
        return $this->OrderRepositoryInterface->destroy($order);
    }

    public function destroyAll(int $user_id) : bool {
        return $this->OrderRepositoryInterface->destroyAll($user_id);
    }

}