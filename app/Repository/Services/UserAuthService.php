<?php

namespace App\Repository\Services;

use App\Models\User;
use \Illuminate\Support\Facades\Facade;
use App\Repository\Interfaces\UserAuthRepositoryInterface;
use Illuminate\Http\Request;

class UserAuthService extends Facade
{
    protected $UserAuthRepository;
    public function __construct(UserAuthRepositoryInterface $UserAuthRepository)
    {
        $this->UserAuthRepository = $UserAuthRepository;
    }
   
    public function login(string $email,string $password){
        return $this->UserAuthRepository->login($email,$password);
    }
    public function Register(Request $request){
        return $this->UserAuthRepository->logout($request);
    }

    public function logout(User $model){
        return $this->UserAuthRepository->logout($model);
    }

}