<?php 

namespace App\Repository\Interfaces;

use App\Models\Shop\Category;
use Illuminate\Http\Request;

interface ShopCategoryRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): bool;
    public function update (Request $request,Category $product_category): bool;
    public function destroy(Category $product_category) : bool;
}