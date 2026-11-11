<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        // Create 10 categories
        //$categories = PostCategory::factory(10)->create();

        // Create 20 tags
        $tags = Tag::factory(20)->create();

        // Create 50 posts and attach random tags
        Post::factory(50)->create()->each(callback: function ($post) use ($tags) {
            $post->tags()->attach(
                $tags->random(rand(2, 5))->pluck('id')->toArray()
            );
        });
    }
}
