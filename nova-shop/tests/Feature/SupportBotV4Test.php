<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Support\BotAnalytics;
use App\Support\Fa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Support-bot v4: stronger typos, colloquial Tehrani/Tabrizi slang,
 * long multi-question messages answered part by part, remembered
 * preferences, real in-chat actions (add to cart by name/ordinal/
 * quantity, apply a real coupon, order tracking by mobile), stage
 * chips, question logging with unanswered flag, richer handoff.
 */
class SupportBotV4Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function ask(string $message, array $filters = [], array $history = []): array
    {
        return $this->postJson(route('support.ask'), [
            'message' => $message,
            'filters' => $filters,
            'history' => $history,
        ])->assertOk()->json();
    }

    public function test_stronger_typo_tolerance(): void
    {
        // Stretched letters, swapped letters and two-edit typos.
        $stretched = $this->ask('هدفووون زیر ۵ میلیون');
        $this->assertNotEmpty($stretched['cards']);
        $this->assertStringContainsString('هدفون', $stretched['cards'][0]['title']);

        $swapped = $this->ask('هدوفن زیر ۵ میلیون');
        $this->assertNotEmpty($swapped['cards']);
        $this->assertStringContainsString('هدفون', $swapped['cards'][0]['title']);

        $deals = $this->ask('تخفیفف دارها رو نشون بده');
        $this->assertTrue($deals['filters']['only_discount']);
        $this->assertNotEmpty($deals['cards']);
    }

    public function test_colloquial_tehrani_and_tabrizi_slang(): void
    {
        $tehrani = $this->ask('داداش یه هدفون ارزون داری؟');
        $this->assertNotEmpty($tehrani['cards']);
        $this->assertStringContainsString('هدفون', $tehrani['cards'][0]['title']);

        $tabrizi = $this->ask('قارداش یه کفش ارزون داری؟');
        $this->assertNotEmpty($tabrizi['cards']);
        $this->assertStringContainsString('کفش', $tabrizi['cards'][0]['title']);

        $this->assertSame('thanks', $this->ask('دمت گرم')['intent']);
        $this->assertSame('thanks', $this->ask('ساغ اول قارداش')['intent']);
        $this->assertSame('greeting', $this->ask('چطوری؟')['intent']);

        $shipping = $this->ask('ارسالش چجوریه؟');
        $this->assertStringContainsString('رایگان', $shipping['reply']);
    }

    public function test_long_multi_question_answered_part_by_part(): void
    {
        $data = $this->ask('سلام، هزینه ارسال چقدره؟ کد تخفیف هم دارید؟ یه هدفون زیر ۵ میلیون هم می‌خوام');

        $this->assertSame('multi', $data['intent']);
        $this->assertSame('multi', $data['stage']);
        $this->assertSame(3, $data['parts']);
        $this->assertStringContainsString('۱)', $data['reply']);
        $this->assertStringContainsString('۲)', $data['reply']);
        $this->assertStringContainsString('۳)', $data['reply']);
        $this->assertStringContainsString('رایگان', $data['reply']);
        $this->assertStringContainsString('NOVA10', $data['reply']);
        $this->assertNotEmpty($data['cards']);
        $this->assertStringContainsString('هدفون', $data['cards'][0]['title']);
    }

    public function test_multi_action_message_adds_and_applies_coupon(): void
    {
        $search = $this->ask('هدفون زیر ۵ میلیون');
        $id = $search['cards'][0]['id'];

        $data = $this->ask('اولی رو به سبد اضافه کن و کد NOVA10 رو اعمال کن', $search['filters']);

        $this->assertSame('multi', $data['intent']);
        $this->assertArrayHasKey($id, session('cart', []));
        $this->assertSame('NOVA10', session('coupon'));
        $this->assertStringContainsString('اعمال شد', $data['reply']);
    }

    public function test_remembered_preferences_shape_recommendations(): void
    {
        $stated = $this->ask('بودجه‌م حداکثر ۳ میلیونه');
        $this->assertSame('preference', $stated['intent']);
        $this->assertSame(3_000_000, $stated['filters']['prefs']['max_price']);
        $this->assertStringContainsString('یادم موند', $stated['reply']);

        $recommended = $this->ask('چی پیشنهاد میدی؟', $stated['filters']);
        $this->assertNotEmpty($recommended['cards']);
        foreach ($recommended['cards'] as $card) {
            $this->assertLessThanOrEqual(3_000_000, $card['price_amount']);
        }

        $vague = $this->ask('یه کالا می‌خوام', $stated['filters']);
        $this->assertSame('search', $vague['intent']);
        $this->assertNotEmpty($vague['cards']);

        $recall = $this->ask('ترجیحاتم چیه؟', $stated['filters']);
        $this->assertStringContainsString(Fa::money(3_000_000), $recall['reply']);

        $cleared = $this->ask('ترجیحاتم رو پاک کن', $stated['filters']);
        $this->assertNull($cleared['filters']['prefs']['max_price']);
    }

    public function test_category_preference_is_remembered(): void
    {
        $stated = $this->ask('دسته‌ی زیبایی و سلامت رو ترجیح می‌دم');
        $this->assertSame('preference', $stated['intent']);
        $this->assertSame('beauty', $stated['filters']['prefs']['category']);

        $recommended = $this->ask('چی پیشنهاد میدی؟', $stated['filters']);
        $this->assertNotEmpty($recommended['cards']);
        foreach ($recommended['cards'] as $card) {
            $this->assertStringContainsString('زیبایی و سلامت', $card['subtitle']);
        }
    }

    public function test_add_to_cart_by_name_and_quantity(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();

        $data = $this->ask('دو تا هدفون بی‌سیم نوا پرو رو به سبد اضافه کن');
        $this->assertSame('action_cart', $data['intent']);
        $this->assertSame('cart', $data['stage']);
        $this->assertSame(2, session('cart')[$product->id]);
        $this->assertStringContainsString('۲ عدد', $data['reply']);
        $this->assertContains('کد NOVA10 رو اعمال کن', $data['suggestions']);
        $this->assertSame(2, $data['cart_count']);
    }

    public function test_add_to_cart_by_keyword_and_ordinal_quantity(): void
    {
        $perfume = Product::where('slug', 'wood-amber-perfume')->firstOrFail();
        $data = $this->ask('یه عطر رو به سبد اضافه کن');
        $this->assertSame('action_cart', $data['intent']);
        $this->assertSame(1, session('cart')[$perfume->id]);

        $deals = $this->ask('تخفیف‌دارها رو نشون بده');
        $secondId = $deals['cards'][1]['id'];
        $added = $this->ask('سه تا از دومی رو بنداز تو سبد', $deals['filters']);
        $this->assertSame('action_cart', $added['intent']);
        $this->assertSame(3, session('cart')[$secondId]);

        $both = $this->ask('اولی و سومی رو به سبد اضافه کن', $deals['filters']);
        $this->assertSame('action_cart', $both['intent']);
        $this->assertArrayHasKey($deals['cards'][0]['id'], session('cart'));
        $this->assertArrayHasKey($deals['cards'][2]['id'], session('cart'));
    }

    public function test_add_to_cart_respects_stock(): void
    {
        $product = Product::where('slug', 'travel-mirrorless-camera')->firstOrFail();
        $product->update(['stock' => 2]);

        $data = $this->ask('پنج تا دوربین بدون آینه سفر رو به سبد اضافه کن');
        $this->assertSame(2, session('cart')[$product->id]);
        $this->assertStringContainsString('بیشتر از موجودیش نمی‌شد', $data['reply']);
    }

    public function test_apply_real_coupon_in_chat(): void
    {
        $this->ask('هدفون بی‌سیم نوا پرو رو به سبد اضافه کن');

        $applied = $this->ask('کد NOVA10 رو اعمال کن');
        $this->assertSame('coupon_applied', $applied['intent']);
        $this->assertSame('coupon', $applied['stage']);
        $this->assertSame('NOVA10', session('coupon'));
        $this->assertStringContainsString('اعمال شد', $applied['reply']);
        $this->assertStringContainsString(Fa::money(489_000), $applied['reply']);

        $removed = $this->ask('کد تخفیف رو حذف کن');
        $this->assertSame('coupon_removed', $removed['intent']);
        $this->assertNull(session('coupon'));
    }

    public function test_coupon_validation_in_chat(): void
    {
        $invalid = $this->ask('کد XYZ99 رو اعمال کن');
        $this->assertSame('coupon_invalid', $invalid['intent']);
        $this->assertStringContainsString('معتبر نیست', $invalid['reply']);
        $this->assertNull(session('coupon'));

        // WELCOME15 needs a 2,000,000+ cart; a serum alone is not enough.
        $this->ask('سرم ویتامین C روشن‌کننده رو به سبد اضافه کن');
        $tooSmall = $this->ask('WELCOME15');
        $this->assertSame('coupon_invalid', $tooSmall['intent']);
        $this->assertStringContainsString('فعال نمی‌شه', $tooSmall['reply']);
        $this->assertNull(session('coupon'));
    }

    public function test_cart_view_in_chat(): void
    {
        $empty = $this->ask('سبد خریدم چیه؟');
        $this->assertSame('cart_view', $empty['intent']);
        $this->assertStringContainsString('خالیه', $empty['reply']);

        $this->ask('یه عطر رو به سبد اضافه کن');
        $view = $this->ask('سبد خریدم چیه؟');
        $this->assertStringContainsString('عطر', $view['reply']);
        $this->assertStringContainsString(Fa::money(2_890_000), $view['reply']);
    }

    public function test_order_tracking_by_mobile_number(): void
    {
        $product = Product::where('slug', 'nova-pro-headphones')->firstOrFail();
        $order = Order::create([
            'customer_name' => 'خریدار آزمایشی',
            'phone' => '09123456789',
            'address' => 'نشانی آزمایشی برای تست پیگیری سفارش',
            'total' => $product->price,
            'status' => 'shipped',
        ]);
        $order->items()->create(['product_id' => $product->id, 'quantity' => 1, 'price' => $product->price]);

        $data = $this->ask('سفارشم کجاست؟ موبایلم ۰۹۱۲۳۴۵۶۷۸۹');
        $this->assertSame('tracking_result', $data['intent']);
        $this->assertSame('tracking', $data['stage']);
        $this->assertStringContainsString('ارسال‌شده', $data['reply']);
        $this->assertStringContainsString(Fa::digits($order->id), $data['reply']);
        $this->assertStringNotContainsString('نشانی آزمایشی', $data['reply']);

        $missing = $this->ask('پیگیری سفارش 09120000000');
        $this->assertSame('tracking_not_found', $missing['intent']);
        $this->assertStringContainsString('پیدا نکردم', $missing['reply']);

        $askMobile = $this->ask('سفارشم رو چطور پیگیری کنم؟');
        $this->assertStringContainsString('شماره موبایلت رو همین‌جا بفرست', $askMobile['reply']);
    }

    public function test_questions_are_logged_with_unanswered_flag(): void
    {
        $this->ask('یه هدفون زیر ۵ میلیون می‌خوام');
        $this->assertDatabaseHas('support_bot_events', [
            'type' => 'intent',
            'intent' => 'search',
            'answered' => 1,
        ]);

        $this->ask('تلویزیون خمیده دارید؟');
        $unanswered = BotAnalytics::unansweredQuestions();
        $this->assertNotEmpty($unanswered);
        $this->assertStringContainsString('تلویزیون', $unanswered[0]['question'] ?? '');

        // Mobile numbers are redacted in the stored question.
        $this->ask('سفارشم کجاست؟ 09123456789');
        $this->assertDatabaseMissing('support_bot_events', [
            'question' => 'سفارشم کجاست؟ 09123456789',
        ]);
        $stored = \Illuminate\Support\Facades\DB::table('support_bot_events')
            ->where('intent', 'tracking_not_found')->latest('id')->value('question');
        $this->assertStringContainsString('09*******', (string) $stored);
    }

    public function test_handoff_summary_includes_preferences_and_cart(): void
    {
        $stated = $this->ask('بودجه‌م حداکثر ۳ میلیونه');
        $this->ask('یه عطر رو به سبد اضافه کن');

        $data = $this->ask('با انسان صحبت کنم', $stated['filters'], ['بودجه‌م حداکثر ۳ میلیونه']);
        $this->assertSame('handoff', $data['intent']);
        $this->assertStringContainsString('ترجیحات', $data['summary']);
        $this->assertStringContainsString('سبد خرید', $data['summary']);
        $this->assertDatabaseHas('support_bot_events', ['type' => 'handoff']);
    }

    public function test_stage_chips_and_dark_mode_assets(): void
    {
        $search = $this->ask('هدفون زیر ۵ میلیون');
        $this->assertSame('search', $search['stage']);

        $this->ask('اولی رو به سبد اضافه کن', $search['filters']);
        $next = $this->ask('تخفیف‌دارها رو نشون بده', $search['filters']);
        $this->assertContains('کد NOVA10 رو اعمال کن', $next['suggestions']);

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('.support-chat.is-dark', $css);
        $this->assertStringContainsString('chat-window-in', $css);

        $js = file_get_contents(public_path('js/app.js'));
        $this->assertStringContainsString('prefers-color-scheme: dark', $js);
        $this->assertStringContainsString('syncChatTheme', $js);

        $home = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('دستیار قانون‌محور', $home);
    }
}
