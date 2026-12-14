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

    public function findActive(string|int $id): ?Client
    {
        if (! self::isReserved($id)) {
            return null;
        }

        $client = parent::findActive($id);

        if ($client && self::isReserved($client->getKey()) && $client->provider === 'admins'
            && $client->user_id === null && $client->owner_id === null
            && $client->hasGrantType('personal_access') && ! $client->hasGrantType('password')) {
            // The reserved client can issue only personal tokens. Keep legacy integer IDs
            // usable even when an administrator happens to have the same numeric ID.
            $personalClient = clone $client;
            $personalClient->grant_types = ['personal_access'];

            return $personalClient;
        }

        return null;
    }

    public function personalAccessClient(string $provider): Client
    {
        $id = config('auth.guards.api.client_id');
        $client = $provider === 'admins' && self::isReserved($id) ? $this->findActive($id) : null;

        // Passport 13's personal grant no longer checks a configured client secret.
        $secret = config('auth.guards.api.client_secret');
        if (! $client || ! OAuthClientSecrets::matches($client, $secret, allowImplicitLegacy: true)) {
            throw new ServiceUnavailableHttpException(null, 'Administrator token issuance is unavailable.');
        }

        return $client;
    }
}
