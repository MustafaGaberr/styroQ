<?php

use App\Http\Controllers\Web\{
    AccountController,
    PublicController,
    SocialAuthController,
    AuthController
};
use App\Http\Controllers\{
    MyFatoorahController
};
use App\Http\Controllers\Web\Shop\CartsController;
use App\Http\Controllers\Web\Shop\ProductsController;
use App\Http\Controllers\Web\BlogsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use App\Http\Controllers\Web\SocialController;
use App\Http\Middleware\ThrottleAuthentication;

use App\Http\Controllers\Web\PostController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\TagController;
use App\Http\Controllers\FeedController;

use App\Http\Controllers\Web\ForgotPasswordController;
use App\Http\Controllers\Web\ResetPasswordController;

use App\Models\Post;
use App\Models\ProductCategory;
//use App\Models\Product;
use App\Models\Shop\Product;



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

// Use the existing URL with the storefront session; callbacks and webhooks remain public.
Route::get('myfatoorah', [MyFatoorahController::class, 'index'])->middleware('auth:web')->name('myfatoorah');

Route::get('auth/google', [SocialController::class, 'redirect']);
Route::get('auth/google/callback', [SocialController::class, 'callback']);

Route::get('/facebook-feed.xml', [FeedController::class, 'facebookCatalog']);

Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');

Route::get('/sitemap.xml', function () {
    $posts = Post::all();
    //$product_category = ProductCategory::all();
    $products = Product::all();
    $productsv = App\Models\Product::all();
    //dd($products);
    return response()->view('sitemap', compact('posts','products','productsv'))->header('Content-Type', 'application/xml');
});

Route::get('/merchant-feed.xml', function () {
    
    $products = Product::with('category')->get();
    $productsv = App\Models\Product::all();

        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->setIndent(true);

        // Root <rss>
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');

        // <channel>
        $xml->startElement('channel');
        $xml->writeElement('title', 'StyroQ');
        $xml->writeElement('link', url('/'));
        $xml->writeElement('description', 'Product feed for Google Merchant Center');
        //dd($products[0]);
        foreach ($products as $p) {
            $xml->startElement('item');

            $xml->writeElement('g:id', $p->id);
            $xml->writeElement('title', htmlspecialchars($p->name));
            $xml->writeElement('description', htmlspecialchars($p->description));
            $xml->writeElement('link', url('/product/'.$p->id));
            $xml->writeElement('g:image_link', url('/storages/images/shop/'.$p->image));
            $xml->writeElement('g:condition', 'new');

            // Price
            $xml->writeElement('g:price', number_format($p->final_price, 2) . ' kwt');

            // Availability
            $xml->writeElement('g:availability',  'in stock');

            // Brand example
            $xml->writeElement('g:brand', htmlspecialchars($p->brand ?? 'Styro Q'));

            // GTIN / MPN if you have them
            if ($p->gtin)  $xml->writeElement('g:gtin', $p->gtin);
            if ($p->mpn)   $xml->writeElement('g:mpn', $p->mpn);

            // Category (Google Taxonomy optional)
            if ($p->category) {
                $xml->writeElement('g:google_product_category', $p->category->name);
            }

            $xml->endElement(); // </item>
        }
        
        /*foreach ($productsv as $p) {
            $xml->startElement('item');

            $xml->writeElement('g:id', $p->id);
            $xml->writeElement('title', htmlspecialchars($p->name));
            $xml->writeElement('description', htmlspecialchars($p->description));
            $xml->writeElement('link', url('/product/'.$p->id));
            $xml->writeElement('g:image_link', url('/storages/images/products/'.$p->image));
            $xml->writeElement('g:condition', 'new');

            // Price
            $xml->writeElement('g:price', number_format($p->price, 2) . ' kwt');

            // Availability
            $xml->writeElement('g:availability', $p->stock > 0 ? 'in stock' : 'out of stock');

            // Brand example
            $xml->writeElement('g:brand', htmlspecialchars($p->brand ?? 'Brand'));

            // GTIN / MPN if you have them
            if ($p->gtin)  $xml->writeElement('g:gtin', $p->gtin);
            if ($p->mpn)   $xml->writeElement('g:mpn', $p->mpn);

            // Category (Google Taxonomy optional)
            if ($p->google_category) {
                $xml->writeElement('g:google_product_category', $p->google_category);
            }

            $xml->endElement(); // </item>
        }*/

        $xml->endElement(); // </channel>
        $xml->endElement(); // </rss>

        $output = $xml->outputMemory();

        return response($output, 200)
            ->header('Content-Type', 'application/xml');
    
    //return response()->view('sitemap', compact('posts','products'))->header('Content-Type', 'application/xml');
});

