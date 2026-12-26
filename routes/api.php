<?php

use App\Http\Controllers\Web\BlogsController;
use App\Http\Middleware\ThrottleAuthentication;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Admin\{
    AuthController,
    PublicController,
    SiteDataController,
    ProductsController,
    ProductCategoriesController,
    CategoriesController,
    ImagesController,
    ProductImagesController,
    ResourcesController
};
use App\Http\Controllers\API\Admin\Shop\CategoriesController as ShopCategoriesController;
use App\Http\Controllers\API\Admin\Shop\OrdersController;
use App\Http\Controllers\API\Admin\Shop\ProductsController as ShopProductsController;
use App\Http\Controllers\API\Admin\Shop\ProductImagesController as ShopProductImagesController;
use App\Http\Controllers\API\Admin\Blog\PostCategoriesController as PostCategoriesController;
use App\Http\Controllers\API\Admin\Blog\PostsController as PostsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::post('login', [AuthController::class, 'login'])
    ->withoutMiddleware('throttle:api')
    ->middleware(ThrottleAuthentication::class.':admin');

Route::group(["middleware" => ["auth:api"]], function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::get('home', [PublicController::class, 'home']);
    Route::delete('images', [ImagesController::class, 'destroy']);
    Route::apiResource('images', ImagesController::class)->only('index', 'store');

    Route::get('messages', [PublicController::class, 'messages']);
    Route::get('export-messages', [PublicController::class, 'exportMessages']);
    Route::resource('site_data', SiteDataController::class);
    Route::resource('categories', CategoriesController::class);
    Route::resource('resources', ResourcesController::class);

    Route::resource('products', ProductsController::class);
    Route::resource('product_images', ProductImagesController::class)->only('store', 'update', 'destroy');
    Route::put('update_sections/{product_id}', [ProductsController::class, 'updateSections']);
    Route::post('update_product/{product_id}', [ProductsController::class, 'update']);
    Route::post('update_resource/{product_id}', [ResourcesController::class, 'update']);

    Route::resource('product_categories', ProductCategoriesController::class);
    Route::post('update_product_categories/{product_category_id}', [ProductCategoriesController::class, 'update']);

    Route::post('update_shop_product/{product_id}', [ShopProductsController::class, 'update']);
    Route::resource('shop_categories', ShopCategoriesController::class);
    Route::resource('shop_products', ShopProductsController::class);
    Route::resource('orders', OrdersController::class);
    Route::post('orders/{order}/reconcile', [OrdersController::class, 'reconcile']);
    Route::post('orders/{order}/archive', [OrdersController::class, 'archive']);
    Route::post('orders/{order}/restore', [OrdersController::class, 'restore']);
    Route::resource('shop_product_images', ShopProductImagesController::class)->only('store', 'destroy');

    Route::get('blogs_categories', [PostCategoriesController::class, 'index'])->name('blogs_categories');
    Route::post('blogs_categories_save', [PostCategoriesController::class, 'store'])->name('blogs_categories_save');
    Route::put('blogs_categories_update/{id}', [PostCategoriesController::class, 'update'])->name('blogs_categories_update');
    Route::delete('blogs_categories_delete/{id}', [PostCategoriesController::class, 'deleteCat'])->name('blogs_categories_delete');


    //blogs_posts
    Route::get('blogs_posts', [PostsController::class, 'index'])->name('blogs_posts');
    Route::post('blogs_posts_save', [PostsController::class, 'store'])->name('blogs_posts_save');
    Route::match(['post', 'put'], 'blogs_posts_update/{id}', [PostsController::class, 'update'])->name('blogs_posts_update');
    Route::delete('blogs_posts_delete/{id}', [PostsController::class, 'deleteCat'])->name('blogs_posts_delete');



});
