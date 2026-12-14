<?php

namespace App\Repository;

use App\Auth\AdminTokenIssuer;
use App\Models\Admin;
use App\Repository\Interfaces\AuthRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class AuthRepository implements AuthRepositoryInterface
{
   // use AuthAdminRepository;
   /**
   * @var Model
   */
   protected $model;
   /**
   * BaseRepository constructor.
   *
   * @param Model $model
   */
   public function __construct(Admin $model)
   {
      $this->model = $model;
   }
   
   public function login(string $email,string $password)
   {
      $auth_user = $this->model->where('email',$email)->first();
      if(isset($auth_user)&&Hash::check($password, $auth_user->password)){
         // $auth_user->tokens()->delete();
         $tokenResult = app(AdminTokenIssuer::class)->issue($auth_user);
         $success['token'] =  $tokenResult->accessToken;
         $success['user'] =  $auth_user;
         return $success;
      }
      return false;
   }
   
   public function logout(Admin $model)
   {
      $model->token()?->revoke();
      return true;
   }
   
}