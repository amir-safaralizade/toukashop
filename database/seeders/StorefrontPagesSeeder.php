<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class StorefrontPagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'home' => 'صفحه اصلی',
            'products' => 'محصولات',
            'mycart' => 'سبد خرید',
            'privacy' => 'حریم خصوصی',
            'order-tracking' => 'پیگیری سفارش',
            'size-selection-guide' => 'راهنمای انتخاب سایز',
            'about_us' => 'درباره ما',
        ] as $name => $title) {
            // Existing titles/content are deliberately preserved.
            Page::firstOrCreate(['name' => $name], ['title' => $title]);
        }
    }
}
