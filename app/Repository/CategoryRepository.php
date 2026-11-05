<?php

namespace App\Repository;

use App\Models\Category;
use App\Repository\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;


class CategoryRepository implements CategoryRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Category $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        
        $data = DB::table('categories')
        ->select('categories.*','categories.name_'.$this->lang. ' as name',DB::raw('count(resources.category_id) as resources'))
        ->leftJoin('resources', 'categories.id', '=', 'resources.category_id')
        ->when(isset($filter['search']), function ($q) use($filter) {
            $q->where('categories.name_'.$this->lang, 'like', '%'.$filter['search'].'%');
        })
        ->groupBy('categories.id','categories.name_en','categories.name_ar')->paginate();
        
        return $data;
    }
    
    public function create(Request $request): bool {
        $this->model->create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
        ]);
        return true;
    }

    public function update(Request $request,Category $category): bool { 
        $data=[
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
        ];
        return $category->update($data);
    }
    
    public function destroy(Category $category) : bool {
        $category->delete();
        return true;
    }
}