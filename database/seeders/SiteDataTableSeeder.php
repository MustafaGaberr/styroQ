<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SiteData;
use Illuminate\Support\Facades\DB;

class SiteDataTableSeeder extends Seeder
{
    /**
    * Run the database seeds.
    *
    * @return void
    */
    public function run()
    {
        DB::table('site_data')->insert([
            [
                'key' => 'hotline',
                'title' => 'HotLine',
                'value_en' => '+9651878976',
                'value_ar' => null,
            ],
            [
                'key' => 'hotline2',
                'title' => 'HotLine-2',
                'value_en' => '+9651878976',
                'value_ar' => null,
            ],
            [
                'key' => 'email',
                'title' => 'Email',
                'value_en' => 'info@styroq.com',
                'value_ar' => null,
            ],
            [
                'key' => 'email2',
                'title' => 'Email-2',
                'value_en' => 'info@styroq.com',
                'value_ar' => null,
            ],
            [
                'key' => 'address',
                'title' => 'Address',
                'value_en' => '104 Street, Factory Sabhan Industrial Area Block',
                'value_ar' => 'مصنع صبحان الصناعية قطعة رقم 3 شارع 104',
            ],
            [
                'key' => 'address2',
                'title' => 'Address-2',
                'value_en' => '104 Street, Factory Sabhan Industrial Area Block',
                'value_ar' => 'مصنع صبحان الصناعية قطعة رقم 3 شارع 104',
            ],
            [
                'key' => 'youtube',
                'title' => 'Youtube Link',
                'value_en' => 'https://www.youtube.com/channel/UCcH3XYjTFT6xAg8yTHjzzqA?view_as=subscriber',
                'value_ar' => null,
            ],
            [
                'key' => 'linkedin',
                'title' => 'Linkedin Link',
                'value_en' => 'https://www.linkedin.com/company/works-and-building-company/',
                'value_ar' => null,
            ],
            [
                'key' => 'instagram',
                'title' => 'Instagram Link',
                'value_en' => 'https://www.instagram.com/styrodepot/',
                'value_ar' => null,
            ],
            [
                'key' => 'facebook',
                'title' => 'Facebook Link',
                'value_en' => 'https://www.facebook.com/styroq/',
                'value_ar' => null,
            ],
            [
                'key' => 'copyright',
                'title' => 'copyright',
                'value_en' => 'Copyrights © 2024 AL-Qatami. Reserved by AL-Qatami Construction Co. for Tbridi Rooms',
                'value_ar' => 'Copyrights © 2024 AL-Qatami. Reserved by مصنع القطامي لغرف التبريد',
            ],
        ]);
    }
}
