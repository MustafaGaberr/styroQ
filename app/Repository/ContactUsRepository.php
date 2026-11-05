<?php

namespace App\Repository;

use App\Models\ContactUs;
use App\Repository\Interfaces\ContactUsRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;


class ContactUsRepository implements ContactUsRepositoryInterface {
    
    protected $model;
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    
    public function __construct(ContactUs $model)
    {
       $this->model = $model;
    }
    public function index(array $filter) {
        $messages = DB::table('contact_us')
        ->when(isset($filter['search']), function ($query) use ($filter) {
            return $query->where('name' , 'like' , '%'.$filter['search'].'%')
            ->orWhere('email' , 'like' , '%'.$filter['search'].'%')
            ->orWhere('phone' , 'like' , '%'.$filter['search'].'%');
        })
        ->latest()->paginate(10);
        return $messages; 
    }
    
    public function create(Request $request):bool {
        
         $this->model->create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'message' => $request->message
        ]);
        return true;
        
    }
    
}