<?php

namespace App\Auth;

use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

class PublicOAuthClientRepository extends ClientRepository
{
    public function findActive(string|int $id): ?Client
    {
        $client = parent::findActive($id);

        // Check the stored ID so database-equivalent spellings are reserved too.
        return $client && ! AdminClientRepository::isReserved($client->getKey()) ? $client : null;
    }

    public function personalAccessClient(string $provider): Client
    {
        if ($provider === 'users') {
            $client = parent::personalAccessClient($provider);
            if (! AdminClientRepository::isReserved($client->getKey())) {
                return $client;
            }
        }

        throw new \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException(null, 'Customer token issuance is unavailable.');
    }
}
