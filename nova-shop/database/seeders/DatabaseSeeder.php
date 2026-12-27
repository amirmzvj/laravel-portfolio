<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $img = fn (string $id) => "/images/{$id}.jpg";

        $categories = collect([
            ['name' => 'کالای دیجیتال', 'slug' => 'digital', 'icon' => 'chip', 'image' => $img('photo-1496181133206-80ce9b88a853')],
            ['name' => 'صوتی و تصویری', 'slug' => 'audio', 'icon' => 'headphones', 'image' => $img('photo-1505740420928-5e560c06d30e')],
            ['name' => 'مد و پوشاک', 'slug' => 'fashion', 'icon' => 'shirt', 'image' => $img('photo-1542291026-7eec264c27ff')],
            ['name' => 'زیبایی و سلامت', 'slug' => 'beauty', 'icon' => 'sparkles', 'image' => $img('photo-1541643600914-78b084683601')],
            ['name' => 'خانه و سبک زندگی', 'slug' => 'home', 'icon' => 'home', 'image' => $img('photo-1592078615290-033ee584e267')],
        ])->mapWithKeys(fn (array $data) => [
            $data['slug'] => Category::updateOrCreate(['slug' => $data['slug']], $data),
        ]);

        // name, slug, category, price, old_price, stock, rating, sales, featured, image, description
        $products = [
            ['هدفون بی‌سیم نوا پرو', 'nova-pro-headphones', 'audio', 4_890_000, 6_500_000, 24, 4.8, 1320, true, 'photo-1505740420928-5e560c06d30e', 'حذف نویز فعال، بلوتوث ۵٫۳ و تا ۴۰ ساعت پخش مداوم؛ صدایی شفاف برای موسیقی و تماس.'],
            ['ساعت هوشمند نوا واچ سری ۹', 'nova-watch-9', 'digital', 8_450_000, 9_900_000, 18, 4.7, 940, true, 'photo-1523275335684-37898b6baf30', 'نمایشگر همیشه‌روشن، سنجش ضربان قلب و خواب، مقاوم در برابر آب و بند سیلیکونی نرم.'],
            ['کفش رانینگ ایرفلکس', 'airflex-running-shoes', 'fashion', 3_690_000, null, 42, 4.6, 760, true, 'photo-1542291026-7eec264c27ff', 'زیره‌ی سبک و فنری، رویه‌ی تنفس‌پذیر و مناسب دویدن روزانه و پیاده‌روی طولانی.'],
            ['عینک آفتابی پولاریزه رترو', 'retro-polarized-sunglasses', 'fashion', 1_290_000, 1_890_000, 65, 4.4, 410, false, 'photo-1572635196237-14b3f281503f', 'عدسی پولاریزه با محافظت کامل UV400 و فریم سبک؛ استایلی کلاسیک برای هر فصل.'],
            ['کوله‌پشتی شهری ضدآب', 'urban-waterproof-backpack', 'fashion', 2_150_000, 2_750_000, 30, 4.7, 585, true, 'photo-1553062407-98eeb64c6a62', 'جیب محافظ لپ‌تاپ ۱۵ اینچی، پارچه‌ی ضدآب و جیب‌های سازمان‌دهنده برای وسایل روزانه.'],
            ['کیبورد مکانیکال گیمینگ RGB', 'rgb-mechanical-keyboard', 'digital', 3_980_000, null, 15, 4.8, 690, false, 'photo-1587829741301-dc798b83add3', 'سوییچ‌های مکانیکال کم‌صدا، نورپردازی RGB قابل تنظیم و بدنه‌ی آلومینیومی مقاوم.'],
            ['ماوس بی‌سیم ارگونومیک', 'ergonomic-wireless-mouse', 'digital', 1_480_000, 1_950_000, 80, 4.5, 1120, false, 'photo-1527864550417-7fd91fc51a46', 'طراحی ارگونومیک برای کار طولانی، اتصال دوحالته و باتری قابل شارژ با دوام بالا.'],
            ['لپ‌تاپ اولترابوک نوا ایر ۱۴', 'nova-air-14-laptop', 'digital', 52_900_000, 58_000_000, 7, 4.9, 210, true, 'photo-1496181133206-80ce9b88a853', 'بدنه‌ی باریک آلومینیومی، نمایشگر ۲٫۸K، حافظه‌ی SSD پرسرعت و باتری یک روز کاری کامل.'],
            ['گوشی هوشمند نوا فون X2', 'nova-phone-x2', 'digital', 27_500_000, null, 12, 4.6, 480, true, 'photo-1511707171634-5f897ff02aa9', 'دوربین ۱۰۸ مگاپیکسلی، نمایشگر ۱۲۰ هرتزی و شارژ سریع ۶۷ واتی.'],
            ['دوربین بدون آینه سفر', 'travel-mirrorless-camera', 'digital', 64_000_000, 72_000_000, 5, 4.9, 130, false, 'photo-1526170375885-4d8ecf77b99f', 'سنسور ۲۴ مگاپیکسلی، فیلم‌برداری 4K و بدنه‌ی جمع‌وجور؛ همراه ایده‌آل سفر و تولید محتوا.'],
            ['عطر ادکلن چوب و عنبر', 'wood-amber-perfume', 'beauty', 2_890_000, 3_600_000, 38, 4.7, 920, true, 'photo-1541643600914-78b084683601', 'رایحه‌ای گرم و ماندگار با نت‌های چوب صندل، عنبر و وانیل؛ مناسب شب و مهمانی.'],
            ['سرم ویتامین C روشن‌کننده', 'vitamin-c-serum', 'beauty', 890_000, 1_150_000, 120, 4.5, 1540, false, 'photo-1620916566398-39f1143ab7be', 'سرم سبک با ویتامین C و هیالورونیک اسید برای شفافیت و رطوبت روزانه‌ی پوست.'],
            ['صندلی راحتی مدرن مخمل', 'modern-velvet-armchair', 'home', 9_800_000, null, 9, 4.8, 175, true, 'photo-1592078615290-033ee584e267', 'نشیمن نرم مخمل، پایه‌های چوبی و طراحی مینیمال که با هر دکوراسیونی هماهنگ می‌شود.'],
            ['چراغ رومیزی مینیمال', 'minimal-desk-lamp', 'home', 1_650_000, 2_100_000, 54, 4.4, 360, false, 'photo-1507473885765-e6ed057f782c', 'نور گرم قابل تنظیم، بازوی انعطاف‌پذیر و طراحی ساده برای میز کار و مطالعه.'],
            ['ایربادز بی‌سیم نوا بادز', 'nova-buds-earbuds', 'audio', 2_490_000, 3_200_000, 47, 4.6, 2010, true, 'photo-1590658268037-6bf12165a8df', 'کیس شارژ سریع، مقاومت در برابر تعریق و میکروفون دوگانه برای تماس‌های واضح.'],
            ['اسپیکر بلوتوثی قابل حمل', 'portable-bluetooth-speaker', 'audio', 3_150_000, null, 26, 4.7, 640, false, 'photo-1608043152269-423dbba4e7e1', 'صدای ۳۶۰ درجه، بدنه‌ی ضدآب و ۱۸ ساعت پخش؛ برای خانه، سفر و دورهمی.'],
        ];

        foreach ($products as [$name, $slug, $category, $price, $oldPrice, $stock, $rating, $sales, $featured, $image, $description]) {
            Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $categories[$category]->id,
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'old_price' => $oldPrice,
                'stock' => $stock,
                'image' => $img($image),
                'rating' => $rating,
                'sales_count' => $sales,
                'featured' => $featured,
            ]);
        }
        // Sample customer reviews (only seeded once).
        if (Review::count() === 0) {
            $reviews = [
                'nova-pro-headphones' => [
                    ['سارا محمدی', 5, 'کیفیت صدا و حذف نویزش فوق‌العاده‌ست؛ توی مترو هم کاملاً صدای محیط رو می‌گیره.'],
                    ['امیر رضایی', 5, 'باتریش واقعاً طولانی دوام میاره و گوش‌هام بعد از چند ساعت هم درد نمی‌گیره.'],
                    ['مریم احمدی', 4, 'خیلی راضیم، فقط کاش کیسش کمی کوچک‌تر بود.'],
                ],
                'nova-watch-9' => [
                    ['نگار کریمی', 5, 'سنجش خواب و ضربان قلبش دقیق‌تر از چیزی بود که فکر می‌کردم.'],
                    ['رضا حسینی', 4, 'نمایشگرش زیر نور آفتاب هم خواناست و بندش خیلی نرمه.'],
                ],
                'airflex-running-shoes' => [
                    ['علی موسوی', 5, 'برای دویدن روزانه عالیه؛ سبک و فنری، زانوها اصلاً درد نمی‌گیرن.'],
                    ['زهرا صادقی', 4, 'سایزش دقیقاً اندازه بود و خیلی زود به دستم رسید.'],
                ],
                'nova-buds-earbuds' => [
                    ['حسین کریمی', 5, 'اتصالش سریع و پایداره و برای تماس هم صدا کاملاً واضحه.'],
                    ['فاطمه نجفی', 4, 'نسبت به قیمتش کیفیت ساخت و صدای خیلی خوبی داره.'],
                    ['محمد عزیزی', 5, 'دومین باره از نوا شاپ خرید می‌کنم؛ هم قیمت خوبه هم ارسال سریع.'],
                ],
                'wood-amber-perfume' => [
                    ['الهام رستمی', 5, 'ماندگاریش روی لباس تا فرداش هم هست؛ رایحه‌ی گرم و شیکی داره.'],
                    ['کیان مرادی', 4, 'برای هدیه گرفتم و خیلی پسندیدن.'],
                ],
                'vitamin-c-serum' => [
                    ['سمیه قاسمی', 4, 'بعد از سه هفته پوستم شفاف‌تر شده و اصلاً چرب نیست.'],
                    ['درسا محمدی', 5, 'بافتش سبکه و زیر ضدآفتاب هم خوب می‌شینه.'],
                ],
            ];

            foreach ($reviews as $slug => $items) {
                $product = Product::where('slug', $slug)->first();
                if (! $product) {
                    continue;
                }
                foreach ($items as [$name, $rating, $body]) {
                    $product->reviews()->create([
                        'name' => $name,
                        'rating' => $rating,
                        'body' => $body,
                    ]);
                }
            }
        }

    }
}