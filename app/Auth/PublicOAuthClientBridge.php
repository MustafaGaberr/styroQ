<?php

namespace App\Auth;

use Laravel\Passport\Bridge\ClientRepository;

class PublicOAuthClientBridge extends ClientRepository
{
    public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool
    {
        $client = $this->clients->findActive($clientIdentifier);

        return $client !== null && OAuthClientSecrets::matches($client, $clientSecret);
    }
}
