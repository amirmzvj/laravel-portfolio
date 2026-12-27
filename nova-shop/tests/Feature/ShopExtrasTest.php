<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_shop_pagination_is_persian_and_not_english(): void
    {
        $response = $this->get('/shop')->assertOk();

        $response->assertSee('نمایش ۱ تا ۱۲ از ۱۶ کالا')
            ->assertSee('بعدی')
            ->assertSee('nova-pagination')
            ->assertDontSee('Showing')
            ->assertDontSee('Previous')
            ->assertDontSee('Next');

        // Second page: previous link enabled, next disabled.
        $this->get('/shop?page=2')->assertOk()
            ->assertSee('نمایش ۱۳ تا ۱۶ از ۱۶ کالا')
            ->assertSee('قبلی')
            ->assertDontSee('Showing');
    }

    public function test_ajax_add_to_cart_returns_json_without_redirect(): void
    {
        $product = Product::where('slug', 'nova-buds-earbuds')->firstOrFail();

        $this->postJson(route('cart.add', $product), ['quantity' => 2])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 2,
                'cart_count_fa' => '۲',
            ])
            ->assertJsonStructure(['message']);

        $this->assertSame([$product->id => 2], session('cart'));
    }

    public function test_ajax_add_to_cart_reports_stock_errors_as_json(): void
    {
        $product = Product::where('slug', 'nova-buds-earbuds')->firstOrFail();
        $product->update(['stock' => 1]);

        $this->postJson(route('cart.add', $product), ['quantity' => 5])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Plain (non-AJAX) requests keep the old redirect behaviour.
        $this->post(route('cart.add', $product), ['quantity' => 5])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_quick_view_returns_product_json(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();

        $this->getJson(route('products.quick-view', $product))
            ->assertOk()
            ->assertJsonStructure([
                'id', 'name', 'category', 'image', 'description', 'price',
                'rating', 'stock', 'in_stock', 'url', 'add_url',
            ])
            ->assertJson(['id' => $product->id, 'name' => $product->name]);
    }

    public function test_compare_toggle_limit_and_page(): void
    {
        $products = Product::take(4)->get();

        foreach ($products->take(3) as $product) {
            $this->post(route('compare.toggle', $product))->assertRedirect();
        }
        $this->assertCount(3, session('compare'));

        // Fourth product is rejected with a Persian error.
        $this->post(route('compare.toggle', $products[3]))
            ->assertSessionHas('error');
        $this->assertCount(3, session('compare'));

        $this->get('/compare')->assertOk()
            ->assertSee('مقایسه‌ی کالاها')
            ->assertSee('بهترین')
            ->assertSee($products[0]->name);

        // Toggle off + clear.
        $this->post(route('compare.toggle', $products[0]));
        $this->assertCount(2, session('compare'));
        $this->post(route('compare.clear'));
        $this->assertEmpty(session('compare', []));
    }

    public function test_recently_viewed_products_are_recorded_and_shown(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();
        $other = Product::where('slug', 'nova-buds-earbuds')->firstOrFail();

        $this->get(route('products.show', $product))->assertOk();
        $this->assertSame([$product->id], session('recently_viewed'));

        // Shown on the home page and on another product page (excluding itself).
        $this->get('/')->assertOk()
            ->assertSee('اخیراً دیده‌شده')
            ->assertSee($product->name);

        $this->get(route('products.show', $other))->assertOk()
            ->assertSee('اخیراً دیده‌شده');
        $this->assertSame([$other->id, $product->id], session('recently_viewed'));
    }

    public function test_home_shows_wheel_chat_and_shop_view_toggle(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('گردونه‌ی شانس')
            ->assertSee('fortuneWheel')
            ->assertSee('supportChat')
            ->assertSee('پشتیبانی نوا شاپ');

        $this->get('/shop')->assertOk()
            ->assertSee('data-view-mode="grid"', false)
            ->assertSee('data-view-mode="list"', false)
            ->assertSee('مشاهده‌ی سریع')
            ->assertSee('quickViewModal');
    }

    public function test_printable_invoice_on_success_and_tracking_pages(): void
    {
        $product = Product::firstOrFail();
        $order = Order::create([
            'customer_name' => 'سارا محمدی',
            'phone' => '09123456789',
            'address' => 'تهران، خیابان ولیعصر',
            'total' => $product->price,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        $this->get(route('checkout.success', $order))->assertOk()
            ->assertSee('چاپ فاکتور')
            ->assertSee('فاکتور فروش')
            ->assertSee('print-invoice');

        $this->post('/track-order', [
            'order_code' => (string) $order->id,
            'phone' => '09123456789',
        ])->assertOk()
            ->assertSee('چاپ فاکتور')
            ->assertSee('فاکتور فروش');
    }
}
