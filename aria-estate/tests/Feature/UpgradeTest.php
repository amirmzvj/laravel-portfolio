<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Property;
use App\Support\Fa;
use App\Support\PriceEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_estimate_page_loads_with_neighborhoods(): void
    {
        $this->get(route('estimate'))
            ->assertOk()
            ->assertSee('ملکت چقدر می‌ارزه؟')
            ->assertSee('ولیعصر')
            ->assertSee('روش محاسبه');
    }

    public function test_price_estimate_uses_neighborhood_average(): void
    {
        // باغمیشه has two active sale listings in the seed data.
        $result = PriceEstimator::estimate('باغمیشه', 100, 2, Fa::jalaliYear(now()), 'apartment');

        $this->assertNotNull($result);
        $this->assertFalse($result['used_fallback']);
        $this->assertSame(2, $result['samples']);
        $this->assertGreaterThan(0, $result['avg_per_meter']);
        $this->assertLessThan($result['estimate'], $result['low']);
        $this->assertGreaterThan($result['estimate'], $result['high']);

        $this->get(route('estimate', [
            'neighborhood' => 'باغمیشه',
            'area' => 100,
            'rooms' => 2,
            'year_built' => Fa::jalaliYear(now()),
            'type' => 'apartment',
        ]))->assertOk()
            ->assertSee('بازه‌ی تخمینی قیمت')
            ->assertSee('فایل‌های فروشی محله‌ی باغمیشه');
    }

    public function test_price_estimate_falls_back_to_overall_average(): void
    {
        // ولیعصر has only one active sale listing, so the overall
        // average must be used; an unknown neighborhood too.
        foreach (['ولیعصر', 'محله ناموجود'] as $hood) {
            $result = PriceEstimator::estimate($hood, 120, 3, 1400, 'apartment');

            $this->assertNotNull($result);
            $this->assertTrue($result['used_fallback']);
            $this->assertSame(PriceEstimator::overallAvgPerMeter(), $result['avg_per_meter']);
            $this->assertGreaterThan(0, $result['estimate']);
        }

        // Newer and fancier properties estimate higher than older ones.
        $new = PriceEstimator::estimate('باغمیشه', 100, 2, Fa::jalaliYear(now()), 'penthouse');
        $old = PriceEstimator::estimate('باغمیشه', 100, 2, Fa::jalaliYear(now()) - 25, 'apartment');
        $this->assertGreaterThan($old['estimate'], $new['estimate']);
    }

    public function test_visit_booking_stores_date_and_time_and_confirms(): void
    {
        $property = Property::firstOrFail();
        $date = now()->addDays(2);

        $response = $this->post(route('properties.inquiry', $property), [
            'name' => 'سارا محمدی',
            'phone' => '09123456789',
            'visit_date' => $date->toDateString(),
            'visit_time' => '10-12',
        ]);

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertStringContainsString(
            Fa::jalaliDate($date),
            session('success')
        );
        $this->assertStringContainsString(Inquiry::VISIT_TIMES['10-12'], session('success'));

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $property->id,
            'visit_date' => $date->toDateString(),
            'visit_time' => '10-12',
        ]);
    }

    public function test_visit_booking_rejects_past_and_far_dates_and_bad_times(): void
    {
        $property = Property::firstOrFail();
        $base = ['name' => 'سارا محمدی', 'phone' => '09123456789'];

        $this->post(route('properties.inquiry', $property), $base + [
            'visit_date' => now()->subDay()->toDateString(),
            'visit_time' => '10-12',
        ])->assertSessionHasErrors('visit_date');

        $this->post(route('properties.inquiry', $property), $base + [
            'visit_date' => now()->addDays(8)->toDateString(),
            'visit_time' => '10-12',
        ])->assertSessionHasErrors('visit_date');

        $this->post(route('properties.inquiry', $property), $base + [
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '25-26',
        ])->assertSessionHasErrors('visit_time');

        $this->assertSame(0, Inquiry::count());
    }

    public function test_recently_viewed_is_tracked_and_shown(): void
    {
        [$first, $second] = Property::take(2)->get();

        $this->get(route('properties.show', $first))->assertOk();
        $this->assertSame([$first->id], session('recently_viewed'));

        // On the second property, the first one is listed as recently
        // viewed and the current one is excluded from the row.
        $this->get(route('properties.show', $second))
            ->assertOk()
            ->assertSee('اخیراً دیده‌اید')
            ->assertSee($first->title);
        $this->assertSame([$second->id, $first->id], session('recently_viewed'));

        // Home page shows the row too.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('اخیراً دیده‌اید')
            ->assertSee($second->title);

        // Re-viewing moves the property back to the front, no duplicates.
        $this->get(route('properties.show', $first))->assertOk();
        $this->assertSame([$first->id, $second->id], session('recently_viewed'));
    }

    public function test_home_neighborhood_map_shows_counts_and_avg_prices(): void
    {
        $stats = PriceEstimator::neighborhoodStats();
        $this->assertTrue($stats->has('ولیعصر'));
        $this->assertGreaterThan(0, $stats['ولیعصر']->total);
        $this->assertNotNull($stats['ولیعصر']->avg_per_meter);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('نقشه شماتیک است')
            ->assertSee('میانگین هر متر')
            ->assertSee('ولیعصر')
            ->assertSee(route('properties.index', ['q' => 'ولیعصر']), false);
    }

    public function test_detail_page_has_share_print_and_booking_controls(): void
    {
        $property = Property::firstOrFail();

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('کپی لینک')
            ->assertSee('اشتراک در تلگرام')
            ->assertSee('اشتراک در واتساپ')
            ->assertSee('چاپ بروشور')
            ->assertSee('print-brochure', false)
            ->assertSee('تاریخ بازدید')
            ->assertSee('ساعت بازدید')
            ->assertSee(Fa::jalaliDate(now()));
    }
}
