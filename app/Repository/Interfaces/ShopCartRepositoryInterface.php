<?php 

namespace App\Repository\Interfaces;

use App\Models\Shop\Cart;
use Illuminate\Http\Request;

interface ShopCartRepositoryInterface
{
    public function index(array $filter);
    public function count(int $userId): int;
    public function create(Request $request): bool;
    public function update(Request $request): bool;
    public function destroy(Cart $cart) : bool;
    public function destroyAll(int $user_id) : bool;
}