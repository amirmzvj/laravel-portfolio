<?php

namespace Tests\Feature;

use App\Support\BotAnalytics;
use App\Support\SupportBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Support-bot v3: typo/synonym/English NLP, multi-intent, clarification,
 * conversational follow-ups, card actions (real cart), handoff, rating,
 * analytics and edge cases.
 */
class SupportBotV3Test extends TestCase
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

    public function test_typos_are_corrected(): void
    {
        $data = $this->ask('هدقون زیر ۵ میلیون');

        $this->assertNotEmpty($data['cards']);
        $this->assertStringContainsString('هدفون', $data['cards'][0]['title']);
    }

    public function test_synonyms_and_mixed_english(): void
    {
        $data = $this->ask('headphones under 5 million');
        $this->assertSame('هدفون', $data['filters']['q']);
        $this->assertSame(5_000_000, $data['filters']['max_price']);
        $this->assertNotEmpty($data['cards']);

        $earbuds = $this->ask('هندزفری ارزون');
        $this->assertSame('ایربادز', $earbuds['filters']['q']);
        $this->assertStringContainsString('ایربادز', $earbuds['cards'][0]['title']);
    }

    public function test_number_words_and_compound_budgets(): void
    {
        $this->assertSame(25_000_000, $this->ask('کفش زیر بیست و پنج میلیون')['filters']['max_price']);
        $this->assertSame(1_500_000, $this->ask('عطر زیر یک و نیم میلیون')['filters']['max_price']);

        $range = $this->ask('بین یک تا سه میلیون چی دارید؟');
        $this->assertSame(1_000_000, $range['filters']['min_price']);
        $this->assertSame(3_000_000, $range['filters']['max_price']);
    }

    public function test_multi_intent_answers(): void
    {
        $data = $this->ask('هزینه ارسال و کد تخفیف دارید؟');
        $this->assertSame('multi', $data['intent']);
        $this->assertStringContainsString('NOVA10', $data['reply']);
        $this->assertStringContainsString('رایگان', $data['reply']);

        $search = $this->ask('یه هدفون زیر ۵ میلیون می‌خوام و کد تخفیف دارید؟');
        $this->assertSame('multi', $search['intent']);
        $this->assertNotEmpty($search['cards']);
        $this->assertStringContainsString('NOVA10', $search['reply']);
    }

    public function test_clarification_questions(): void
    {
        $price = $this->ask('قیمت چنده؟');
        $this->assertSame('clarify', $price['intent']);
        $this->assertTrue($price['clarify']);

        $vague = $this->ask('یه کالا می‌خوام');
        $this->assertSame('clarify', $vague['intent']);
        $this->assertContains('کالای دیجیتال', $vague['suggestions']);
    }

    public function test_context_follow_ups(): void
    {
        $deals = $this->ask('تخفیف‌دارها رو نشون بده');
        $this->assertTrue($deals['filters']['only_discount']);
        $noDeals = $this->ask('بدون تخفیف', $deals['filters']);
        $this->assertFalse($noDeals['filters']['only_discount']);

        $budget = $this->ask('هدفون زیر ۳ میلیون');
        $raised = $this->ask('بودجه رو بیشتر کن', $budget['filters']);
        $this->assertSame(3_900_000, $raised['filters']['max_price']);

        $beauty = $this->ask('کالاهای زیبایی و سلامت');
        $this->assertSame('beauty', $beauty['filters']['category']);
        $other = $this->ask('دسته دیگه', $beauty['filters']);
        $this->assertNull($other['filters']['category']);
    }

    public function test_cards_have_actions_and_cart_action_works(): void
    {
        $data = $this->ask('هدفون زیر ۵ میلیون');
        $kinds = array_column($data['cards'][0]['actions'], 'kind');
        $this->assertContains('view', $kinds);
        $this->assertContains('add_to_cart', $kinds);
        $this->assertContains('favorite', $kinds);
        $this->assertContains('compare', $kinds);

        $id = $data['cards'][0]['id'];
        $cartUrl = collect($data['cards'][0]['actions'])->firstWhere('kind', 'add_to_cart')['url'];
        $this->postJson($cartUrl)->assertOk();
        $this->assertArrayHasKey($id, session('cart', []));
    }

    public function test_ordinal_add_to_cart_detail_and_similar(): void
    {
        $first = $this->ask('هدفون زیر ۵ میلیون');
        $firstId = $first['cards'][0]['id'];
        $this->assertNotEmpty($first['filters']['last_ids']);

        $added = $this->ask('اولی رو به سبد اضافه کن', $first['filters']);
        $this->assertSame('action_cart', $added['intent']);
        $this->assertArrayHasKey($firstId, session('cart', []));
        $this->assertStringContainsString('سبد', $added['reply']);

        $deals = $this->ask('تخفیف‌دارها رو نشون بده');
        $detail = $this->ask('دومی چیه؟', $deals['filters']);
        $this->assertSame('detail', $detail['intent']);
        $this->assertSame($deals['cards'][1]['title'], $detail['cards'][0]['title']);

        $similar = $this->ask('مشابه این‌ها رو نشون بده', $first['filters']);
        $this->assertNotEmpty($similar['cards']);
        $this->assertNotContains($firstId, array_column($similar['cards'], 'id'));
    }

    public function test_human_handoff_stores_summary(): void
    {
        $data = $this->ask('با انسان صحبت کنم', [], ['یه هدفون می‌خوام', 'بودجه‌م ۵ میلیونه']);

        $this->assertSame('handoff', $data['intent']);
        $this->assertTrue($data['handoff']);
        $this->assertStringContainsString('هدفون', $data['summary']);
        $this->assertDatabaseHas('support_bot_events', ['type' => 'handoff']);
    }

    public function test_rating_and_intent_analytics(): void
    {
        $greeting = $this->ask('سلام');
        $this->assertSame('greeting', $greeting['intent']);
        $this->assertStringContainsString('قانون‌محور', $greeting['reply']);
        $this->assertGreaterThanOrEqual(1, BotAnalytics::intentCounts()['greeting'] ?? 0);

        $thanks = $this->ask('ممنون');
        $this->assertTrue($thanks['ask_rating']);

        $this->postJson(route('support.rate'), ['rating' => 'down', 'intent' => 'thanks'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, BotAnalytics::ratingCounts()['down']);
    }

    public function test_edge_cases(): void
    {
        $this->assertSame('cart_help', $this->ask('🛒')['intent']);
        $this->assertSame('rating', $this->ask('👍')['intent']);

        $gibberish = $this->ask('asdfgh xyz');
        $this->assertSame('gibberish', $gibberish['intent']);
        $this->assertStringContainsString('پشتیبانی', $gibberish['reply']);

        $bot = app(SupportBot::class);
        $this->assertSame('clarify', $bot->answer('')['intent']);
        $long = $bot->answer(str_repeat('سلام ', 200));
        $this->assertStringContainsString('طولانی بود', $long['reply']);
    }
}
