<?php

namespace App\Auth;

use Illuminate\Database\Eloquent\Builder;
use Laravel\Passport\Passport;
use Laravel\Passport\TokenRepository;

class CustomerTokenRepository extends TokenRepository
{
    public function findForUser($id, $userId)
    {
        return $this->forCustomer($userId)->whereKey($id)->first();
    }

    public function forUser($userId)
    {
        return $this->forCustomer($userId)->get();
    }

    private function forCustomer($userId): Builder
    {
        return Passport::token()->where('user_id', $userId)->whereHas('client', function (Builder $query) {
            $query->where('provider', 'users');
            $adminClientId = config('auth.guards.api.client_id');

            if (AdminClientRepository::isReserved($adminClientId)) {
                $query->whereKeyNot($adminClientId);
            }
        });
    }
}
