<?php

namespace App\Providers;

use App\Auth\AdminClientRepository;
use App\Auth\AdminTokenGuard;
use App\Auth\CustomerTokenRepository;
use App\Auth\PublicOAuthClientRepository;
use App\Auth\PublicOAuthClientBridge;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Bridge\ClientRepository as OAuthClientRepository;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Http\Controllers\AuthorizedAccessTokenController;
use Laravel\Passport\Http\Controllers\PersonalAccessTokenController;
use Laravel\Passport\Passport;
use Laravel\Passport\PassportUserProvider;
use Laravel\Passport\TokenRepository;
use League\OAuth2\Server\ResourceServer;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    public function register()
    {
        $this->app->bind(OAuthClientRepository::class, PublicOAuthClientBridge::class);
        $this->app->when(PublicOAuthClientBridge::class)
            ->needs(ClientRepository::class)
            ->give(PublicOAuthClientRepository::class);

        Passport::$clientUuids = false;
        Passport::$registersJsonApiRoutes = true;

        $this->app->when([AuthorizedAccessTokenController::class, PersonalAccessTokenController::class])
            ->needs(TokenRepository::class)
            ->give(CustomerTokenRepository::class);
    }

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        Passport::authorizationView('auth.oauth.authorize');
        ResetPassword::createUrlUsing(function ($user, string $token): string {
            $path = route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false);

            return rtrim(config('app.url'), '/').$path;
        });

        Auth::extend('admin-passport', function ($app, $name, array $config) {
            $provider = new PassportUserProvider(Auth::createUserProvider($config['provider']), $config['provider']);
            $guard = new AdminTokenGuard(
                $app->make(ResourceServer::class),
                $provider,
                $app->make(AdminClientRepository::class),
                $app['encrypter'],
                $app['request']
            );
            $app->refresh('request', $guard, 'setRequest');

            return $guard;
        });

        // $this->registerPolicies();
        // Passport::tokensCan([
        //     'admin' => 'Admin Console',
        //     'user' => 'Users Console'
        // ]);
    }
}
