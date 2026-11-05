<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
// use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductTableSeeder extends Seeder
{
    /**
    * Run the database seeds.
    *
    * @return void
    */
    public function run()
    {
        DB::table('product_categories')->insert([
            [
                'slug' => 'polystyrene',
                'image' => '1.jpg',
                'name_en' => 'Polystyrene',
                'name_ar' => 'البوليسترين',
                'description_en' => 'Polystyrene',
                'description_ar' => 'البوليسترين',
            ],
            [
                'slug' => 'polyurethane',
                'image' => '2.jpg',
                'name_en' => 'Polyurethane',
                'name_ar' => 'البولي يوريثين',
                'description_en' => 'Polyurethane',
                'description_ar' => 'البولي يوريثين',
            ],
            [
                'slug' => 'packing-packaging',
                'image' => '3.jpg',
                'name_en' => 'Packing & Packaging',
                'name_ar' => 'الأشكال والديكور',
                'description_en' => 'Packing & Packaging',
                'description_ar' => 'الأشكال والديكور',
            ],
        ]);
        
        $files = Storage::disk('public')->files('images/products');
        foreach ($files as $file) {
            Storage::disk('public')->delete($file);
        }

        $products1=[
            [
                'EPS Sheets','الواح البولي ستيرين',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.15-AM-1.jpeg',
                'Density: can be produced from 8-50 Kgs/M3t. Standard thickness: Possible from 5mm to 1350 mm.',
                'الكثافة: يمكن أن تنتج من 8-50 كجم / م 3. سمك قياسي: ممكن من 5 مم إلى 1350 مم'
            ],
            [
                'ECO Boards','الواح العزل المطْور StyroQ Eco Boards',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.19-AM.jpeg',
                'Size: 1000x500x50/75/100mm Density: 15 – 48 Kgs/m3 With Ship lap Color: White, Light blue.',
                'الحجم: 1000x500x50 / 75 / 100mm الكثافة: 15-48 كجم / م 3 اللون: أبيض ، أزرق فاتح'
            ],
            [
                'EPS Pipe Insulation','مواسير عزل EPS',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.05-AM-1.jpeg',
                'Dimensionally stable, High Thermal Insulation, Light-Weight, Zero Water Absorption.',
                'مستقر الأبعاد ، وعزل حراري عالي ، وخفيف الوزن ، ولا يمتص الماء'
            ],
            [
                'EPS Hordy Blocks','قوالب الهوردي',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.00-AM.jpeg',
                'Pre-cut blocks are used as hordy block, hordy landscapes and pontoon infills.',
                'تُستخدم الكتل المقطوعة مسبقًا ككتل هوردي ومناظر طبيعية وحشوات عائمة'
            ],
            [
                'EPS Blocks','قوالب البولي ستيرين',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.01-AM-1.jpeg',
                'Expanded polystyrene (EPS) giant blocks are manufactured with the high-tech machines.',
                'يتم تصنيع كتل عملاقة من البوليسترين الموسع (EPS) باستخدام آلات عالية التقنية'
            ],
            [
                'EPS Cylinders','اسطوانات EPS',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.29.59-AM.jpeg',
                'Time efficient, faster delivery Easy to handle at site Flexible in design since it is cut by CNC Recyclable.',
                'كفاءة في الوقت ، وتسليم أسرع يسهل التعامل معه في الموقع مرن في التصميم حيث يتم قصه بواسطة CNC Recyclable'
            ],
            [
                'GrayPor','الواح العزل المطْور StyroQ',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/Insulation-Construction-Graypor.jpg',
                'STYROQ Graypor is an energy efficient, cost effective, innovative, grey colored.',
                'STYROQ Graypor هو منتج موفر للطاقة وفعال من حيث التكلفة ومبتكر ولون رمادي'
            ],
            [
                'EPS Landscaping','المناظر الطبيعية',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/Insulation-Construction-EPS-Landscaping-1.jpg',
                'Low water absorption Flame retardant Good flexural Strength (From 70 to 250 KPA).',
                'امتصاص الماء المنخفض مثبطات اللهب قوة انثناء جيدة (من 70 إلى 250 كيلو باسكال).'
            ],
            [
                'EPS Geofoam','الواح وقوالب StyroQ Geofoam',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-10-at-1.16.43-PM.jpeg',
                'Easy workability at the site, STYROQ GEOFOAM maximizes onsite installation efficiency.',
                'سهولة العمل في الموقع ، تزيد STYROQ GEOFOAM من كفاءة التركيب في الموقع'
            ],
            [
                'EPS Floor Raising','رفعات الأرضية EPS',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/Insulation-Construction-EPS-Floor-Rasing.jpeg',
                'All civil Engineers, Architects, Contractor and Consultant unilaterally agreed.',
                'وافق جميع المهندسين المدنيين والمعماريين والمقاولين والاستشاريين من جانب واحد'
            ],
            [
                'Cartonal Sheets','صفائح كرتون',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-19-at-12.56.36-PM-1.jpeg',
                'Cartonal differs from any other materials used in protecting the waterproof membrane.',
                'يختلف الكرتوني عن أي مواد أخرى تستخدم في حماية الغشاء العازل للماء'
            ],
            [
                'EPS Recycled Beads','حبيبات البولي ستيرين المعاد تدويرة',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.02-AM.jpeg',
                'Easy application EPS beads are ideal for land fill Virtually Zero Water absorption.',
                'حبات EPS سهلة التطبيق مثالية لملء الأرض تقريبًا لامتصاص الماء الصفري'
            ],
            [
                'BCO Parapet Moulds','قوالب كرانيش الاسقف والتشطيبات',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-10-at-1.16.30-PM.jpeg',
                'Used as a mold to make designed profiles on parapet walls Flexible in design. Lighter in weight.',
                'تستخدم كقالب لعمل المقاطع المصممة على جدران الحاجز مرنة في التصميم. أخف وزنا'
            ],
            [
                'Core Insulation for EIFS','العزل الأساسي لـ EIFS',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-19-at-12.56.35-PM.jpeg',
                'Expanded polystyrene (EPS) boards are commonly used as core material for Exterior Insulation finishing system (EIFS).',
                'تُستخدم ألواح البوليسترين الموسع (EPS) بشكل شائع كمواد أساسية لنظام إنهاء العزل الخارجي (EIFS).'
            ],
            [
                'EPS DOMES FOR CONCRETE CASTING','قباب EPS للصب الخرساني',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-10-at-1.16.44-PM-1.jpeg',
                'Density: can be produced from 8-50 Kgs/M3t. Easy to Install – Saves time & Easy to dismantle.',
                'الكثافة: يمكن أن تنتج من 8-50 كجم / م 3. سهل التركيب - يوفر الوقت وسهل الفك'
            ],
            [
                'EPS BEADS FOR LIGHT-WEIGHT CONCRETE','حبات EPS للخرسانة ذات الوزن الخفيف',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-11-at-9.59.04-AM-1.jpeg',
                'We produce expandable white color bead. It is used in the construction industry.',
                'نحن ننتج حبة بيضاء قابلة للتوسيع. يتم استخدامه في صناعة البناء والتشييد'
            ],
            [
                'EPS for Pontoon and Buoy','EPS للعوامات والطوافات',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/Insulation-construction-EPS-for-Pontoon-and-Buoy.jpg',
                'EPS is popularly known as one of the best materials to manufacture buoys, pontoons and floats.',
                'يُعرف EPS على نطاق واسع بأنه أحد أفضل المواد لتصنيع العوامات'
            ],
            [
                'XPS Extruded Polystyrene','البوليسترين المبثوق XPS',1,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-19-at-12.56.36-PM.jpeg',
                'Extruded polystyrene boards are used as an insulation for roof, cavity wall, floor.',
                'تُستخدم ألواح البوليسترين المبثوق كعزل للسقف وجدار التجويف والأرضية'
            ],
        ];
        $products2=[
            [
                'Wall Panels','الواح الحوائط',2,
                'https://styroq.com/portfolio/wp-content/uploads/2021/07/polyurethane-sandwich-panel-250x250-1.png',
                'Sandwich panel is a system that protects the buildings from external factors',
                'اللوح الساندويتش هو نظام يحمي المباني من العوامل الخارجية'
            ],
            [
                'Roof Panels','ألواح السقف',2,
                'https://styroq.com/portfolio/wp-content/uploads/2021/07/H473ed159a7314e17ba708d3bf9ca30ccY.jpg',
                'Polyurethane sandwich panels are designed to provide amazing insulation',
                'تم تصميم ألواح الساندويتش المصنوعة من مادة البولي يوريثين لتوفير عزل مذهل'
            ],
            [
                'Applications','التطبيقات',2,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/3-1.jpg',
                'Applications',
                'التطبيقات'
            ],
            [
                'Flashing','التغطية الخارجية والملحقات',2,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/10001-804x1024-1.jpg',
                'Flashing',
                'التغطية الخارجية والملحقات'
            ],
        ];
        $products3=[
            [
                'EPS Sheet','الواح البولي ستيرين',3,
                'https://styroq.com/portfolio/wp-content/uploads/2021/05/WhatsApp-Image-2021-05-26-at-11.30.16-AM.jpeg',
                'STYROQ EPS cut sheets or STYROFOAM® EPS sheets have multiple applications as packaging protector.',
                'الواح البولي ستيرين ألواح STYROQ EPS المقطوعة أو صفائح STYROFOAM® EPS لها تطبيقات متعددة كحامي للتغليف'
            ],
            [
                'Styroq Boxes','صناديق التعبئة والتغليف',3,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-26-at-11.37.00-AM.jpeg',
                'STYROQ Boxes are the best choice to pack and ship the perishable goods, fragile items for relocating, and protection of delicate electronic and medical equipment.',
                'صناديق STYROQ هي الخيار الأفضل لتعبئة وشحن البضائع القابلة للتلف والأشياء القابلة للكسر لنقلها وحماية المعدات الإلكترونية والطبية الحساسة'
            ],
            [
                'EPS Special Packaging','التغليف والطلبات الخاصة',3,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-11-at-9.59.05-AM.jpeg',
                'Lightweight, rigid, resists the growth of bacteria, and is easy to handle. Extremely cost-effective Absorbs shock Structurally strong, moisture resistant and good insulation value.',
                'خفيف الوزن ، جامد ، يقاوم نمو البكتيريا ، ويسهل التعامل معه. فعالة للغاية من حيث التكلفة تمتص الصدمات قوية من الناحية الهيكلية ، ومقاومة للرطوبة وقيمة عزل جيدة'
            ],
            [
                'EPS Beads for Packaging','حبيبات البولي ستيرين',3,
                'https://styroq.com/portfolio/wp-content/uploads/2021/03/Packaing-Packaging-EPS-Beads.jpg',
                'STYROQ Beads are light weight, white color, fire retardant, pearl shaped, closed cell Expanded Polystyrene (EPS) beads.',
                'خرز STYROQ خفيفة الوزن ، بيضاء اللون ، مقاومة للحريق ، على شكل لؤلؤي ، خرز البوليسترين الموسع (EPS) ذو الخلية المغلقة'
            ],
            [
                'Farming and Hydroponic','المزارع والزراعة المائية',3,
                'https://styroq.com/portfolio/wp-content/uploads/2021/06/WhatsApp-Image-2021-06-22-at-10.52.58-PM.jpeg',
                'Farming and Hydroponic.',
                'المزارع والزراعة المائية.',
            ],
        ];
        $products = array_merge($products1,$products2,$products3);
        foreach ($products as $product) {
            $imageContent = file_get_contents($product[3]);
            $imageName = uniqid() . '.jpg';  
            Storage::disk('public')->put('images/products/' . $imageName, $imageContent);
            $imageUrl = Storage::disk('public')->url('images/products/' . $imageName);
            
            DB::table('products')->insert([
                'slug' => Str::slug($product[0]),
                'image' => basename($imageUrl),
                'category_id' => $product[2],
                'name_en' => $product[0],
                'name_ar' => $product[1],
                'description_en' => $product[4],
                'description_ar' => $product[5],
            ]);
        }
        
        
        // DB::table('products')->insert([
        //     [
        //         'slug' => 'pro-one',
        //         'image' => '1.jpeg',
        //         'category_id' => 1,
        //         'name_en' => 'EPS Sheets',
        //         'name_ar' => 'EPS Sheets',
        //         'description_en' => 'Al Qatami’s EPS Pipe Insulation Your thermal insulation game changer',
        //         'description_ar' => 'Al Qatami’s EPS Pipe Insulation Your thermal insulation game changer',
        //     ],
        //     [
        //         'slug' => 'pro-one',
        //         'image' => '1.jpeg',
        //         'category_id' => 1,
        //         'name_en' => 'Pipe Insulation',
        //         'name_ar' => 'Pipe Insulation',
        //         'description_en' => 'Al Qatami’s EPS Pipe Insulation Your thermal insulation game changer',
        //         'description_ar' => 'Al Qatami’s EPS Pipe Insulation Your thermal insulation game changer',
        //     ],
        // ]);
    }
}
