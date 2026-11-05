<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Shop\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Test extends Command
{
    /**
    * The name and signature of the console command.
    *
    * @var string
    */
    protected $signature = 'test:code';
    
    /**
    * The console command description.
    *
    * @var string
    */
    protected $description = 'Command description';
    
    /**
    * Execute the console command.
    *
    * @return int
    */
    public function handle()
    {
        dd(Order::find(4)->toArray());
        // foreach (Product::all() as $product) {
        //     $images = Storage::disk('public')->files("images/products/$product->id");
        //     $data = [];
        //     foreach ($images as $image) {
        //         $data[] = ['link' => 'https://styroq.com/shop','product_id' => $product->id, 'image' => basename($image)];
        //     }
        //     DB::table('product_images')->insert($data);
        // }
        
        // DB::table('site_data')->insert([
        //      ['key' => 'video4_link','title' => 'Video4 Link', 'value_en' => 'bxsDQGA8D-Q', 'value_ar' => 'bxsDQGA8D-Q', 'type' => 'text'],
        //      ['key' => 'video_title','title' => 'Video Title', 'value_en' => 'Innovations and Stories from StyroQ', 'value_ar' => 'Innovations and Stories from StyroQ', 'type' => 'text'],
        // ]);
        // DB::table('site_data')->insert([
        //      ['key' => 'header_image2','title' => 'Header Image 2', 'value_en' => '9KVuqztMpq2JD5pGHk4FDQR4Mb0JXMHf8IGLLiV02.jpg', 'value_ar' => '9KVuqztMpq2JD5pGHk4FDQR4Mb0JXMHf8IGLLiV02.jpg', 'type' => 'image'],
        // ]);
        
    }
    
    
}
