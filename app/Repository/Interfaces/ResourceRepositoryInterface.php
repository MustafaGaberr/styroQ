<?php 

namespace App\Repository\Interfaces;

use App\Models\Resource;
use Illuminate\Http\Request;

interface ResourceRepositoryInterface
{
    public function index(array $filter);
    public function create(Request $request): bool;
    public function update (Request $request,Resource $resource): bool;
    public function destroy(Resource $resource) : bool;
}