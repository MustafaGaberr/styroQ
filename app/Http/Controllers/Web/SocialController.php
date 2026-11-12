<?php

namespace App\Http\Controllers\Web;

use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class SocialController extends Controller
{
    public function redirect($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, $provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();

            $user = User::where($provider.'_id', $socialUser->getId())
            ->orWhere('email', $socialUser->getEmail())->first();

            if ($user) {
                $user->update([
                    $provider.'_id' => $socialUser->getId(),
                    'name' => $socialUser->getName(),
                    'email' => $socialUser->getEmail(),
                ]);
            }else{
                $user = User::create([
                    'name' => $socialUser->getName(),
                    'email' => $socialUser->getEmail(),
                    $provider.'_id' => $socialUser->getId(),
                ]);
            }
            Auth::login($user);

            return redirect($request->session()->pull('url.intended_receipt', route('web.shop')));
           
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'Something went wrong.');
        }
    }
}

