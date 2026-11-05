<?php 

namespace App\Repository\Interfaces;

use App\Models\Category;
use Illuminate\Http\Request;

interface CategoryRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): bool;
    public function update (Request $request,Category $category): bool;
    public function destroy(Category $category) : bool;
}