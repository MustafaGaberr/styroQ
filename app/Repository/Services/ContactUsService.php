<?php

namespace App\Repository\Services;

use App\Models\ContactUs;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\ContactUsRepositoryInterface;

class ContactUsService extends Facade
{
    protected $ContactUsRepositoryInterface;
    public function __construct(ContactUsRepositoryInterface $ContactUsRepositoryInterface)
    {
        $this->ContactUsRepositoryInterface = $ContactUsRepositoryInterface;
    }
   

    public function index(array $filter) {

        return $this->ContactUsRepositoryInterface->index($filter);
        
    }

    public function create(Request $request):bool {

        return $this->ContactUsRepositoryInterface->create($request);
        
    }


}