<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Fa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_has_faq_trending_searches_and_seo_meta(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('پرسش‌های متداول')
            ->assertSee('جستجوهای پرطرفدار')
            ->assertSee('FAQPage', false)
            ->assertSee('og:title', false)
            ->assertSee('supportChatToggle', false)
            ->assertSee('آنلاین');
    }

    public function test_product_page_shows_delivery_installments_and_rating_bars(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();

        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee('تحویل تقریبی')
            ->assertSee(Fa::jalaliDate(now()->addDays(2), true))
            ->assertSee('۴ قسط بدون بهره')
            ->assertSee(Fa::money((int) ceil($product->price / 4)))
            ->assertSee('خریداران این کالا این‌ها را هم خریده‌اند')
            ->assertSee('rating-distribution', false)
            ->assertSee('۵ ستاره');
    }

    public function test_low_stock_product_shows_urgency(): void
    {
        $product = Product::where('slug', 'travel-mirrorless-camera')->firstOrFail();
        $this->assertLessThanOrEqual(10, $product->stock);

        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee('عدد باقی مانده')
            ->assertSee('stock-urgency', false);
    }

    public function test_cart_shows_free_shipping_progress_and_suggestions(): void
    {
        $serum = Product::where('slug', 'vitamin-c-serum')->firstOrFail(); // 890,000 — over the threshold alone
        $lamp = Product::where('slug', 'minimal-desk-lamp')->firstOrFail();

        // Below the threshold: progress bar with the remaining amount.
        $cheap = Product::create([
            'category_id' => $serum->category_id,
            'name' => 'کالای ارزان تست',
            'slug' => 'cheap-test-item',
            'description' => 'برای تست نوار ارسال رایگان',
            'price' => 200_000,
            'stock' => 5,
            'image' => $serum->image,
            'rating' => 4.0,
            'sales_count' => 1,
            'featured' => false,
        ]);

        $this->withSession(['cart' => [$cheap->id => 1]])
            ->get('/cart')
            ->assertOk()
            ->assertSee('تا ارسال رایگان فاصله داری')
            ->assertSee(Fa::money(300_000))
            ->assertSee('free-shipping-progress', false)
            ->assertSee('این‌ها رو اضافه کن تا ارسال رایگان بشه');

        // Above the threshold: free shipping achieved.
        $this->withSession(['cart' => [$lamp->id => 1]])
            ->get('/cart')
            ->assertOk()
            ->assertSee('ارسال سفارشت')
            ->assertSee('رایگان');
    }
}
