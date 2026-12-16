<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Rules\NoEmailLineBreaks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    public function showResetForm($token, Request $request)
    {
        //dd($request);
        $email = '';
        if($request->query('email')){
            $email = $request->query('email');
        }
        
        return response()->view('auth.reset-password', ['token' => $token, 'email' => $email], 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => ['bail', 'required', 'string', 'max:254', new NoEmailLineBreaks($request), 'email'],
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('web.login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }
}
