<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class FeedController extends Controller
{
    public function facebookCatalog()
    {
        // Cache key & TTL (seconds). Adjust TTL for how frequently your inventory changes.
        $cacheKey = 'facebook_product_feed';
        $ttl = 60 * 30; // 30 minutes (adjust as needed)

        $xml = Cache::remember($cacheKey, $ttl, function () {
            $query = Product::query();
            if (Schema::hasColumn('products', 'published')) {
                $query->where('published', true);
            }
            $products = $query->get();

            // Render a Blade view into a string
            return View::make('feeds.facebook', compact('products'))->render();
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}

