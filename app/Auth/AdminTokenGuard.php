<?php

namespace App\Auth;

use App\Models\Admin;
use Laravel\Passport\Guards\TokenGuard;
use Laravel\Passport\Token;

class AdminTokenGuard extends TokenGuard
{
    protected function authenticateViaBearerToken($request): ?Admin
    {
        // Passport validates the signature, lifetime and revocation, then checks our admin client repository.
        $admin = parent::authenticateViaBearerToken($request);
        $token = $admin instanceof Admin ? $admin->token() : null;

        return $token instanceof Token && AdminClientRepository::isReserved($token->client_id) ? $admin : null;
    }

    protected function authenticateViaCookie($request): ?Admin
    {
        return null;
    }
}
