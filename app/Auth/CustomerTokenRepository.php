<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Laravel\Passport\TokenRepository;

class CustomerTokenRepository extends TokenRepository
{
    public function findForUser(string $id, Authenticatable $user): ?Token
    {
        return $this->forCustomer($user)->whereKey($id)->first();
    }

    public function forUser(Authenticatable $user): Collection
    {
        return $this->forCustomer($user)->get();
    }

    private function forCustomer(Authenticatable $user): Builder
    {
        abort_unless($user instanceof User, 403);

        return Passport::token()->newQuery()->where('user_id', $user->getAuthIdentifier())
            ->where('revoked', false)->where('expires_at', '>', now())
            ->with('client')->whereHas('client', function (Builder $query) {
            $query->where('provider', 'users');
            $adminClientId = config('auth.guards.api.client_id');

            if (AdminClientRepository::isReserved($adminClientId)) {
                $query->whereKeyNot($adminClientId);
            }
        });
    }
}
