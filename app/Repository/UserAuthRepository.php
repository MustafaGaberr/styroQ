<?php

namespace App\Repository;

use App\Models\User;
use App\Repository\Interfaces\UserAuthRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

class UserAuthRepository implements UserAuthRepositoryInterface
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
   public function __construct(User $model)
   {
      $this->model = $model;
   }
   
   public function login(string $email,string $password)
   {
      $auth_user = $this->model->where('email',$email)->first();
      if(isset($auth_user)&&Hash::check($password, $auth_user->password)){
         $auth_user->tokens()->where('name', 'userApp')->delete();
         $tokenResult = $auth_user->createToken('userApp',['user']);
         $success['token'] =  $tokenResult->accessToken;
         $success['user'] =  $auth_user;
         return $success;
      }
      return false;
   }

   public function Register(Request $request){
      $auth_user = $this->model->create([
         'name'=>$request->name,
         'email'=>$request->email,
         'password'=>bcrypt($request->password),
      ]);
      $auth_user = $this->model->find($auth_user->id);
      $tokenResult = $auth_user->createToken('userApp',['user']);
      $success['token'] =  $tokenResult->accessToken;
      $success['user'] =  $auth_user;
      return $success;
   }
   
   public function logout($model)
   {
      $model->tokens()->where('name', 'userApp')->delete();
      return true;
   }
   
}