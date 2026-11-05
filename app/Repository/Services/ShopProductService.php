<?php

namespace App\Repository\Services;

use App\Models\Shop\Product;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ShopProductRepositoryInterface;

class ShopProductService extends Facade
{
    protected $ProductRepositoryInterface;
    public function __construct(ShopProductRepositoryInterface $ProductRepositoryInterface)
    {
        $this->ProductRepositoryInterface = $ProductRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->ProductRepositoryInterface->index($filter);
    }

    public function create(Request $request): bool {
        return $this->ProductRepositoryInterface->create($request);
    }

    public function update (Request $request,Product $product): bool {
        return $this->ProductRepositoryInterface->update($request,$product);
    }
    
    public function destroy(Product $product) : bool {
        return $this->ProductRepositoryInterface->destroy($product);
    }

}