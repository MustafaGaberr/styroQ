<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Admin\{
    AuthController,PublicController,
    SiteDataController,ProductsController,
    ProductCategoriesController,CategoriesController,
    ImagesController,
    ProductImagesController,
    ResourcesController
};
use App\Http\Controllers\API\Admin\Shop\CategoriesController as ShopCategoriesController;
use App\Http\Controllers\API\Admin\Shop\ProductsController as ShopProductsController;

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
Route::post('login', [AuthController::class,'login']);
    
Route::group(["middleware" => ["auth:api"]], function(){
    Route::post('logout', [AuthController::class,'logout']);
    Route::get('user', [AuthController::class,'user']);
    Route::get('home', [PublicController::class,'home']);
    Route::delete('images', [ImagesController::class,'destroy']);
    Route::apiResource('images', ImagesController::class)->only('index','store');

    Route::get('messages', [PublicController::class,'messages']);
    Route::get('export-messages', [PublicController::class,'exportMessages']);
    Route::resource('site_data',SiteDataController::class);
    Route::resource('categories',CategoriesController::class);
    Route::resource('resources',ResourcesController::class);
    
    Route::resource('products',ProductsController::class);
    Route::resource('product_images',ProductImagesController::class)->only('store','update','destroy');
    Route::put('update_sections/{product_id}', [ProductsController::class,'updateSections']);
    Route::post('update_product/{product_id}', [ProductsController::class,'update']);
    Route::post('update_resource/{product_id}', [ResourcesController::class,'update']);
    
    Route::resource('product_categories',ProductCategoriesController::class);
    Route::post('update_product_categories/{product_category_id}', [ProductCategoriesController::class,'update']);
    
    Route::post('update_shop_product/{product_id}', [ShopProductsController::class,'update']);
    Route::resource('shop_categories',ShopCategoriesController::class);
    Route::resource('shop_products',ShopProductsController::class);

});
