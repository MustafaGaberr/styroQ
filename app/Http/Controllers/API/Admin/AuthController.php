<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ThrottleAuthentication;
use App\Models\User;
use Illuminate\Http\Request;
use App\Repository\Facades\AuthFacade;
use App\Repository\Facades\EmployeeFacade;
use App\Repository\Facades\SupplierAPIFacade;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public $successStatus = 200;
    
    public function login(Request $request)
    { 
        $request->validate(['email' => ['bail', 'required', 'string', 'max:254', new \App\Rules\NoEmailLineBreaks($request), 'email'],'password' => 'required|min:6']);
        $success = AuthFacade::login($request->email,$request->password);
        if ($success) {
            $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);

            return response()->json(['success' => $success], $this->successStatus);
        }
        return response()->json(["error" => "Your email Or Password is wrong.."], 401);
    }
    public function user(Request $request)
    {
        $success['user']=$request->user();
        return response()->json(['success' => $success], 200);
    }
    
    public function logout(Request $request)
    {
        AuthFacade::logout($request->user());
        return response()->json(['success' => 'done'], 200);
    }
    
    
}