Route::group(['as' => 'web.', 'prefix' => LaravelLocalization::setLocale(), 'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath']], function () {
    //login
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(ThrottleAuthentication::class.':customer')->name('login');
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login.show');
    Route::get('/register', [AuthController::class, 'registerPage'])->name('register.show');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    
    
    // Forgot password request
    Route::get('forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLink'])
        ->middleware(ThrottleAuthentication::class.':recovery')->name('password.email');
    
    // Reset password form
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
    
    

    Route::get('/', [PublicController::class, 'home'])->name('home');
    Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
    // Route::get('/cart', [PublicController::class,'cart'])->name('cart');
    Route::post('/contact_us', [PublicController::class, 'store_contact_us_message'])->name('contact_us');
    // Route::get('/products', [PublicController::class,'products'])->name('products');
    Route::get('/product/{slug}', [PublicController::class, 'product'])->name('product');
    Route::get('/products/{slug}', [PublicController::class, 'category'])->name('category');
    Route::get('/resources', [PublicController::class, 'resources'])->name('resources');

   /* Route::get('/blogs', [BlogsController::class, 'index']);
    Route::get('/blog/{slug}', [BlogsController::class, 'single']);*/

    Route::get('/blogs', [PostController::class, 'index'])->name('blogs');
    Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('category.show');
    Route::get('/tag/{slug}', [TagController::class, 'show'])->name('tag.show');
    Route::get('/blogs/{postSlug}', [PostController::class, 'show'])->name('post.show');

    //shop
    Route::get('/shop', [ProductsController::class, 'index'])->name('shop');
    Route::get('/shop/{shop_product}', [ProductsController::class, 'show'])->name('shop.show');

    Route::get('/th/orders/{order_id}', [ProductsController::class, 'showOrders'])
        ->middleware(\App\Http\Middleware\OrderReceiptAccess::class)
        ->name('shop.showorder');

    Route::group(["middleware" => ["auth"]], function () {
        Route::get('/account', [AccountController::class, 'profile'])->name('account.profile');
        Route::put('/account/profile', [AccountController::class, 'updateProfile'])
            ->middleware(ThrottleAuthentication::class.':account')->name('account.profile.update');
        Route::get('/account/email/verify/{id}/{token}', [AccountController::class, 'verifyEmailChange'])
            ->name('account.email.verify');
        Route::delete('/account/email/pending', [AccountController::class, 'cancelEmailChange'])
            ->name('account.email.cancel');
        Route::post('/account/reconfirm/google', [AccountController::class, 'startGoogleReconfirmation'])
            ->middleware(ThrottleAuthentication::class.':account')->name('account.reconfirm.google');
        Route::post('/account/reconfirm/email', [AccountController::class, 'sendEmailReconfirmation'])
            ->middleware(ThrottleAuthentication::class.':account')->name('account.reconfirm.email');
        Route::get('/account/reconfirm/verify/{id}/{token}', [AccountController::class, 'verifyEmailReconfirmation'])
            ->name('account.reconfirm.verify');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])
            ->middleware(ThrottleAuthentication::class.':account')->name('account.password.update');
        Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
        Route::resource('cart', CartsController::class);
        Route::post('/cart_update', [CartsController::class, 'update'])->name('cart_update');
        Route::get('/checkout', [CartsController::class, 'checkout'])->name('checkout');
        Route::post('/checkout', [MyFatoorahController::class, 'checkout'])->name('invoice.url');
        Route::get('/th/orders/{order}/resume-payment', [MyFatoorahController::class, 'resume'])
            ->name('shop.resume-payment');
    });


});


//Admin Backend
Route::get('/admin', function () {
    return view('AdminConsole'); })->name('admin');
Route::get('/{lang}/admin', function () {
    return view('AdminConsole'); });
Route::get('/{lang}/admin/{any}', function ($any) {
    return view('AdminConsole'); })->where('any', '.*');
