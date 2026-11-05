<?php

namespace App\Repository\Services;

use App\Models\ProductCategory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ProductCategoryRepositoryInterface;

class ProductCategoryService extends Facade
{
    protected $ProductCategoryRepositoryInterface;
    public function __construct(ProductCategoryRepositoryInterface $ProductCategoryRepositoryInterface)
    {
        $this->ProductCategoryRepositoryInterface = $ProductCategoryRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->ProductCategoryRepositoryInterface->index($filter);
    }

    public function create(Request $request): bool {
        return $this->ProductCategoryRepositoryInterface->create($request);
    }

    public function update (Request $request,ProductCategory $product_category): bool {
        return $this->ProductCategoryRepositoryInterface->update($request,$product_category);
    }
    
    public function destroy(ProductCategory $product_category) : bool {
        return $this->ProductCategoryRepositoryInterface->destroy($product_category);
    }

}