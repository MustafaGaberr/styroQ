<?php

namespace App\Repository\Services;

use App\Models\Admin;
use \Illuminate\Support\Facades\Facade;
use App\Repository\Interfaces\AuthRepositoryInterface;
use Illuminate\Http\Request;

class AuthService extends Facade
{
    protected $AuthRepository;
    public function __construct(AuthRepositoryInterface $AuthRepository)
    {
        $this->AuthRepository = $AuthRepository;
    }
   
    public function login(string $email,string $password){
        return $this->AuthRepository->login($email,$password);
    }
    public function logout(Admin $model){
        return $this->AuthRepository->logout($model);
    }

}