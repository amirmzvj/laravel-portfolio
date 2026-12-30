<?php

namespace Tests\Feature;

use App\Support\BotAnalytics;
use App\Support\SupportBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Support-bot v3: typo/synonym/English NLP, multi-intent, clarification,
 * conversational follow-ups, card actions, handoff, rating, analytics
 * and edge cases.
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
            'context' => ['filters' => $filters, 'history' => $history],
        ])->assertOk()->json();
    }

    public function test_typos_are_corrected(): void
    {
        $data = $this->ask('اپارتمان سه خواب در ولیعسر با پارکینک');

        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertContains('parking', $data['filters']['features']);
        $this->assertNotEmpty($data['cards']);
    }

    public function test_synonyms_and_mixed_english(): void
    {
        $data = $this->ask('apartment in valiasr with parking');
        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertContains('parking', $data['filters']['features']);
        $this->assertNotEmpty($data['cards']);

        $cheap = $this->ask('خونه ارزونتر نشون بده');
        $this->assertSame('cheapest', $cheap['filters']['sort']);
        $this->assertNotEmpty($cheap['cards']);
    }

    public function test_number_words_and_compound_budgets(): void
    {
        $this->assertSame(25_000_000_000, $this->ask('آپارتمان زیر بیست و پنج میلیارد')['filters']['max_price']);
        $this->assertSame(2_500_000_000, $this->ask('آپارتمان زیر ۲ میلیارد و ۵۰۰ میلیون')['filters']['max_price']);
        $this->assertSame(1, $this->ask('آپارتمان یه خواب در ولیعصر')['filters']['min_rooms']);
        $this->assertSame(3, $this->ask('آپارتمان سه تا خواب در رشدیه')['filters']['min_rooms']);
    }

    public function test_multi_intent_answers(): void
    {
        $data = $this->ask('کمیسیون و ساعت کاری چقدره؟');
        $this->assertSame('multi', $data['intent']);
        $this->assertStringContainsString('کمیسیون', $data['reply']);
        $this->assertStringContainsString('شنبه تا پنجشنبه', $data['reply']);

        $search = $this->ask('آپارتمان در ولیعصر نشون بده و ساعت کاری‌تون چنده؟');
        $this->assertSame('multi', $search['intent']);
        $this->assertNotEmpty($search['cards']);
        $this->assertStringContainsString('شنبه تا پنجشنبه', $search['reply']);
    }

    public function test_clarification_questions(): void
    {
        $vague = $this->ask('یه ملک می‌خوام');
        $this->assertSame('clarify', $vague['intent']);
        $this->assertTrue($vague['clarify']);
        $this->assertStringContainsString('خرید', $vague['reply']);

        $this->assertSame('clarify', $this->ask('اجاره')['intent']);
        $this->assertSame('clarify', $this->ask('قیمت چنده؟')['intent']);
    }

    public function test_context_follow_ups(): void
    {
        $first = $this->ask('آپارتمان در ولیعصر با پارکینگ');
        $this->assertContains('parking', $first['filters']['features']);
        $this->assertNotEmpty($first['filters']['last_ids']);

        $noParking = $this->ask('بدون پارکینگ', $first['filters']);
        $this->assertNotContains('parking', $noParking['filters']['features'] ?? []);

        $rooms = $this->ask('آپارتمان دو خواب در ولیعصر');
        $more = $this->ask('یه خواب بیشتر', $rooms['filters']);
        $this->assertSame(3, $more['filters']['min_rooms']);

        $budget = $this->ask('آپارتمان زیر ۱۰ میلیارد');
        $raised = $this->ask('بودجه رو بیشتر کن', $budget['filters']);
        $this->assertSame(12_500_000_000, $raised['filters']['max_price']);

        $otherHood = $this->ask('محله دیگه‌ای نشون بده', $first['filters']);
        $this->assertArrayNotHasKey('neighborhood', $otherHood['filters']);
        $this->assertSame('تبریز', $otherHood['filters']['city']);
    }

    public function test_cards_have_actions_and_favorite_action_works(): void
    {
        $data = $this->ask('آپارتمان در ولیعصر');
        $kinds = array_column($data['cards'][0]['actions'], 'kind');
        $this->assertContains('view', $kinds);
        $this->assertContains('call', $kinds);
        $this->assertContains('favorite', $kinds);
        $this->assertContains('compare', $kinds);

        $id = $data['cards'][0]['id'];
        $favoriteUrl = collect($data['cards'][0]['actions'])->firstWhere('kind', 'favorite')['url'];
        $this->postJson($favoriteUrl)
            ->assertOk()->assertJson(['ok' => true, 'active' => true]);
        $this->assertContains($id, session('favorites', []));
    }

    public function test_ordinal_favorite_detail_and_similar(): void
    {
        $first = $this->ask('املاک منتخب رو نشون بده');
        $this->assertGreaterThanOrEqual(2, count($first['cards']));
        $firstId = $first['cards'][0]['id'];

        $fav = $this->ask('اولی رو به علاقه‌مندی اضافه کن', $first['filters']);
        $this->assertSame('action_favorite', $fav['intent']);
        $this->assertContains($firstId, session('favorites', []));

        $detail = $this->ask('دومی رو توضیح بده', $first['filters']);
        $this->assertSame('detail', $detail['intent']);
        $this->assertCount(1, $detail['cards']);
        $this->assertSame($first['cards'][1]['title'], $detail['cards'][0]['title']);

        $hood = $this->ask('آپارتمان در ولیعصر');
        $similar = $this->ask('مشابه این‌ها رو نشون بده', $hood['filters']);
        $this->assertNotEmpty($similar['cards']);
        $this->assertNotContains($hood['cards'][0]['id'], array_column($similar['cards'], 'id'));
    }

    public function test_human_handoff_stores_summary(): void
    {
        $data = $this->ask('با انسان صحبت کنم', [], ['آپارتمان در ولیعصر می‌خوام', 'بودجه‌م ۱۰ میلیارده']);

        $this->assertSame('handoff', $data['intent']);
        $this->assertTrue($data['handoff']);
        $this->assertStringContainsString('ولیعصر', $data['summary']);
        $this->assertDatabaseHas('support_bot_events', ['type' => 'handoff']);
    }

    public function test_rating_and_intent_analytics(): void
    {
        $greeting = $this->ask('سلام');
        $this->assertSame('greeting', $greeting['intent']);
        $this->assertGreaterThanOrEqual(1, BotAnalytics::intentCounts()['greeting'] ?? 0);

        $thanks = $this->ask('ممنون');
        $this->assertTrue($thanks['ask_rating']);

        $this->postJson(route('support.rate'), ['rating' => 'up', 'intent' => 'thanks'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, BotAnalytics::ratingCounts()['up']);
        $this->assertDatabaseHas('support_bot_events', ['type' => 'rating', 'rating' => 'up']);
    }

    public function test_edge_cases(): void
    {
        $emoji = $this->ask('🏠');
        $this->assertNotEmpty($emoji['cards']);

        $this->assertSame('rating', $this->ask('👍')['intent']);

        $gibberish = $this->ask('asdfgh xyz');
        $this->assertSame('gibberish', $gibberish['intent']);
        $this->assertNotEmpty($gibberish['suggestions']);

        $bot = app(SupportBot::class);
        $this->assertSame('clarify', $bot->answer('')['intent']);
        $long = $bot->answer(str_repeat('سلام ', 300));
        $this->assertStringContainsString('طولانی بود', $long['reply']);

        // Honest rule-based labelling.
        $help = $this->ask('راهنما');
        $this->assertStringContainsString('قانون‌محور', $help['reply']);
        $this->assertSame(0, DB::table('support_bot_events')->where('type', 'intent')
            ->whereNull('intent')->count());
    }
}
