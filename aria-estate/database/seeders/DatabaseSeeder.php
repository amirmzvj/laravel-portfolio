<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Property;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $img = fn (string $id) => "/images/{$id}.jpg";

        $agents = collect([
            [
                'name' => 'آرش کریمی', 'phone' => '09141111111',
                'email' => 'arash@ariaestate.ir',
                'avatar' => $img('photo-1560250097-0b93528c311a'),
                'bio' => 'مشاور ارشد املاک لوکس تبریز با بیش از ۱۲ سال تجربه در ولیعصر و رشدیه؛ متخصص پنت‌هاوس و ویلاهای خاص.',
                'deals_count' => 214,
            ],
            [
                'name' => 'سارا محمدی', 'phone' => '09142222222',
                'email' => 'sara@ariaestate.ir',
                'avatar' => $img('photo-1573496359142-b8d87734a5a2'),
                'bio' => 'کارشناس سرمایه‌گذاری ملکی و تحلیل بازار؛ همراه مشتریان در خرید آپارتمان‌های نوساز و پروژه‌های در حال ساخت.',
                'deals_count' => 167,
            ],
            [
                'name' => 'رضا احمدی', 'phone' => '09143333333',
                'email' => 'reza@ariaestate.ir',
                'avatar' => $img('photo-1472099645785-5658abf4ff4e'),
                'bio' => 'متخصص رهن و اجاره واحدهای لوکس و اسکان مدیران و خانواده‌های خارجی در تبریز و تهران.',
                'deals_count' => 189,
            ],
            [
                'name' => 'نگار حسینی', 'phone' => '09144444444',
                'email' => 'negar@ariaestate.ir',
                'avatar' => $img('photo-1580489944761-15a19d654956'),
                'bio' => 'مشاور فروش ویلا و زمین در ائل‌گلی و حومه؛ آشنا به امور ثبتی و سند شش‌دانگ.',
                'deals_count' => 132,
            ],
        ])->map(fn (array $data) => Agent::updateOrCreate(['email' => $data['email']], $data));

        $properties = [
            [
                'title' => 'پنت‌هاوس دوبلکس برج آریا، ولیعصر', 'slug' => 'penthouse-valiasr-aria-tower',
                'transaction' => 'sale', 'type' => 'penthouse', 'city' => 'تبریز', 'neighborhood' => 'ولیعصر',
                'address' => 'ولیعصر، خیابان پروین اعتصامی، برج آریا',
                'price' => 28500000000, 'area' => 320, 'rooms' => 4, 'bathrooms' => 3,
                'floor' => 18, 'year_built' => 1402, 'featured' => true, 'agent' => 0,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1600607687939-ce8a6c25118c'),
                'gallery' => [$img('photo-1600210492486-724fe5c67fb0'), $img('photo-1600566753086-00f18fb6b3ea'), $img('photo-1616486338812-3dadae4b4ace')],
                'description' => 'پنت‌هاوس دوبلکس با تراس اختصاصی و دید ابدی به شهر، سقف بلند، آشپزخانه جزیره با تجهیزات توکار، سوئیت مستر با حمام شیشه‌ای و دو پارکینگ سندی. لابی مجلل، استخر و سالن ورزشی در برج.',
            ],
            [
                'title' => 'ویلای مدرن استخردار، ائل‌گلی', 'slug' => 'villa-elgoli-pool',
                'transaction' => 'sale', 'type' => 'villa', 'city' => 'تبریز', 'neighborhood' => 'ائل‌گلی',
                'address' => 'ائل‌گلی، خیابان استاد شهریار',
                'price' => 42000000000, 'area' => 540, 'rooms' => 5, 'bathrooms' => 4,
                'floor' => null, 'year_built' => 1401, 'featured' => true, 'agent' => 3,
                'parking' => true, 'elevator' => false, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1613490493576-7fde63acd811'),
                'gallery' => [$img('photo-1512917774080-9991f1c4c750'), $img('photo-1600585154340-be6161a56a0c'), $img('photo-1600607687920-4e2a09cf159d')],
                'description' => 'ویلای نوساز با استخر روباز و محوطه‌سازی حرفه‌ای، سیستم هوشمند روشنایی و گرمایش از کف، سالن پذیرایی با شومینه و آشپزخانه دوم در طبقه بالا. سند شش‌دانگ، آماده محضر.',
            ],
            [
                'title' => 'آپارتمان نوساز سه‌خواب، رشدیه', 'slug' => 'apartment-roshdieh-new',
                'transaction' => 'sale', 'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'رشدیه',
                'address' => 'رشدیه، بلوار کوهسار',
                'price' => 11800000000, 'area' => 165, 'rooms' => 3, 'bathrooms' => 2,
                'floor' => 7, 'year_built' => 1403, 'featured' => true, 'agent' => 1,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1560448204-e02f11c3d0e2'),
                'gallery' => [$img('photo-1493809842364-78817add7ffb'), $img('photo-1556912167-f556f1f39fdf'), $img('photo-1616594039964-ae9021a400a0')],
                'description' => 'واحد کلیدنخورده با نورگیری دوطرفه، کف پارکت، کابینت ممبران و شیرآلات برند. ساختمان کم‌واحد با سرایداری مقیم و پارکینگ مهمان.',
            ],
            [
                'title' => 'آپارتمان لوکس دوخواب، زعفرانیه تبریز', 'slug' => 'apartment-zaferanieh-tabriz',
                'transaction' => 'sale', 'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'زعفرانیه',
                'address' => 'زعفرانیه، خیابان آفتاب',
                'price' => 7600000000, 'area' => 118, 'rooms' => 2, 'bathrooms' => 2,
                'floor' => 5, 'year_built' => 1400, 'featured' => false, 'agent' => 1,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => false,
                'image' => $img('photo-1522708323590-d24dbb6b0267'),
                'gallery' => [$img('photo-1502672260266-1c1ef2d93688'), $img('photo-1600566753190-17f0baa2a6c3')],
                'description' => 'دوخواب خوش‌نقشه با پذیرایی بزرگ و آشپزخانه اپن، مناسب سکونت و سرمایه‌گذاری. دسترسی سریع به مراکز خرید و دانشگاه.',
            ],
            [
                'title' => 'دوبلکس باغ‌ویلا، باغمیشه', 'slug' => 'duplex-baghmisheh',
                'transaction' => 'sale', 'type' => 'duplex', 'city' => 'تبریز', 'neighborhood' => 'باغمیشه',
                'address' => 'باغمیشه، خیابان آزادی',
                'price' => 15900000000, 'area' => 260, 'rooms' => 4, 'bathrooms' => 3,
                'floor' => 1, 'year_built' => 1399, 'featured' => true, 'agent' => 0,
                'parking' => true, 'elevator' => false, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1600596542815-ffad4c1539a9'),
                'gallery' => [$img('photo-1600047509807-ba8f99d2cdde'), $img('photo-1600121848594-d8644e57abab'), $img('photo-1554995207-c18c203602cb')],
                'description' => 'دوبلکس با حیاط اختصاصی و درختان میوه در محله‌ای آرام و درختی. سالن با سقف شیروانی چوبی، شومینه و پارکینگ دو خودرو.',
            ],
            [
                'title' => 'پنت‌هاوس با تراس گاردن، فرشته تهران', 'slug' => 'penthouse-fereshteh-tehran',
                'transaction' => 'sale', 'type' => 'penthouse', 'city' => 'تهران', 'neighborhood' => 'فرشته',
                'address' => 'فرشته، خیابان چناران',
                'price' => 98000000000, 'area' => 410, 'rooms' => 4, 'bathrooms' => 4,
                'floor' => 12, 'year_built' => 1402, 'featured' => true, 'agent' => 0,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1600607687644-c7171b42498f'),
                'gallery' => [$img('photo-1631679706909-1844bbd07221'), $img('photo-1615873968403-89e068629265'), $img('photo-1600566753190-17f0baa2a6c3')],
                'description' => 'پنت‌هاوس کم‌نظیر در قلب فرشته با تراس گاردن ۸۰ متری، متریال وارداتی، سیستم BMS و سه پارکینگ باکس. انتخابی برای سکونت خاص و سرمایه‌گذاری مطمئن.',
            ],
            [
                'title' => 'آپارتمان سه‌خواب، سعادت‌آباد تهران', 'slug' => 'apartment-saadatabad-tehran',
                'transaction' => 'sale', 'type' => 'apartment', 'city' => 'تهران', 'neighborhood' => 'سعادت‌آباد',
                'address' => 'سعادت‌آباد، بلوار دریا',
                'price' => 22400000000, 'area' => 175, 'rooms' => 3, 'bathrooms' => 2,
                'floor' => 9, 'year_built' => 1401, 'featured' => false, 'agent' => 1,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1560185007-cde436f6a4d0'),
                'gallery' => [$img('photo-1598928506311-c55ded91a20c'), $img('photo-1540518614846-7eded433c457')],
                'description' => 'واحد نورگیر با دید باز، لابی و سالن اجتماعات، نزدیک مراکز خرید و پارک. سند تک‌برگ و آماده انتقال.',
            ],
            [
                'title' => 'ویلای کلاسیک، شهرک غرب تهران', 'slug' => 'villa-shahrak-gharb',
                'transaction' => 'sale', 'type' => 'villa', 'city' => 'تهران', 'neighborhood' => 'شهرک غرب',
                'address' => 'شهرک غرب، خیابان ایران‌زمین',
                'price' => 67000000000, 'area' => 620, 'rooms' => 6, 'bathrooms' => 5,
                'floor' => null, 'year_built' => 1398, 'featured' => false, 'agent' => 3,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1613977257363-707ba9348227'),
                'gallery' => [$img('photo-1580587771525-78b9dba3b914'), $img('photo-1605146769289-440113cc3d00')],
                'description' => 'ویلای بازسازی‌شده با استخر سرپوشیده، سالن سینمای خانگی و سوئیت مهمان مستقل در یکی از بهترین خیابان‌های شهرک غرب.',
            ],
            [
                'title' => 'رهن و اجاره آپارتمان مبله، ولیعصر', 'slug' => 'rent-furnished-valiasr',
                'transaction' => 'rent', 'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'ولیعصر',
                'address' => 'ولیعصر، فلکه بزرگ',
                'mortgage' => 1500000000, 'rent' => 45000000, 'area' => 145, 'rooms' => 3, 'bathrooms' => 2,
                'floor' => 6, 'year_built' => 1401, 'featured' => true, 'agent' => 2,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1560185127-6ed189bf02f4'),
                'gallery' => [$img('photo-1512918728675-ed5a9ecdebfd'), $img('photo-1505693416388-ac5ce068fe85')],
                'description' => 'واحد کاملاً مبله با دکوراسیون مدرن، مناسب مدیران و خانواده‌های موقت. نظافت و نگهبانی ساختمان برقرار است.',
            ],
            [
                'title' => 'رهن و اجاره پنت‌هاوس، رشدیه', 'slug' => 'rent-penthouse-roshdieh',
                'transaction' => 'rent', 'type' => 'penthouse', 'city' => 'تبریز', 'neighborhood' => 'رشدیه',
                'address' => 'رشدیه، خیابان کوهسار',
                'mortgage' => 2500000000, 'rent' => 70000000, 'area' => 230, 'rooms' => 3, 'bathrooms' => 3,
                'floor' => 14, 'year_built' => 1402, 'featured' => false, 'agent' => 2,
                'parking' => true, 'elevator' => true, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1600210491892-03d54c0aaf87'),
                'gallery' => [$img('photo-1536376072261-38c75010e6c9'), $img('photo-1617806118233-18e1de247200')],
                'description' => 'پنت‌هاوس با تراس بزرگ و دید کوهستان، آشپزخانه مجهز و دو پارکینگ. قرارداد یک‌ساله با امکان تمدید.',
            ],
            [
                'title' => 'رهن و اجاره ویلا، ائل‌گلی', 'slug' => 'rent-villa-elgoli',
                'transaction' => 'rent', 'type' => 'villa', 'city' => 'تبریز', 'neighborhood' => 'ائل‌گلی',
                'address' => 'ائل‌گلی، کوی فردوس',
                'mortgage' => 3000000000, 'rent' => 90000000, 'area' => 380, 'rooms' => 4, 'bathrooms' => 3,
                'floor' => null, 'year_built' => 1400, 'featured' => false, 'agent' => 2,
                'parking' => true, 'elevator' => false, 'storage' => true, 'balcony' => true,
                'image' => $img('photo-1568605114967-8130f3a36994'),
                'gallery' => [$img('photo-1570129477492-45c003edd2be'), $img('photo-1449844908441-8829872d2607')],
                'description' => 'ویلای حیاط‌دار در فاصله پیاده تا پارک ائل‌گلی، مناسب خانواده و اقامت سازمانی. باغچه و آلاچیق اختصاصی.',
            ],
            [
                'title' => 'آپارتمان سرمایه‌گذاری، باغمیشه', 'slug' => 'apartment-baghmisheh-invest',
                'transaction' => 'sale', 'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'باغمیشه',
                'address' => 'باغمیشه، خیابان دانشگاه',
                'price' => 5900000000, 'area' => 96, 'rooms' => 2, 'bathrooms' => 1,
                'floor' => 3, 'year_built' => 1397, 'featured' => false, 'agent' => 1,
                'parking' => true, 'elevator' => true, 'storage' => false, 'balcony' => true,
                'image' => $img('photo-1600573472592-401b489a3cdc'),
                'gallery' => [$img('photo-1416331108676-a22ccb276e35')],
                'description' => 'دوخواب خوش‌قیمت در محله در حال رشد باغمیشه؛ گزینه‌ای مناسب برای سرمایه‌گذاری و اجاره‌داری با بازدهی خوب.',
            ],
        ];

        foreach ($properties as $data) {
            $agentIndex = $data['agent'];
            unset($data['agent']);
            $data['agent_id'] = $agents[$agentIndex]->id;
            $data['price'] = $data['price'] ?? 0;
            $data['mortgage'] = $data['mortgage'] ?? 0;
            $data['rent'] = $data['rent'] ?? 0;
            $data['status'] = 'active';
            Property::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
