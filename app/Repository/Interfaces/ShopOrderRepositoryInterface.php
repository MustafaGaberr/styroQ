<?php 

namespace App\Repository\Interfaces;

use App\Models\Shop\Order;
use Illuminate\Http\Request;

interface ShopOrderRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): Order;
    public function update(Request $request): bool;
    public function updateStatus(Order $order, int $status): bool;
    public function updateFulfillmentStatus(Order $order, string $fulfillmentStatus): Order;
    public function archive(Order $order): Order;
    public function restore(Order $order): Order;
    public function destroy(Order $order) : bool;
    public function destroyAll(int $user_id) : bool;
}