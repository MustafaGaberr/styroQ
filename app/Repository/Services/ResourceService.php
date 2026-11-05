<?php

namespace App\Repository\Services;

use App\Models\Resource;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ResourceRepositoryInterface;

class ResourceService extends Facade
{
    protected $ResourceRepositoryInterface;
    public function __construct(ResourceRepositoryInterface $ResourceRepositoryInterface)
    {
        $this->ResourceRepositoryInterface = $ResourceRepositoryInterface;
    }
   

    public function index(array $filter) {
        return $this->ResourceRepositoryInterface->index($filter);
    }

    public function create(Request $request): bool {
        return $this->ResourceRepositoryInterface->create($request);
    }

    public function update (Request $request,Resource $resource): bool {
        return $this->ResourceRepositoryInterface->update($request,$resource);
    }
    
    public function destroy(Resource $resource) : bool {
        return $this->ResourceRepositoryInterface->destroy($resource);
    }

}