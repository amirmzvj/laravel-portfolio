<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Support\BotAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Support-bot v4: colloquial Tehrani/Tabrizi slang, stronger typos,
 * long sentences, multi-question part-by-part answers, remembered
 * preferences, in-chat visit booking (real Inquiry), side-by-side
 * comparison, custom loan terms, stage chips, question/unanswered
 * logging + report, and dark-mode sync assets.
 */
class SupportBotV4Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function ask(string $message, array $context = [], array $history = []): array
    {
        return $this->postJson(route('support.ask'), [
            'message' => $message,
            'context' => [
                'filters' => $context['filters'] ?? [],
                'prefs' => $context['prefs'] ?? [],
                'state' => $context['state'] ?? [],
                'history' => $history,
            ],
        ])->assertOk()->json();
    }

    /** Context the widget would echo back after this response. */
    private function ctx(array $data): array
    {
        return [
            'filters' => $data['filters'] ?? [],
            'prefs' => $data['prefs'] ?? [],
            'state' => $data['state'] ?? [],
        ];
    }

    public function test_tehrani_slang_search(): void
    {
        $data = $this->ask('داداش یه خونه ارزون تو ولیعصر میخام، پولم دور و بر ۳۰ میلیارده، نشونم بده ببینم');

        $this->assertSame('search', $data['intent']);
        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertSame(30_000_000_000, $data['filters']['max_price']);
        $this->assertNotEmpty($data['cards']);
        $this->assertSame(30_000_000_000, $data['prefs']['max_price']);
    }

    public function test_tabrizi_slang_and_thanks(): void
    {
        $rent = $this->ask('کرایه خونه سه خوابه تو رشدیه چقده؟');
        $this->assertSame('rent', $rent['filters']['transaction']);
        $this->assertSame('رشدیه', $rent['filters']['neighborhood']);
        $this->assertSame(3, $rent['filters']['min_rooms']);
        $this->assertNotEmpty($rent['cards']);

        $this->assertSame('thanks', $this->ask('ساغول، دمت گرم')['intent']);
    }

    public function test_stronger_typo_tolerance(): void
    {
        // Repeated letters + suffixed typo.
        $data = $this->ask('سلاممم اپارتمان سه خواب در ولیعصر با پارکینگکک میخوام');
        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertContains('parking', $data['filters']['features']);
        $this->assertNotEmpty($data['cards']);

        $suffix = $this->ask('آپارتمان در رشدیه پارکینکش داشته باشه');
        $this->assertContains('parking', $suffix['filters']['features']);

        // Transposed letters (Damerau): رشیده -> رشدیه.
        $transposed = $this->ask('آپارتمان در رشیده نشون بده');
        $this->assertSame('رشدیه', $transposed['filters']['neighborhood']);
    }

    public function test_long_colloquial_sentence(): void
    {
        $data = $this->ask('سلام وقت بخیر راستش من چند وقته دارم دنبال یه آپارتمان خوب میگردم '
            . 'برای خانواده‌م که سه خواب باشه و حتما پارکینگ و آسانسور داشته باشه و توی محله ولیعصر '
            . 'تبریز باشه چون بچه‌ها مدرسه‌شون اونجاست و بودجه‌م هم حداکثر سی میلیارد تومنه و اگه '
            . 'نوساز باشه خیلی بهتره ممنون میشم چند تا گزینه خوب نشونم بدید');

        $this->assertSame('search', $data['intent']);
        $this->assertNotEmpty($data['cards']);
        $this->assertSame('ولیعصر', $data['prefs']['neighborhood']);
        $this->assertSame(3, $data['prefs']['min_rooms']);
        $this->assertSame(30_000_000_000, $data['prefs']['max_price']);
        $this->assertContains('parking', $data['prefs']['features']);
        $this->assertContains('elevator', $data['prefs']['features']);
    }

    public function test_multi_question_answered_part_by_part(): void
    {
        $data = $this->ask('آپارتمان سه خواب در ولیعصر نشون بده؟ راستی کمیسیون خرید چقدره؟ ساعت کاری‌تون چنده؟');

        $this->assertSame('multi', $data['intent']);
        $this->assertStringContainsString('۱)', $data['reply']);
        $this->assertStringContainsString('۲)', $data['reply']);
        $this->assertStringContainsString('۳)', $data['reply']);
        $this->assertStringContainsString('کمیسیون', $data['reply']);
        $this->assertStringContainsString('شنبه تا پنجشنبه', $data['reply']);
        $this->assertNotEmpty($data['cards']);
    }

    public function test_preferences_remembered_queried_applied_and_forgotten(): void
    {
        $remember = $this->ask('یادت باشه بودجه‌م ۳۰ میلیارده و سه خواب در ولیعصر می‌خوام با پارکینگ');
        $this->assertSame('prefs', $remember['intent']);
        $this->assertSame(30_000_000_000, $remember['prefs']['max_price']);
        $this->assertSame('ولیعصر', $remember['prefs']['neighborhood']);
        $this->assertSame(3, $remember['prefs']['min_rooms']);
        $this->assertStringContainsString('یادم ماند', $remember['reply']);

        $query = $this->ask('ترجیحاتم چیه؟', $this->ctx($remember));
        $this->assertStringContainsString('ولیعصر', $query['reply']);
        $this->assertStringContainsString('۳۰ میلیارد', $query['reply']);

        $applied = $this->ask('طبق ترجیحاتم نشون بده', $this->ctx($query));
        $this->assertSame('search', $applied['intent']);
        $this->assertNotEmpty($applied['cards']);
        $this->assertSame('ولیعصر', $applied['filters']['neighborhood']);

        $forgotten = $this->ask('فراموش کن', $this->ctx($applied));
        $this->assertSame([], $forgotten['prefs']);
        $this->assertSame([], $forgotten['filters']);
    }

    public function test_in_chat_booking_creates_real_inquiry(): void
    {
        $search = $this->ask('املاک منتخب رو نشون بده');
        $this->assertGreaterThanOrEqual(2, count($search['cards']));
        $propertyId = $search['cards'][0]['id'];

        $step = $this->ask('اولی رو برای بازدید رزرو کن', $this->ctx($search));
        $this->assertSame('booking', $step['intent']);
        $this->assertSame('booking_name', $step['stage']);
        $this->assertSame($propertyId, $step['state']['booking']['property_id']);

        $step = $this->ask('امیر زینالی', $this->ctx($step));
        $this->assertSame('booking_phone', $step['stage']);

        $bad = $this->ask('12345', $this->ctx($step));
        $this->assertSame('booking_phone', $bad['stage']);
        $this->assertStringContainsString('معتبر نیست', $bad['reply']);

        $step = $this->ask('۰۹۱۲۳۴۵۶۷۸۹', $this->ctx($bad));
        $this->assertSame('booking_date', $step['stage']);
        $this->assertCount(8, $step['suggestions']); // 7 days + cancel

        $step = $this->ask('فردا', $this->ctx($step));
        $this->assertSame('booking_time', $step['stage']);
        $this->assertSame(now()->addDay()->toDateString(), $step['state']['booking']['visit_date']);

        $step = $this->ask('۱۶ تا ۱۸ عصر', $this->ctx($step));
        $this->assertSame('booking_confirm', $step['stage']);
        $this->assertStringContainsString('خلاصه رزرو', $step['reply']);

        $done = $this->ask('تأیید رزرو', $this->ctx($step));
        $this->assertSame('booking_done', $done['intent']);
        $this->assertSame('done', $done['stage']);
        $this->assertSame([], $done['state']);
        $this->assertTrue($done['ask_rating']);
        $this->assertStringContainsString('کد پیگیری', $done['reply']);

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $propertyId,
            'name' => 'امیر زینالی',
            'phone' => '09123456789',
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '16-18',
        ]);
        $this->assertSame('A-' . Inquiry::first()->id, $done['booking']['code']);
    }

    public function test_booking_one_shot_and_cancel(): void
    {
        $search = $this->ask('آپارتمان در رشدیه');
        $confirm = $this->ask(
            'اولی رو برای بازدید رزرو کن، اسمم سارا محمدی، شماره‌م 09129876543، پس‌فردا ساعت ۱۰ تا ۱۲',
            $this->ctx($search),
        );
        $this->assertSame('booking_confirm', $confirm['stage']);
        $this->assertSame('سارا محمدی', $confirm['state']['booking']['name']);
        $this->assertSame('09129876543', $confirm['state']['booking']['phone']);
        $this->assertSame('10-12', $confirm['state']['booking']['visit_time']);

        $cancelled = $this->ask('لغو رزرو', $this->ctx($confirm));
        $this->assertSame('booking_cancelled', $cancelled['intent']);
        $this->assertSame([], $cancelled['state']);
        $this->assertSame(0, Inquiry::count());
    }

    public function test_card_book_action_starts_booking(): void
    {
        $search = $this->ask('آپارتمان در ولیعصر');
        $action = collect($search['cards'][0]['actions'])->firstWhere('kind', 'book');
        $this->assertNotNull($action);
        $this->assertSame('CHAT', $action['method']);

        $step = $this->ask($action['message'], $this->ctx($search));
        $this->assertSame('booking', $step['intent']);
        $this->assertSame($search['cards'][0]['id'], $step['state']['booking']['property_id']);
    }

    public function test_compare_two_properties_side_by_side(): void
    {
        $search = $this->ask('املاک منتخب رو نشون بده');
        $compare = $this->ask('اولی و دومی رو مقایسه کن', $this->ctx($search));

        $this->assertSame('compare', $compare['intent']);
        $this->assertSame('comparing', $compare['stage']);
        $this->assertCount(2, $compare['compare']['properties']);
        $this->assertSame($search['cards'][0]['id'], $compare['compare']['properties'][0]['id']);
        $this->assertSame($search['cards'][1]['id'], $compare['compare']['properties'][1]['id']);

        $labels = array_column($compare['compare']['rows'], 'label');
        $this->assertContains('قیمت', $labels);
        $this->assertContains('قیمت هر متر', $labels);
        $this->assertContains('متراژ', $labels);
        $priceRow = collect($compare['compare']['rows'])->firstWhere('label', 'قیمت');
        $this->assertContains($priceRow['best'], [0, 1, null]);
        $this->assertContains('اولی رو برای بازدید رزرو کن', $compare['suggestions']);
        $this->assertCount(2, $compare['cards']);
    }

    public function test_loan_custom_terms_and_remembered_adjustment(): void
    {
        $loan = $this->ask('وام دو میلیاردی با نرخ بیست و سه درصد و مدت ده سال قسطش چقده؟');
        $this->assertSame('mortgage', $loan['intent']);
        $this->assertSame('loan', $loan['stage']);
        $this->assertSame(2_000_000_000, $loan['loan']['amount']);
        $this->assertEquals(23, $loan['loan']['rate']);
        $this->assertSame(10, $loan['loan']['years']);
        $this->assertGreaterThan(40_000_000, $loan['loan']['monthly']);
        $this->assertLessThan(45_000_000, $loan['loan']['monthly']);
        $this->assertEqualsWithDelta(
            $loan['loan']['monthly'] * 120,
            $loan['loan']['total'],
            120,
        );

        // Amount/term remembered: only the rate changes.
        $adjusted = $this->ask('با نرخ ۱۸ درصد حساب کن', $this->ctx($loan));
        $this->assertSame(2_000_000_000, $adjusted['loan']['amount']);
        $this->assertEquals(18, $adjusted['loan']['rate']);
        $this->assertLessThan($loan['loan']['monthly'], $adjusted['loan']['monthly']);

        $months = $this->ask('وام ۵۰۰ میلیونی ۱۲۰ ماهه قسطش چقدره؟');
        $this->assertSame(120, $months['loan']['months']);
    }

    public function test_question_logging_unanswered_and_report(): void
    {
        $this->ask('آپارتمان در ولیعصر');
        $this->ask('یه چیزی می‌خوام نمی‌دونم چی');
        $this->ask('شماره‌م 09123456789 آپارتمان در ولیعصر');

        $counts = BotAnalytics::questionCounts();
        $this->assertSame(3, $counts['total']);
        $this->assertSame(1, $counts['unanswered']);

        $unanswered = BotAnalytics::unanswered();
        $this->assertSame('یه چیزی می‌خوام نمی‌دونم چی', $unanswered[0]['question']);
        $this->assertSame('fallback', $unanswered[0]['intent']);

        // Phone numbers are masked in the log.
        $logged = DB::table('support_bot_events')->where('type', 'question')
            ->pluck('question')->implode(' ');
        $this->assertStringNotContainsString('09123456789', $logged);
        $this->assertStringContainsString('09•••', $logged);

        $this->get(route('support.report'))
            ->assertOk()
            ->assertSee('پرسش‌های بی‌پاسخ')
            ->assertSee('یه چیزی می‌خوام نمی‌دونم چی');

        $this->artisan('support:report')->assertExitCode(0);
    }

    public function test_stage_aware_chips_and_handoff_summary_with_prefs(): void
    {
        $greeting = $this->ask('سلام');
        $this->assertSame('start', $greeting['stage']);

        $search = $this->ask('املاک منتخب رو نشون بده');
        $this->assertSame('results', $search['stage']);
        $this->assertContains('اولی و دومی رو مقایسه کن', $search['suggestions']);
        $this->assertContains('اولی رو برای بازدید رزرو کن', $search['suggestions']);

        $remember = $this->ask('یادت باشه بودجه‌م ۲۰ میلیارده و سه خواب در ولیعصر می‌خوام');
        $handoff = $this->ask('با انسان صحبت کنم', $this->ctx($remember),
            ['بودجه‌م ۲۰ میلیارده', 'سه خواب در ولیعصر می‌خوام']);
        $this->assertSame('handoff', $handoff['intent']);
        $this->assertSame('handoff', $handoff['stage']);
        $this->assertStringContainsString('ترجیحات', $handoff['summary']);
        $this->assertStringContainsString('ولیعصر', $handoff['summary']);
        $this->assertDatabaseHas('support_bot_events', ['type' => 'handoff']);
    }

    public function test_dark_mode_sync_and_widget_assets(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="supportChat"', false)
            ->assertSee('دستیار قانون‌محور');

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('html[data-theme="dark"] .support-window', $css);
        $this->assertStringContainsString('.support-compare-table', $css);
        $this->assertStringContainsString('@keyframes supportOut', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);

        $js = file_get_contents(public_path('js/app.js'));
        $this->assertStringContainsString('MutationObserver', $js);
        $this->assertStringContainsString("attributeFilter: ['data-theme']", $js);
        $this->assertStringContainsString('renderCompareTable', $js);
        $this->assertStringContainsString('renderBookingCard', $js);
        // No voice feature in the support widget.
        $widget = substr($js, strpos($js, 'Support chat widget'));
        $this->assertStringNotContainsString('SpeechRecognition', $widget);
    }
}
