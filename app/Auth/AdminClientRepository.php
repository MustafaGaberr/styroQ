<?php

namespace App\Auth;

use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AdminClientRepository extends ClientRepository
{
    public static function isReserved($id): bool
    {
        $configuredId = config('auth.guards.api.client_id');

        return (is_int($id) || is_string($id))
            && $configuredId !== null
            && (string) $configuredId !== ''
            && (string) $id === (string) $configuredId;
    }

    public function findActive($id): ?Client
    {
        if (! self::isReserved($id)) {
            return null;
        }

        $client = parent::findActive($id);

        if ($client && self::isReserved($client->getKey()) && $client->provider === 'admins'
            && $client->user_id === null && $client->personal_access_client
            && ! $client->password_client && $client->confidential()) {
            return $client;
        }

        return null;
    }

    public function personalAccessClient(): Client
    {
        return $this->findActive(config('auth.guards.api.client_id'))
            ?? throw new ServiceUnavailableHttpException(null, 'Administrator token issuance is unavailable.');
    }

    public function getPersonalAccessClientSecret(): ?string
    {
        return config('auth.guards.api.client_secret');
    }
}
