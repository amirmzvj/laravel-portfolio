<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_loads_with_featured_products(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('نوا شاپ')
            ->assertSee('کالاهای ویژه')
            ->assertSee(Product::featured()->first()->name);
    }

    public function test_shop_can_filter_by_category_and_discount(): void
    {
        $this->get('/shop?category=audio')
            ->assertOk()
            ->assertSee('هدفون بی‌سیم نوا پرو')
            ->assertDontSee('کفش رانینگ ایرفلکس');

        $this->get('/shop?only_discount=1')
            ->assertOk()
            ->assertSee('هدفون بی‌سیم نوا پرو')
            ->assertDontSee('کفش رانینگ ایرفلکس');
    }

    public function test_product_page_and_add_to_cart(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();

        $this->get('/products/' . $product->slug)
            ->assertOk()
            ->assertSee($product->name);

        $this->post('/cart/add/' . $product->slug, ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('cart', [$product->id => 2]);

        $this->get('/cart')
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_checkout_creates_order_and_decrements_stock(): void
    {
        $product = Product::where('slug', 'nova-buds-earbuds')->firstOrFail();
        $stockBefore = $product->stock;

        $this->withSession(['cart' => [$product->id => 3]])
            ->post('/checkout', [
                'customer_name' => 'سارا محمدی',
                'phone' => '09123456789',
                'address' => 'تهران، خیابان ولیعصر، پلاک ۱۲، واحد ۳',
            ])
            ->assertRedirect()
            ->assertSessionMissing('cart');

        $order = Order::firstOrFail();
        $this->assertSame($product->price * 3, $order->total);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(3, $order->items()->first()->quantity);
        $this->assertSame($stockBefore - 3, $product->fresh()->stock);

        $this->get('/checkout/success/' . $order->id)
            ->assertOk()
            ->assertSee('سفارشت با موفقیت ثبت شد');
    }

    public function test_checkout_validates_customer_information(): void
    {
        $product = Product::firstOrFail();

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'customer_name' => '',
                'phone' => '123',
                'address' => 'کوتاه',
            ])
            ->assertSessionHasErrors(['customer_name', 'phone', 'address']);

        $this->assertSame(0, Order::count());
    }

    public function test_wishlist_toggle(): void
    {
        $product = Product::firstOrFail();

        $this->post('/wishlist/' . $product->slug)
            ->assertRedirect()
            ->assertSessionHas('wishlist', [$product->id]);

        $this->get('/wishlist')->assertOk()->assertSee($product->name);
    }
}
