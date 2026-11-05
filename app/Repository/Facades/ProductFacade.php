<?php

namespace App\Repository\Facades;
use Illuminate\Support\Facades\Facade;
class ProductFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'App\Repository\Services\ProductService';
    }
}