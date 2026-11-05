<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
    * Seed the application's database.
    *
    * @return void
    */
    
    public function run()
    {
        $this->call([UserTableSeeder::class]);
        $this->call([SiteDataTableSeeder::class]);
        $this->call([ProductTableSeeder::class]);
        $this->call([ContactUsTableSeeder::class]);
        $this->call([ResourcesTableSeeder::class]);
    }
}
