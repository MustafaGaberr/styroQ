<?php 

namespace App\Repository\Interfaces;

use App\Models\ProductCategory;
use Illuminate\Http\Request;

interface ProductCategoryRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): bool;
    public function update (Request $request,ProductCategory $product_category): bool;
    public function destroy(ProductCategory $product_category) : bool;
}