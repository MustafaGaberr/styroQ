<?php

namespace App\Auth;

use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

class PublicOAuthClientRepository extends ClientRepository
{
    public function findActive($id): ?Client
    {
        $client = parent::findActive($id);

        // Check the stored ID so database-equivalent spellings are reserved too.
        return $client && ! AdminClientRepository::isReserved($client->getKey()) ? $client : null;
    }
}
