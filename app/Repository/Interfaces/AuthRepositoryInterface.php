<?php

namespace App\Repository\Interfaces;
use App\Models\Admin;

interface AuthRepositoryInterface {
    public function login(string $email,string $password);
    public function logout(Admin $model);
}