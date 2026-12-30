<?php

namespace Tests\Feature;

use App\Models\Property;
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
        $response = $this->postJson(route('support.ask'), [
            'message' => $message,
            'context' => ['filters' => $filters],
        ]);

        $response->assertOk()
            ->assertJsonStructure(['reply', 'suggestions', 'cards', 'links', 'filters']);

        return $response->json();
    }

    public function test_endpoint_validates_message(): void
    {
        $this->postJson(route('support.ask'), [])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson(route('support.ask'), ['message' => ''])->assertUnprocessable();
        $this->postJson(route('support.ask'), ['message' => str_repeat('ا', 1001)])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_greeting_offers_help_and_suggestions(): void
    {
        $data = $this->ask('سلام');

        $this->assertStringContainsString('سلام', $data['reply']);
        $this->assertNotEmpty($data['suggestions']);
        $this->assertSame([], $data['cards']);
    }

    public function test_neighborhood_and_budget_search_returns_real_cards(): void
    {
        $data = $this->ask('آپارتمان سه خواب در ولیعصر زیر ۳۰ میلیارد');

        $this->assertNotEmpty($data['cards']);
        $this->assertLessThanOrEqual(3, count($data['cards']));
        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertSame(30_000_000_000, $data['filters']['max_price']);
        foreach ($data['cards'] as $card) {
            $this->assertArrayHasKey('title', $card);
            $this->assertArrayHasKey('subtitle', $card);
            $this->assertArrayHasKey('price', $card);
            $this->assertArrayHasKey('image', $card);
            $this->assertStringContainsString('/properties/', $card['url']);
        }
        // A link to the filtered listing is offered.
        $this->assertNotEmpty($data['links']);
        $this->assertStringContainsString('/properties', $data['links'][0]['url']);
    }

    public function test_arabic_characters_and_digits_are_normalized(): void
    {
        // Arabic ي/ك and Arabic-Indic digits must parse like Persian.
        $data = $this->ask('اپارتمان سه خواب در وليعصر زير ٣٠ ميليارد');

        $this->assertNotEmpty($data['cards']);
        $this->assertSame('ولیعصر', $data['filters']['neighborhood']);
        $this->assertSame(30_000_000_000, $data['filters']['max_price']);
    }

    public function test_rent_intent_parses_monthly_rent_budget(): void
    {
        $data = $this->ask('اجاره سه‌خواب در رشدیه تا ۷۰ میلیون');

        $this->assertSame('rent', $data['filters']['transaction']);
        $this->assertSame(70_000_000, $data['filters']['max_rent']);
        $this->assertNotEmpty($data['cards']);
        $this->assertStringContainsString('رشدیه', $data['cards'][0]['title']);
    }

    public function test_type_rooms_area_and_feature_filters(): void
    {
        $data = $this->ask('ویلا در ائل گلی بالای ۳۰۰ متر با پارکینگ');

        $this->assertSame('villa', $data['filters']['type']);
        $this->assertSame('ائل‌گلی', $data['filters']['neighborhood']);
        $this->assertSame(300, $data['filters']['min_area']);
        $this->assertContains('parking', $data['filters']['features']);
        $this->assertNotEmpty($data['cards']);
    }

    public function test_cheapest_and_featured_intents(): void
    {
        $cheapest = $this->ask('ارزان‌ترین ملک چیه؟');
        $this->assertSame('cheapest', $cheapest['filters']['sort']);
        // The furnished Valiasr rental has the lowest upfront amount.
        $this->assertStringContainsString('ولیعصر', $cheapest['cards'][0]['title']);

        $featured = $this->ask('املاک منتخب رو نشون بده');
        $this->assertTrue($featured['filters']['featured']);
        $this->assertCount(3, $featured['cards']);
    }

    public function test_visit_and_estimate_intents(): void
    {
        $visit = $this->ask('رزرو بازدید چطوره؟');
        $this->assertStringContainsString('رزرو بازدید', $visit['reply']);
        $this->assertStringContainsString('۷ روز', $visit['reply']);

        $estimate = $this->ask('ملک ۱۲۰ متری در باغمیشه چقدر می‌ارزه؟');
        $this->assertStringContainsString('می‌ارزد', $estimate['reply']);
        $this->assertStringContainsString('میلیارد', $estimate['reply']);
        $this->assertNotEmpty($estimate['links']);
    }

    public function test_mortgage_and_affordability_calculations(): void
    {
        $loan = $this->ask('وام ۲ میلیاردی ۱۰ ساله قسطش چقدره؟');
        $this->assertStringContainsString('قسط ماهانه', $loan['reply']);
        $this->assertStringContainsString('۳۶', $loan['reply']);

        $afford = $this->ask('ماهانه ۳۰ میلیون قسط می‌تونم بدم، چقدر وام می‌گیرم؟');
        $this->assertStringContainsString('وام می‌توانید بگیرید', $afford['reply']);
        $this->assertStringContainsString('میلیارد', $afford['reply']);
    }

    public function test_commission_selling_contact_and_hours_intents(): void
    {
        $this->assertStringContainsString('کمیسیون', $this->ask('کمیسیون خرید چقدره؟')['reply']);
        $this->assertStringContainsString('کارشناسی', $this->ask('می‌خوام ملکم رو بفروشم')['reply']);

        $contact = $this->ask('شماره تماس مشاور ولیعصر رو بده');
        $this->assertStringContainsString('۰۴۱', $contact['reply']);
        $this->assertStringContainsString('آرش کریمی', $contact['reply']);

        $this->assertStringContainsString('شنبه تا پنجشنبه', $this->ask('ساعت کاری‌تون چنده؟')['reply']);
        $this->assertStringContainsString('مقایسه', $this->ask('علاقه‌مندی و مقایسه چطور کار می‌کنه؟')['reply']);
    }

    public function test_price_per_meter_and_neighborhood_list_intents(): void
    {
        $ppm = $this->ask('قیمت هر متر ولیعصر چنده؟');
        $this->assertStringContainsString('میانگین قیمت هر متر', $ppm['reply']);
        $this->assertStringContainsString('ولیعصر', $ppm['reply']);

        $hoods = $this->ask('چه محله‌هایی ملک دارید؟');
        $this->assertStringContainsString('رشدیه', $hoods['reply']);
        $this->assertStringContainsString('فرشته', $hoods['reply']);
    }

    public function test_fallback_has_suggestions_and_escalation(): void
    {
        $data = $this->ask('یه چیزی می‌خوام نمی‌دونم چی');

        $this->assertNotEmpty($data['suggestions']);
        $this->assertStringContainsString('۰۴۱', $data['reply']);
        $urls = array_column($data['links'], 'url');
        $this->assertTrue(collect($urls)->contains(fn ($url) => str_contains($url, '/contact')));
    }

    public function test_filters_round_trip_for_follow_ups(): void
    {
        $first = $this->ask('آپارتمان در تبریز زیر ۱۲ میلیارد');
        $this->assertSame('تبریز', $first['filters']['city']);
        $this->assertSame(12_000_000_000, $first['filters']['max_price']);

        // «ارزان‌ترش» keeps the previous search and only re-sorts.
        $cheaper = $this->ask('ارزان‌ترش رو نشون بده', $first['filters']);
        $this->assertSame('cheapest', $cheaper['filters']['sort']);
        $this->assertSame('تبریز', $cheaper['filters']['city']);
        $this->assertSame(12_000_000_000, $cheaper['filters']['max_price']);
        $this->assertNotEmpty($cheaper['cards']);

        // «فقط تهران» switches city and drops the old neighborhood.
        $tehran = $this->ask('فقط تهران', $first['filters']);
        $this->assertSame('تهران', $tehran['filters']['city']);
        $this->assertArrayNotHasKey('neighborhood', $tehran['filters']);

        // Reset clears the context.
        $reset = $this->ask('حذف فیلترها', $first['filters']);
        $this->assertArrayNotHasKey('max_price', $reset['filters']);
    }

    public function test_user_html_is_not_reflected_unescaped(): void
    {
        $data = $this->ask('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $data['reply']);
        $this->assertStringNotContainsString('alert(1)', $data['reply']);
    }

    public function test_no_exact_match_relaxes_and_still_shows_cards(): void
    {
        $data = $this->ask('آپارتمان در زعفرانیه زیر ۵ میلیارد');

        $this->assertStringContainsString('نزدیک‌ترین گزینه‌ها', $data['reply']);
        $this->assertNotEmpty($data['cards']);
    }

    public function test_neighborhood_price_signal_uses_real_average(): void
    {
        $cheap = Property::create([
            'title' => 'ملک آزمایشی ارزان', 'slug' => 'signal-cheap', 'transaction' => 'sale',
            'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'محله آزمایشی',
            'price' => 5_000_000_000, 'area' => 100, 'rooms' => 2, 'status' => 'active',
        ]);
        Property::create([
            'title' => 'ملک آزمایشی گران', 'slug' => 'signal-expensive', 'transaction' => 'sale',
            'type' => 'apartment', 'city' => 'تبریز', 'neighborhood' => 'محله آزمایشی',
            'price' => 10_000_000_000, 'area' => 100, 'rooms' => 2, 'status' => 'active',
        ]);

        $signal = $cheap->neighborhoodPriceSignal();
        $this->assertNotNull($signal);
        $this->assertSame(75_000_000, $signal['avg_per_meter']);
        $this->assertSame(-33, $signal['diff_percent']);
        $this->assertSame('below', $signal['tone']);
        $this->assertStringContainsString('پایین‌تر از میانگین محله', $signal['label']);

        // Rentals have no price-per-metre signal.
        $rent = Property::where('transaction', 'rent')->firstOrFail();
        $this->assertNull($rent->neighborhoodPriceSignal());
    }

    public function test_pages_include_chat_faq_affordability_and_signal(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('supportChat', false)
            ->assertSee('دستیار آریا')
            ->assertSee('پرسش‌های متداول')
            ->assertSee('FAQPage', false)
            ->assertSee('RealEstateAgent', false)
            ->assertSee('og:title', false);

        $this->get(route('estimate'))
            ->assertOk()
            ->assertSee('توان خرید شما')
            ->assertSee('affordCalc', false);

        $sale = Property::where('transaction', 'sale')->get()
            ->first(fn (Property $property) => $property->neighborhoodPriceSignal() !== null);
        $this->assertNotNull($sale);
        $this->get(route('properties.show', $sale))
            ->assertOk()
            ->assertSee('میانگین')
            ->assertSee('lightboxPlay', false)
            ->assertSee('og:image', false);
    }

    public function test_listing_supports_bot_link_filters_and_cheapest_sort(): void
    {
        $this->get(route('properties.index', ['neighborhood' => 'ولیعصر', 'parking' => 1]))
            ->assertOk()
            ->assertSee('ولیعصر');

        $this->get(route('properties.index', ['sort' => 'cheapest']))->assertOk();
        $this->get(route('properties.index', ['sort' => 'expensive']))->assertOk();
        $this->get(route('properties.index', ['max_rent' => 50_000_000, 'transaction' => 'rent']))
            ->assertOk()
            ->assertSee('ولیعصر');
    }
}
