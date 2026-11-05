<?php

namespace App\Helpers;

use Illuminate\Container\Container;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class PaginationHelper
{
    public static function paginate(Collection $results, $showPerPage=10)
    {
        // dd($results);
        $pageNumber = Paginator::resolveCurrentPage('page');
        
        $totalPageNumber = $results->count();
        
        $data = self::paginator($results->forPage($pageNumber, $showPerPage), $totalPageNumber, $showPerPage, $pageNumber, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
        
        $data=$data->toArray();
        $data['data']= array_values($data['data']);
        return $data;
        
        
    }
    
    /**
    * Create a new length-aware paginator instance.
    *
    * @param  \Illuminate\Support\Collection  $items
    * @param  int  $total
    * @param  int  $perPage
    * @param  int  $currentPage
    * @param  array  $options
    * @return \Illuminate\Pagination\LengthAwarePaginator
    */
    protected static function paginator($items, $total, $perPage, $currentPage, $options)
    {
        return Container::getInstance()->makeWith(LengthAwarePaginator::class, compact(
            'items', 'total', 'perPage', 'currentPage', 'options'
        ));
    }
    
    
    public static function array_paginate($items, $perPage = 10, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof Collection ? $items : Collection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, $options);
    }
    
}