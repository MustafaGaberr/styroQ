<?php

use App\Http\Controllers\Web\{
    PublicController,SocialAuthController,
    AuthController,
};
use App\Http\Controllers\{
    MyFatoorahController
};
use App\Http\Controllers\Web\Shop\CartsController;
use App\Http\Controllers\Web\Shop\ProductsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Route::group(['as'=>'web.','prefix' => LaravelLocalization::setLocale(),'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath' ]], function(){
    //login
    Route::post('/login', [AuthController::class,'login'])->name('login');
    Route::get('/login', [AuthController::class,'loginPage'])->name('login.show');
    Route::get('/register', [AuthController::class,'registerPage'])->name('register.show');
    Route::post('/register', [AuthController::class,'register'])->name('register');
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');

    Route::get('/', [PublicController::class,'home'])->name('home');
    Route::get('/contact', [PublicController::class,'contact'])->name('contact');
    // Route::get('/cart', [PublicController::class,'cart'])->name('cart');
    Route::post('/contact_us', [PublicController::class,'store_contact_us_message'])->name('contact_us');
    // Route::get('/products', [PublicController::class,'products'])->name('products');
    Route::get('/product/{slug}', [PublicController::class,'product'])->name('product');
    Route::get('/products/{slug}', [PublicController::class,'category'])->name('category');
    Route::get('/resources', [PublicController::class,'resources'])->name('resources');
    
    //shop
    Route::get('/shop', [ProductsController::class,'index'])->name('shop');
    
    Route::group(["middleware" => ["auth"]], function(){
        Route::resource('cart',CartsController::class);
        Route::post('/cart_update', [CartsController::class,'update'])->name('cart_update');
        Route::get('/checkout', [CartsController::class,'checkout'])->name('checkout');
        Route::post('/checkout', [MyFatoorahController::class,'checkout'])->name('invoice.url');
    });


});


//Admin Backend
Route::get('/admin', function () {return view('AdminConsole');})->name('admin');
Route::get('/{lang}/admin', function () { return view('AdminConsole');});
Route::get('/{lang}/admin/{any}', function ($any) {return view('AdminConsole');})->where('any', '.*');
