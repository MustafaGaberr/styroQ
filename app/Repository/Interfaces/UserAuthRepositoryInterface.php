<?php

namespace App\Repository\Interfaces;
use Illuminate\Http\Request;
use App\Models\User;

interface UserAuthRepositoryInterface {
    public function login(string $email,string $password);
    public function Register(Request $request);
    public function logout(User $model);
}