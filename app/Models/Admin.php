<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Admin extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $table  = 'admins';
    protected $hidden = ['password'];
    protected $guarded = [];

    public function getProviderName(): string
    {
        return 'admins';
    }

    
}
