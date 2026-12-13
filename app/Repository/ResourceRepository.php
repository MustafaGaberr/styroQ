<?php

namespace App\Repository;

use App\Models\Resource;
use App\Repository\Interfaces\ResourceRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class ResourceRepository implements ResourceRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Resource $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('resources')
        ->select('resources.*','resources.name_'.$this->lang. ' as name',
        'categories.name_'.$this->lang. ' as category_name')
        
        ->join('categories', 'categories.id', '=', 'resources.category_id')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('resources.name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        })
        ->when(isset($filter['category_id']), function ($q) use($filter) {
            $q->where('resources.category_id', $filter['category_id']);
        })->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        $filePath = $request->file('file')->store('resources', 'public');
        abort_if($filePath === false, 503);

        $this->model->create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'category_id' => $request->category_id,
            'path' => basename($filePath)
        ]);
        return true;
    }

    public function update(Request $request,Resource $resource): bool { 
        // dd($request->all());
        $data=[
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,            
            'category_id' => $request->category_id,
        ];
        $previous = $resource->path;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('resources', 'public');
            abort_if($filePath === false, 503);
            $data['path'] = basename($filePath);
        }

        $updated = $resource->update($data);
        if ($updated && isset($data['path']) && $previous) {
            Storage::disk('public')->delete('resources/'.basename($previous));
        }

        return $updated;
    }

    public function destroy(Resource $resource): bool {
        DB::transaction(function () use ($resource) {
            // Some legacy installations have this association; the verified production schema does not.
            if (Schema::hasColumn('sections', 'resource_id')) {
                DB::table('sections')->where('resource_id', $resource->id)->delete();
            }

            $resource->delete();
        });

        if ($resource->path) {
            Storage::disk('public')->delete('resources/'.basename($resource->path));
        }
        return true;
    }
    
    
    
    
    
}