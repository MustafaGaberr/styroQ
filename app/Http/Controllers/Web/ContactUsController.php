<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Repository\Facades\ContactUsFacade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactUsController extends Controller
{
    public $lang = 'en';
    
    public function __construct()
    {
        $this->lang = app()->getLocale();
    }

    public function contact(Request $request)
    { 
        return view('web.contact');
    }

    public function store_contact_us_message(Request $request)
    { 
        $request->validate([
            'name' => 'required|max:100',
            'phone' => 'nullable|max:15',
            'email' => 'required|email|max:100',
            'message' => 'required|min:10|max:200',
        ]);
        ContactUsFacade::create($request);
        return redirect()->back()->with('success_message', true);
    }
    
}
