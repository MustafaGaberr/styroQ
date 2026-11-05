<?php

namespace App\Http\Controllers\Web;



use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Repository\Facades\UserAuthFacade;
use App\Services\SubDomainService;
use Illuminate\Support\Facades\{Password,DB,View,Hash,Auth};
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{   
    protected $pages = [];
    // Show login page
    public function loginPage(Request $request)
    { 
        return view('web.login');  
    }
    public function registerPage(Request $request)
    { 
        return view('web.register');  
    }

    // Handle user login
    public function login(Request $request)
    { 
        // dd($request->all());
        $request->validate([
            'email' =>'required|email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::where('email', $request->email)->first();
        if (isset($user)&&Hash::check($request->password, $user->password)) {
            Auth::login($user);
            return redirect()->route('web.shop');
        }

        throw ValidationException::withMessages([
            'email' => ['Your email Or Password is wrong.'],
        ])->errorBag('login');
    }

    // Handle user logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->back();
    }

    // Handle user registration
    public function register(Request $request)
    {
        $request->validate([
            'email' =>'required|email|unique:users,email',
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);
        // dd($request->all());
        if (DB::table('users')->where('email', $request->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['The email has already been taken.'],
            ])->errorBag('register');
        }
        
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        
        Auth::login($user);
        
        return redirect()->route('web.shop');
    }
}