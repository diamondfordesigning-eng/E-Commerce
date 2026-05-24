<?php

namespace Database\Seeders;

use Illuminate\Container\Attributes\DB;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\store as ModelsStore;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

    $stores = [
        ['description' => 'hijab store', 'location' => 'Damascus_harika', 'store_name' => 'Altuka', 'image' => 'images/altuka.jpg'],
        ['description' => 'men clothes store', 'location' => 'Damascus_Alsalhia', 'store_name' => 'Casucci', 'image' => 'images/casussi.jpg'],
        ['description' => 'women clothes store', 'location' => 'Damascus_harika', 'store_name' => 'Guzel', 'image' => 'images/gzul.jpg'],
        ['description' => 'makeup store', 'location' => 'Damascus_alshaalan', 'store_name' => 'Kmr', 'image' => 'images/kmr.jpg'],
        ['description' => 'kids clothes store', 'location' => 'Damascus_algesser alabeed', 'store_name' => 'XO kids', 'image' => 'images/altuka.jpg']
    ];

    foreach ($stores as $store) {
        ModelsStore::create($store);
    }
}

       // ModelsStore::create(
          //  ['description'=>'hijab store','location'=>'Damascus_harika','store_name'=>'Altuka','image'=>'images/altuka.jpg'],
           // ['description'=>'men clothes store','location'=>'Damascus_Alsalhia','store_name'=>'Casucci','image'=>'images/casussi.jpg'],
           // ['description'=>'women clothes store','location'=>'Damascus_harika','store_name'=>'Guzel','image'=>'images/gzul.jpg'],
          //  ['description'=>'makeup store','location'=>'Damascus_alshaalan','store_name'=>'Kmr','image'=>'images/kmr.jpg'],
           // ['description'=>'kids clothes store','location'=>'Damascus_algesser alabeed','store_name'=>'XO kids','image'=>'images/altuka.jpg']
       // );

    }
//}


