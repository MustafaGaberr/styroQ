<?php

namespace App\Auth;

use App\Models\Admin;
use Laravel\Passport\Bridge\AccessTokenRepository;
use Laravel\Passport\Bridge\ClientRepository;
use Laravel\Passport\Bridge\ScopeRepository;
use Laravel\Passport\Bridge\PersonalAccessGrant;
use Laravel\Passport\Passport;
use Laravel\Passport\PersonalAccessTokenFactory;
use Laravel\Passport\PersonalAccessTokenResult;
use Laravel\Passport\TokenRepository;
use Lcobucci\JWT\Parser;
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
        $privateKey = new CryptKey($key ?: 'file://'.Passport::keyPath('oauth-private.key'), null, false);

        // This server is used only after admin login and is separate from Passport's public OAuth server.
        $server = new AuthorizationServer(
            new ClientRepository($this->clients),
            app(AccessTokenRepository::class),
            app(ScopeRepository::class),
            $privateKey,
            app('encrypter')->getKey()
        );
        $server->enableGrantType(new PersonalAccessGrant(), Passport::personalAccessTokensExpireIn());

        $factory = new PersonalAccessTokenFactory($server, $this->clients, app(TokenRepository::class), app(Parser::class));

        try {
            return $factory->make($admin->getAuthIdentifier(), 'App');
        } catch (OAuthServerException $exception) {
            throw new ServiceUnavailableHttpException(null, 'Administrator token issuance is unavailable.', $exception);
        }
    }
}
