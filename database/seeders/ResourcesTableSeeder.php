<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
// use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResourcesTableSeeder extends Seeder
{
    /**
    * Run the database seeds.
    *
    * @return void
    */
    public function run()
    {
        DB::table('categories')->insert([
            [
                'name_en' => 'ISO  Certifications',
                'name_ar' => 'شهادات الأيزو',
            ],
            [
                'name_en' => 'Approvals  & Reports',
                'name_ar' => 'الموافقات والتقارير',
            ],
            [
                'name_en' => 'Works & Building',
                'name_ar' => 'الأعمال والبناء',
            ],
            [
                'name_en' => 'Drawings & Catalogues',
                'name_ar' => 'الرسومات والكتالوجات',
            ],
        ]);
        
        $resources = [
            [1,'ISO 45001-2018.jpg'],
            [1,'ISO 14001-2015.jpg'],
            [1,'ISO 9001-2015.jpg'],
            [1,'ISO 9001-2015 Sabhan.jpg'],
            
            [2,'KNPC - RAM-STR-1017-REV-B.pdf'],
            [2,'MOD Approval.pdf'],
            [2,'اعتماد وزاره الاسكان.pdf'],
            [2,'اعتماد وزاره الكهرباء والماء.pdf'],
            [2,'Dow Thermal Cond. report.pdf'],
            [2,'KISR Reaction to fire Test.pdf'],
            [2,'MPW Thermal Conductivity Test .pdf'],
            [2,'MPW Water insulation Test .pdf'],
            [2,'Dow DCL test report.pdf'],
            [2,'TEST CERTIFICATE (STEEL SHEET) - KUWAIT INSTITUTE FOR SCIENTIFIC RESEARCH.pdf'],
            [2,'EPS-Company Profile and Specs.pdf'],
            [2,'Test Reports - (EPS).pdf'],
            
            [3,'European fire classification of construction products,.pdf'],
            [3,'PIR Specification PVC .pdf'],
            [3,'pu 0.4 mm specification.pdf'],
            [3,'PU Specification Fire resistance.pdf'],
            [3,'PU Specification with load chart.pdf'],
            [3,'Technical Data (Flammability and Fire codes).pdf'],
            [3,'0.85_1090_G90_LFQ_HDPU_RAL_5012.pdf'],
            [3,'0.85_1219_G90_LFQ_HDPU_RAL_5012.pdf'],
            [3,'0.98_1090_G90_LFQ_HDPU_RAL_5012.pdf'],
            [3,'0.98_1219_G90_LFQ_HDPU_RAL_5012.pdf'],
            [3,'Dalt TP 21054 TDS-B2.pdf'],
            [3,'DCP B2  CD 1076 pol_CD 526iso.pdf'],
            [3,'MTC-Mill Test Certificate-0.55.pdf'],
            [3,'Cartonal TDS.pdf'],
            
            [4,'PU Roof Drawing.pdf'],
            [4,'PU Roof Drawing2.pdf'],
            [4,'EPS-Catalog-Ver04.pdf'],
            [4,'sandwichpanels.pdf'],
            [4,'Products Brochour.pdf'],
        ];
        
        foreach ($resources as $resource) {
            DB::table('resources')->insert([
                'category_id' => $resource[0],
                'path' => $resource[1],
                'name_en' => pathinfo($resource[1])['filename'],
                'name_ar' => pathinfo($resource[1])['filename'],
            ]);
        }
        
    }
}
