<?php

namespace App\Providers;

use App\Models\Shop\Order;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    public function register()
    {
        $Repositories=['Auth','ProductCategory','Product','SiteData','ContactUs','Resource','Category','ShopCategory','ShopProduct','ShopCart','ShopOrder'];
        foreach ($Repositories as $repo) {
            $this->app->bind("App\Repository\Interfaces\\".$repo."RepositoryInterface","App\Repository\\".$repo."Repository");
        }
    }
    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        Order::observe(new \App\Observers\OrderObserver());
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
