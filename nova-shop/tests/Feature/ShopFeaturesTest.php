<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_coupon_can_be_applied_and_removed(): void
    {
        $product = Product::where('slug', 'nova-buds-earbuds')->firstOrFail();

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/cart/coupon', ['coupon_code' => 'nova10'])
            ->assertRedirect()
            ->assertSessionHas('coupon', 'NOVA10');

        $this->get('/cart')
            ->assertOk()
            ->assertSee('تخفیف کد NOVA10')
            ->assertSee('کدهای جشنواره');

        $this->post('/cart/coupon/remove')
            ->assertRedirect()
            ->assertSessionMissing('coupon');
    }

    public function test_invalid_coupon_and_minimum_total_are_rejected(): void
    {
        $cheap = Product::where('slug', 'vitamin-c-serum')->firstOrFail();

        $this->withSession(['cart' => [$cheap->id => 1]])
            ->post('/cart/coupon', ['coupon_code' => 'WRONG'])
            ->assertSessionHas('error', 'کد تخفیف واردشده معتبر نیست.')
            ->assertSessionMissing('coupon');

        // WELCOME15 needs a cart of at least 2,000,000 Toman.
        $this->withSession(['cart' => [$cheap->id => 1]])
            ->post('/cart/coupon', ['coupon_code' => 'WELCOME15'])
            ->assertSessionHas('error')
            ->assertSessionMissing('coupon');
    }

    public function test_checkout_applies_coupon_discount_to_order_total(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();
        $expectedDiscount = (int) floor($product->price * 2 * 15 / 100);

        $this->withSession(['cart' => [$product->id => 2], 'coupon' => 'WELCOME15'])
            ->get('/checkout')
            ->assertOk()
            ->assertSee('تخفیف کد WELCOME15');

        $this->withSession(['cart' => [$product->id => 2], 'coupon' => 'WELCOME15'])
            ->post('/checkout', [
                'customer_name' => 'سارا محمدی',
                'phone' => '09123456789',
                'address' => 'تهران، خیابان ولیعصر، پلاک ۱۲، واحد ۳',
            ])
            ->assertRedirect()
            ->assertSessionMissing('cart')
            ->assertSessionMissing('coupon');

        $order = Order::firstOrFail();
        $this->assertSame('WELCOME15', $order->coupon_code);
        $this->assertSame($expectedDiscount, $order->discount);
        $this->assertSame($product->price * 2 - $expectedDiscount, $order->total);
    }

    public function test_customer_can_submit_a_review_and_see_the_average(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();
        $before = $product->reviews()->count();
        $this->assertGreaterThan(0, $before);

        $this->post('/products/' . $product->slug . '/reviews', [
            'name' => 'تست کننده',
            'rating' => 4,
            'body' => 'کیفیت صدا عالی است و باتری هم خوب دوام می‌آورد.',
        ])->assertRedirect();

        $this->assertSame($before + 1, $product->reviews()->count());
        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'name' => 'تست کننده',
            'rating' => 4,
        ]);

        $average = round($product->reviews()->avg('rating'), 1);
        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee('نظر خریداران این کالا')
            ->assertSee('تست کننده')
            ->assertSee(\App\Support\Fa::rating($average));
    }

    public function test_review_validation_is_in_persian(): void
    {
        $product = Product::firstOrFail();

        $this->post('/products/' . $product->slug . '/reviews', [
            'name' => '',
            'rating' => 9,
            'body' => 'بد',
        ])->assertSessionHasErrors(['name', 'rating', 'body']);

        $this->assertSame(0, Review::where('rating', 9)->count());
    }

    public function test_search_suggest_returns_json_products(): void
    {
        $this->getJson('/search/suggest?q=' . urlencode('هدفون'))
            ->assertOk()
            ->assertJsonPath('results.0.name', 'هدفون بی‌سیم نوا پرو')
            ->assertJsonStructure(['results' => [['name', 'price', 'image', 'url']]]);

        $this->getJson('/search/suggest?q=' . urlencode('ه'))
            ->assertOk()
            ->assertExactJson(['results' => []]);
    }

    public function test_order_tracking_with_code_and_phone(): void
    {
        $order = Order::create([
            'customer_name' => 'سارا محمدی',
            'phone' => '09123456789',
            'address' => 'تهران، خیابان ولیعصر، پلاک ۱۲',
            'total' => 1_000_000,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->get('/track-order')->assertOk()->assertSee('پیگیری سفارش');

        $this->post('/track-order', [
            'order_code' => (string) $order->id,
            'phone' => '09123456789',
        ])->assertOk()
            ->assertSee('در حال پردازش')
            ->assertSee('سارا محمدی');

        $this->post('/track-order', [
            'order_code' => (string) $order->id,
            'phone' => '09999999999',
        ])->assertOk()->assertSee('سفارشی پیدا نشد');
    }

    public function test_shop_can_filter_by_price_and_rating(): void
    {
        // Only products between 1 and 2 million Toman.
        $this->get('/shop?min_price=1000000&max_price=2000000')
            ->assertOk()
            ->assertSee('عینک آفتابی پولاریزه رترو')
            ->assertDontSee('هدفون بی‌سیم نوا پرو')
            ->assertDontSee('سرم ویتامین C روشن‌کننده');

        // Only top-rated products.
        $this->get('/shop?min_rating=4.8')
            ->assertOk()
            ->assertSee('لپ‌تاپ اولترابوک نوا ایر ۱۴')
            ->assertDontSee('عینک آفتابی پولاریزه رترو');
    }

    public function test_home_shows_countdown_and_amazing_offers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-countdown', false)
            ->assertSee('پیشنهاد شگفت‌انگیز')
            ->assertSee('فروخته شده');
    }
}
