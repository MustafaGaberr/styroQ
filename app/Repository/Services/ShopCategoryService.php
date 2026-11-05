<?php

namespace App\Repository\Services;

use App\Models\Shop\Category;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ShopCategoryRepositoryInterface;

class ShopCategoryService extends Facade
{
    protected $CategoryRepositoryInterface;
    public function __construct(ShopCategoryRepositoryInterface $CategoryRepositoryInterface)
    {
        $this->CategoryRepositoryInterface = $CategoryRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->CategoryRepositoryInterface->index($filter);
    }

    public function create(Request $request): bool {
        return $this->CategoryRepositoryInterface->create($request);
    }

    public function update (Request $request,Category $category): bool {
        return $this->CategoryRepositoryInterface->update($request,$category);
    }
    
    public function destroy(Category $category) : bool {
        return $this->CategoryRepositoryInterface->destroy($category);
    }

}