<?php

namespace App\Repository\Services;

use App\Models\SiteData;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request;
use App\Repository\Interfaces\SiteDataRepositoryInterface;

class SiteDataService extends Facade
{
    protected $SiteDataRepositoryInterface;
    public function __construct(SiteDataRepositoryInterface $SiteDataRepositoryInterface)
    {
        $this->SiteDataRepositoryInterface = $SiteDataRepositoryInterface;
    }
   

    public function index (array $filter) {

        return $this->SiteDataRepositoryInterface->index($filter);
        
    }

    public function update (Request $request,SiteData $siteData) {

        return $this->SiteDataRepositoryInterface->update($request,$siteData);
        
    }


}