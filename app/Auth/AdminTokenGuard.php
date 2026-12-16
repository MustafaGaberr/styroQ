<?php

namespace App\Auth;

use App\Models\Admin;
use Laravel\Passport\Guards\TokenGuard;
use Laravel\Passport\AccessToken;

class AdminTokenGuard extends TokenGuard
{
    protected function authenticateViaBearerToken(): ?Admin
    {
        // Passport validates the signature, lifetime and revocation, then checks our admin client repository.
        $admin = parent::authenticateViaBearerToken();
        $token = $admin instanceof Admin ? $admin->token() : null;

        $ttl = max(1, min(24, (int) config('auth.admin_token_hours', 8)));

        return $token instanceof AccessToken && AdminClientRepository::isReserved($token->oauth_client_id)
            && $token->created_at && $token->created_at->gt(now()->subHours($ttl)) ? $admin : null;
    }

    protected function authenticateViaCookie(): ?Admin
    {
        return null;
    }
}
