<?php

namespace App\Repository;

use App\Models\SiteData;
use App\Repository\Interfaces\SiteDataRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


class SiteDataRepository implements SiteDataRepositoryInterface {
    
    protected $model;
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(SiteData $model)
    {
        $this->model = $model;
    }
    
    public function index(array $filter) 
    {
        $data = $this->model
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('title', 'like', '%'.$filter['search'].'%');
        })->get();
        
        return $data;
    }
    
    public function update(Request $request,SiteData $siteData) 
    {
        $data=[
            'title' =>$request->title,
            'value_en' => $request->value_en,
            'value_ar' => $request->value_ar,
        ];
        if ($request->image) {
            $filePath = $request->image->store('images/site', 'public');
            $image=basename($filePath);
            $data['value_en'] = $image;
            $data['value_ar'] = $image;
            if ($siteData->value_en) {
                Storage::disk('public')->delete('images/site/'.$siteData->value_en);
            }
        }elseif ($siteData->type == 'image') {
            if ($siteData->value_en) {
                Storage::disk('public')->delete('images/site/'.$siteData->value_en);
            }
            $data['value_en'] = null;
            $data['value_ar'] = null;
        }

        return $siteData->update($data);
    }
    
    
    
    
    
}