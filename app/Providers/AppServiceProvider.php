<?php

namespace App\Providers;

use App\Models\ProductCategory;
use App\Models\SiteData;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{DB, Storage, View};

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $data = [];
        try{
            $data = SiteData::get()->pluck('value','key')->toArray();
            $categories = ProductCategory::all();
            $data['logos'] = Storage::disk('public')->files('images/logos');
            View::share('data', $data);
            View::share('categories', $categories);
        }catch(\Exception $e){}
    }
}
