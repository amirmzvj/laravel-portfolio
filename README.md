# نمونه‌کارهای لاراول — Laravel Portfolio

دو وب‌سایت کامل فارسی و راست‌چین ساخته‌شده با **Laravel 13 (PHP 8.3)**، Blade، جاوااسکریپت وانیلا و SQLite؛ بدون هیچ CDN یا منبع خارجی (فونت وزیرمتن و تصاویر داخل خود پروژه‌ها هستند و سایت‌ها آفلاین هم کار می‌کنند). برای هر پروژه تست‌های Feature نوشته شده و در مجموع **۱۳۴ تست** پاس می‌شوند.

| پروژه | توضیح | تست |
| --- | --- | --- |
| [آریا استیت](aria-estate/) | سامانه‌ی املاک لوکس تبریز و تهران با طراحی تیره و طلایی | ۶۶ تست |
| [نوا شاپ](nova-shop/) | فروشگاه اینترنتی مدرن با سبد خرید، کد تخفیف و پیگیری سفارش | ۶۸ تست |

## دموهای زنده (GitHub Pages)

- [فهرست دموها](https://amirmzvj.github.io/laravel-portfolio/)
- [آریا استیت](https://amirmzvj.github.io/laravel-portfolio/aria-estate/)
- [نوا شاپ](https://amirmzvj.github.io/laravel-portfolio/nova-shop/)

دموها نسخه‌ی استاتیک‌اند (خروجی در `docs/` با `scripts/export-static-demo.py`): بات پشتیبانی در دمو سمت‌کاربر با داده‌های نمونه پاسخ می‌دهد و عملیات سروری (ثبت سفارش، رزرو بازدید و…) در دمو ثبت نمی‌شوند.

---

## ۱) آریا استیت — سامانه املاک لوکس

![آریا استیت](aria-estate/docs/screenshots/aria-home.png)

وب‌سایت بنگاه املاک لوکس با ۱۲ ملک نمونه و ۴ مشاور. امکانات اصلی:

- جستجو و فیلتر پیشرفته‌ی املاک (معامله، نوع، محله، اتاق، متراژ، بازه‌ی قیمت) و جستجوی صوتی فارسی
- صفحه‌ی جزئیات با گالری و لایت‌باکس تمام‌صفحه، ملک‌های مشابه و کارت مشاور
- **مقایسه‌ی حداکثر ۳ ملک** با جدول کامل و برجسته‌سازی بهترین مقدار هر ردیف
- **علاقه‌مندی‌ها** و **اخیراً دیده‌شده** با سشن
- **ماشین‌حساب اقساط و وام** با محاسبه‌ی زنده در صفحه‌ی هر ملک
- **برآوردگر قیمت ملک** بر اساس میانگین قیمت هر متر محله در دیتابیس
- **رزرو بازدید** با انتخاب تاریخ شمسی و بازه‌ی ساعتی
- نقشه‌ی شماتیک محله‌ها با میانگین قیمت هر متر، اشتراک‌گذاری ملک، بروشور قابل چاپ و حالت روشن/تیره

توضیحات کامل و اسکرین‌شات‌ها: [aria-estate/README.md](aria-estate/README.md)

## ۲) نوا شاپ — فروشگاه اینترنتی

![نوا شاپ](nova-shop/docs/screenshots/nova-home.png)

فروشگاه اینترنتی با ۱۶ کالای نمونه در ۵ دسته. امکانات اصلی:

- فروشگاه با فیلتر دسته، قیمت و امتیاز، مرتب‌سازی، نمای گرید/لیست و صفحه‌بندی فارسی
- **جستجوی زنده** با پیشنهاد هنگام تایپ و **مشاهده‌ی سریع** محصول در مودال
- سبد خرید با **افزودن AJAX بدون رفرش صفحه**، علاقه‌مندی و **مقایسه‌ی محصول**
- **کد تخفیف** (`NOVA10` و `WELCOME15`) و **گردونه‌ی شانس** تخفیف
- ثبت سفارش با کم‌شدن موجودی، **پیگیری سفارش** با کد و شماره موبایل و فاکتور قابل چاپ
- **نظرات و امتیاز ستاره‌ای** محصولات، شمارش معکوس جشنواره و پیشنهاد شگفت‌انگیز
- چت پشتیبانی نمایشی با ربات پاسخگوی فارسی

توضیحات کامل و اسکرین‌شات‌ها: [nova-shop/README.md](nova-shop/README.md)

---

## اجرا

پیش‌نیاز: PHP 8.3 یا بالاتر و Composer.

### آریا استیت

```bash
cd aria-estate
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

سپس: <http://127.0.0.1:8000>

### نوا شاپ

```bash
cd nova-shop
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --port=8001
```

سپس: <http://127.0.0.1:8001>

در ویندوز (CMD) به‌جای `cp` از `copy` و به‌جای `touch database/database.sqlite` از `type nul > database\database.sqlite` استفاده کنید.

## تست‌ها

```bash
cd aria-estate && php artisan test   # 66 tests
cd nova-shop && php artisan test     # 68 tests
```

تست‌های هر دو پروژه در GitHub Actions هم به‌صورت خودکار اجرا می‌شوند.

## تکنولوژی‌ها

- **Backend:** Laravel 13 · PHP 8.3 · Eloquent ORM · SQLite (قابل تغییر به MySQL)
- **Frontend:** Blade · CSS سفارشی راست‌چین · Vanilla JS · فونت وزیرمتن (محلی)
- **Test:** PHPUnit Feature Tests · GitHub Actions CI

---

*Two production-style Persian (RTL) web applications built with Laravel 13: a luxury real-estate platform (property search, compare, favorites, mortgage calculator, price estimator, visit booking) and an e-commerce shop (AJAX cart, coupons, reviews, live search, order tracking). 134 feature tests, fully offline assets, no CDN.*


## License

MIT — see [LICENSE](LICENSE).
