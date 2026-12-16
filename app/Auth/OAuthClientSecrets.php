<?php

namespace App\Auth;

use Laravel\Passport\Client;

final class OAuthClientSecrets
{
    public static function matches(Client $client, ?string $secret, bool $allowImplicitLegacy = false): bool
    {
        $stored = $client->getRawOriginal('secret');
        if (! is_string($stored) || $stored === '') {
            return false;
        }

        if (password_get_info($stored)['algo'] !== null) {
            return is_string($secret) && password_verify($secret, $stored);
        }

        // Passport 11 generated these plaintext secrets. Newly issued clients always use hashes.
        return preg_match('/\A[A-Za-z0-9]{40}\z/', $stored) === 1
            && (($secret === null && $allowImplicitLegacy) || (is_string($secret) && hash_equals($stored, $secret)));
    }
}
