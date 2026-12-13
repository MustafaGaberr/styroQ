<?php

namespace App\Http\Controllers\Web;



use App\Http\Controllers\Controller;
use App\Http\Middleware\OrderReceiptAccess;
use App\Http\Middleware\ThrottleAuthentication;
use App\Models\User;
use App\Rules\NoEmailLineBreaks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Auth};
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
        
        $request->validate([
            'email' => ['bail', 'required', 'string', 'max:254', new NoEmailLineBreaks($request), 'email'],
            'password' => 'required|string|min:8',
        ]);

        $user = User::where('email', $request->email)->first();
        if (isset($user)&&Hash::check($request->password, $user->password)) {
            Auth::login($user);
            $request->attributes->set(ThrottleAuthentication::AUTHENTICATED, true);

            return OrderReceiptAccess::redirectAfterLogin($request);
        }
        throw ValidationException::withMessages([
            'email' => ['Your email Or Password is wrong.'],
        ]);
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
            'email' => ['bail', 'required', 'string', 'max:254', new NoEmailLineBreaks($request), 'email', 'unique:users,email'],
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);
        if (DB::table('users')->where('email', $request->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['The email has already been taken.'],
            ]);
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