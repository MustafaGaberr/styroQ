<?php

namespace App\Auth;

use App\Models\Admin;
use DateInterval;
use Illuminate\Contracts\Hashing\Hasher;
use Laravel\Passport\Bridge\AccessTokenRepository;
use Laravel\Passport\Bridge\ClientRepository;
use Laravel\Passport\Bridge\ScopeRepository;
use Laravel\Passport\Bridge\PersonalAccessGrant;
use Laravel\Passport\Passport;
use Laravel\Passport\PersonalAccessTokenFactory;
use Laravel\Passport\PersonalAccessTokenResult;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AdminTokenIssuer
{
    public function __construct(private AdminClientRepository $clients)
    {
    }

    public function issue(Admin $admin): PersonalAccessTokenResult
    {
        $key = str_replace('\\n', "\n", config('passport.private_key') ?? '');
        $privateKey = new CryptKey($key ?: 'file://'.Passport::keyPath('oauth-private.key'), null, Passport::$validateKeyPermissions);

        // This server is used only after admin login and is separate from Passport's public OAuth server.
        $server = new AuthorizationServer(
            new ClientRepository($this->clients, app(Hasher::class)),
            app(AccessTokenRepository::class),
            app(ScopeRepository::class),
            $privateKey,
            Passport::tokenEncryptionKey(app('encrypter'))
        );
        $ttl = max(1, min(24, (int) config('auth.admin_token_hours', 8)));
        $server->enableGrantType(new PersonalAccessGrant(), new DateInterval('PT'.$ttl.'H'));

        $factory = new PersonalAccessTokenFactory($server);

        try {
            return $factory->make($admin->getAuthIdentifier(), 'App', [], $admin->getProviderName());
        } catch (OAuthServerException $exception) {
            throw new ServiceUnavailableHttpException(null, 'Administrator token issuance is unavailable.', $exception);
        }
    }
}
