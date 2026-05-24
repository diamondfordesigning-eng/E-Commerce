<?php

namespace Database\Seeders;

use App\Models\product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prodcut=[
            ['store_id'=>'1','product_name'=>'scarf','description'=>'Wool scarf for winter and cold','price'=>'10000','stock_quantity'=>'25','image_url'=>'images/scarf.jpg'],
            ['store_id'=>'1','product_name'=>'cap','description'=>'Winter cap with long fur insid with large size','price'=>'1000','stock_quantity'=>'30','image_url'=>'images/cap.jpg'],
            ['store_id'=>'1','product_name'=>'hat and shawel','description'=>'The fur hat and shawel are made of heavy fabric inside and out','price'=>'30000','stock_quantity'=>'35','image_url'=>'images/hat and shawel.jpg'],
            ['store_id'=>'1','product_name'=>'free syria','description'=>'Syrian flag crepe hijab','price'=>'5000','stock_quantity'=>'50000','image_url'=>'images/free.jpg'],
            ['store_id'=>'1','product_name'=>'kashmir hijab','description'=>'Medium scalloped Kashmir hijab with a lulu along the length of the hijab','price'=>'5000','stock_quantity'=>'50','image_url'=>'images/kashmer.jpg'],
            ['store_id'=>'2','product_name'=>'sweater','description'=>'Wide winter fleece sweater','price'=>'6000','stock_quantity'=>'20','image_url'=>'images/tshirt.jpg'],
            ['store_id'=>'2','product_name'=>'leather jacket','description'=>'Black leather jacket stuffed with fur','price'=>'4000','stock_quantity'=>'36','image_url'=>'images/leather.jpg'],
            ['store_id'=>'2','product_name'=>'shirt','description'=>'Youth gray summer shirt','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/shirt.jpg'],
            ['store_id'=>'2','product_name'=>'pajamas','description'=>'Two_piece velvet pajamas','price'=>'40000','stock_quantity'=>'10','image_url'=>'images/pajamas.jpg'],
            ['store_id'=>'2','product_name'=>'jacket','description'=>'White rain jacket with hidden pocket','price'=>'35000','stock_quantity'=>'12','image_url'=>'images/jacket.jpg'],
            ['store_id'=>'2','product_name'=>'shirt','description'=>'Youth gray summer shirt','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/shirt.jpg'],
            ['store_id'=>'3','product_name'=>'skirt','description'=>'Winter black fleece skirt','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/skirt.jpg'],
            ['store_id'=>'3','product_name'=>'cap','description'=>'Wool cap for all sizes','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/cap1.jpg'],
            ['store_id'=>'3','product_name'=>'drees','description'=>'Drilled piece drees and a sweater over it','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/dress.jpg'],
            ['store_id'=>'3','product_name'=>'pajamas','description'=>'Two_piece pajamas lined from inside','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/pajama1.jpg'],
            ['store_id'=>'3','product_name'=>'pants','description'=>'Winter trousers lined from the inside','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/pants.jpg'],
            ['store_id'=>'4','product_name'=>'firmly setting','description'=>'Firmly setting the make up from ANY KLAEN','price'=>'7000','stock_quantity'=>'8','image_url'=>'images/setting.jpg'],
            ['store_id'=>'4','product_name'=>'eye brow','description'=>'Black tattoo eyebrow from ANY KLAEN ','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/eye.jpg'],
            ['store_id'=>'4','product_name'=>'pressed powder','description'=>'Pressed powder with tow clor from ANY KLAEN','price'=>'9000','stock_quantity'=>'15','image_url'=>'images/powder.jpg'],
            ['store_id'=>'4','product_name'=>'concealer','description'=>'creamy concealer with color number 1 from ANY KLAEN','price'=>'12000','stock_quantity'=>'33','image_url'=>'images/conselear.jpg'],
            ['store_id'=>'4','product_name'=>'lips stick','description'=>'Tow lips stick red and brown from ANY KLAEN','price'=>'10000','stock_quantity'=>'50','image_url'=>'images/lip.jpg'],
            ['store_id'=>'5','product_name'=>'set','description'=>'Children set includes a padded  winter sweater and a skirt','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/set1.jpg'],
            ['store_id'=>'5','product_name'=>'set','description'=>'Children set includes a padded  winter sweater,shorts and a hat','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/set2.jpg'],
            ['store_id'=>'5','product_name'=>'set','description'=>'Children set includes a spring_autumn Charleston sweater and pants','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/set3.jpg'],
            ['store_id'=>'5','product_name'=>'pajama','description'=>'Boys winter pajamas, two pieces with pants and sweater','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/paja.jpg'],
            ['store_id'=>'5','product_name'=>'dress','description'=>'Long sleeve  winter dress with fur jacket ','price'=>'9000','stock_quantity'=>'78','image_url'=>'images/xdress.jpg'],

        ];
        foreach ($prodcut as $prodcut) {
            product::create($prodcut);
        }
    }
}
