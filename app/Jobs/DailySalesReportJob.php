<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DailySalesReportJob implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        //
    }

    public function handle(): void
    {
        Product::chunk(100, function ($products) {

            foreach ($products as $product) {

                Log::info("Processing Product ID: " . $product->id);

                // محاكاة معالجة ثقيلة
                sleep(1);
            }

        });

        Log::info("Daily Sales Report Finished");
    }
}