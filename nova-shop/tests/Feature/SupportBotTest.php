<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Fa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportBotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function ask(string $message, array $filters = []): array
    {
        return $this->postJson(route('support.ask'), [
            'message' => $message,
            'filters' => $filters,
        ])->assertOk()
            ->assertJsonStructure(['reply', 'suggestions', 'cards', 'filters'])
            ->json();
    }

    public function test_message_is_validated(): void
    {
        $this->postJson(route('support.ask'), [])->assertUnprocessable();
        $this->postJson(route('support.ask'), ['message' => '   '])->assertUnprocessable();
        $this->postJson(route('support.ask'), ['message' => str_repeat('ا', 501)])
            ->assertUnprocessable();
        $this->postJson(route('support.ask'), ['message' => 'سلام', 'filters' => 'nope'])
            ->assertUnprocessable();
    }

    public function test_greeting_and_thanks(): void
    {
        $reply = $this->ask('سلام');
        $this->assertStringContainsString('سلام', $reply['reply']);
        $this->assertNotEmpty($reply['suggestions']);
        $this->assertSame([], $reply['cards']);

        $this->assertStringContainsString('خواهش می‌کنم', $this->ask('ممنون')['reply']);
    }

    public function test_keyword_and_budget_search_returns_cards(): void
    {
        $reply = $this->ask('یه هدفون زیر ۵ میلیون می‌خوام');

        $this->assertNotEmpty($reply['cards']);
        $this->assertStringContainsString('هدفون', $reply['cards'][0]['title']);
        $this->assertLessThanOrEqual(5_000_000, $reply['cards'][0]['price_amount']);
        $this->assertSame(5_000_000, $reply['filters']['max_price']);
        $this->assertSame('هدفون', $reply['filters']['q']);
        $this->assertStringContainsString('/products/', $reply['cards'][0]['url']);
    }

    public function test_arabic_characters_and_digits_are_normalised(): void
    {
        $reply = $this->ask('هدفون زير ٥ ميليون');

        $this->assertNotEmpty($reply['cards']);
        $this->assertStringContainsString('هدفون', $reply['cards'][0]['title']);
        $this->assertSame(5_000_000, $reply['filters']['max_price']);
    }

    public function test_budget_in_words_and_ranges(): void
    {
        $reply = $this->ask('کفش زیر پانصد هزار');
        $this->assertSame(500_000, $reply['filters']['max_price']);

        $reply = $this->ask('بین ۱ تا ۳ میلیون چی دارید؟');
        $this->assertSame(1_000_000, $reply['filters']['min_price']);
        $this->assertSame(3_000_000, $reply['filters']['max_price']);
        foreach ($reply['cards'] as $card) {
            $this->assertGreaterThanOrEqual(1_000_000, $card['price_amount']);
            $this->assertLessThanOrEqual(3_000_000, $card['price_amount']);
        }
    }

    public function test_deals_best_sellers_featured_and_category_search(): void
    {
        $deals = $this->ask('تخفیف‌دارها رو نشون بده');
        $this->assertTrue($deals['filters']['only_discount']);
        $this->assertNotEmpty($deals['cards']);
        foreach ($deals['cards'] as $card) {
            $this->assertNotNull($card['old_price']);
        }

        $best = $this->ask('پرفروش‌ترین‌ها چیا هستن؟');
        $this->assertSame('best-selling', $best['filters']['sort']);
        $this->assertSame(
            Product::orderByDesc('sales_count')->first()->name,
            $best['cards'][0]['title'],
        );

        $featured = $this->ask('کالاهای ویژه رو نشون بده');
        $this->assertTrue($featured['filters']['featured']);
        $this->assertNotEmpty($featured['cards']);

        $beauty = $this->ask('کالاهای زیبایی و سلامت');
        $this->assertSame('beauty', $beauty['filters']['category']);
        foreach ($beauty['cards'] as $card) {
            $this->assertStringContainsString('زیبایی و سلامت', $card['subtitle']);
        }
    }

    public function test_coupon_shipping_and_tracking_intents(): void
    {
        $coupon = $this->ask('کد تخفیف دارید؟')['reply'];
        $this->assertStringContainsString('NOVA10', $coupon);
        $this->assertStringContainsString('WELCOME15', $coupon);

        $shipping = $this->ask('هزینه و زمان ارسال چقدره؟')['reply'];
        $this->assertStringContainsString(Fa::money(49_000), $shipping);
        $this->assertStringContainsString(Fa::money(500_000), $shipping);
        $this->assertStringContainsString('رایگان', $shipping);

        $tracking = $this->ask('سفارشم رو چطور پیگیری کنم؟')['reply'];
        $this->assertStringContainsString('/track-order', $tracking);
    }

    public function test_policy_intents(): void
    {
        $this->assertStringContainsString('۷ روز', $this->ask('شرایط بازگشت کالا چیه؟')['reply']);
        $this->assertStringContainsString('ضمانت اصالت', $this->ask('گارانتی و ضمانت اصالت دارید؟')['reply']);
        $this->assertStringContainsString('۴ قسط', $this->ask('پرداخت قسطی دارید؟')['reply']);
        $this->assertStringContainsString('سبد خرید', $this->ask('چطور خرید کنم؟')['reply']);
        $this->assertStringContainsString('مقایسه', $this->ask('مقایسه چطور کار می‌کنه؟')['reply']);
        $this->assertStringContainsString('گردونه', $this->ask('گردونه‌ی شانس چیه؟')['reply']);
        $this->assertStringContainsString('۰۲۱', $this->ask('تلفن و ساعت کاری پشتیبانی؟')['reply']);
    }

    public function test_price_and_availability_of_a_named_product(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();

        $reply = $this->ask('قیمت هدفون بی‌سیم نوا پرو چنده؟');
        $this->assertStringContainsString(Fa::money($product->price), $reply['reply']);
        $this->assertSame($product->name, $reply['cards'][0]['title']);

        $product->update(['stock' => 0]);
        $reply = $this->ask('هدفون بی‌سیم نوا پرو موجوده؟');
        $this->assertStringContainsString('ناموجود', $reply['reply']);
    }

    public function test_filters_round_trip_refines_previous_search(): void
    {
        $first = $this->ask('یه کالا زیر ۳ میلیون می‌خوام');
        $this->assertSame(3_000_000, $first['filters']['max_price']);

        $refined = $this->ask('فقط تخفیف‌دارها', $first['filters']);
        $this->assertTrue($refined['filters']['only_discount']);
        $this->assertSame(3_000_000, $refined['filters']['max_price']);
        foreach ($refined['cards'] as $card) {
            $this->assertNotNull($card['old_price']);
            $this->assertLessThanOrEqual(3_000_000, $card['price_amount']);
        }

        $cheaper = $this->ask('ارزان‌ترش کن', $refined['filters']);
        $this->assertSame('price-asc', $cheaper['filters']['sort']);
        $prices = array_column($cheaper['cards'], 'price_amount');
        $sorted = $prices;
        sort($sorted);
        $this->assertSame($sorted, $prices);
    }

    public function test_fallback_suggests_and_escalates_without_echoing_raw_html(): void
    {
        $reply = $this->ask('asdfgh xyz');
        $this->assertNotEmpty($reply['suggestions']);
        $this->assertStringContainsString('پشتیبانی', $reply['reply']);

        $reply = $this->ask('<script>alert(1)</script>');
        $this->assertStringNotContainsString('<script>', $reply['reply']);
    }
}
