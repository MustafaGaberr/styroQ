<?php 

namespace App\Repository\Interfaces;

use App\Models\Product;
use Illuminate\Http\Request;

interface ProductRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): bool;
    public function update (Request $request,Product $product): bool;
    public function destroy(Product $product) : bool;
}