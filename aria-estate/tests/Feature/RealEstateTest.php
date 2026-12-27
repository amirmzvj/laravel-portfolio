<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealEstateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_loads_and_shows_a_seeded_property(): void
    {
        $property = Property::featured()->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('آریا استیت')
            ->assertSee($property->title);
    }

    public function test_property_listing_can_be_filtered_by_transaction(): void
    {
        $sale = Property::where('transaction', 'sale')->firstOrFail();
        $rent = Property::where('transaction', 'rent')->firstOrFail();

        $this->get(route('properties.index', ['transaction' => 'rent']))
            ->assertOk()
            ->assertSee($rent->title)
            ->assertDontSee($sale->title);
    }

    public function test_property_listing_search_by_neighborhood(): void
    {
        $this->get(route('properties.index', ['q' => 'ولیعصر']))
            ->assertOk()
            ->assertSee('ولیعصر');
    }

    public function test_property_detail_page_loads(): void
    {
        $property = Property::firstOrFail();

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee('رزرو بازدید');
    }

    public function test_visit_inquiry_is_stored(): void
    {
        $property = Property::firstOrFail();

        $this->post(route('properties.inquiry', $property), [
            'name' => 'علی رضایی',
            'phone' => '09123456789',
            'message' => 'برای بازدید آخر هفته هماهنگ کنیم.',
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '16-18',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $property->id,
            'name' => 'علی رضایی',
            'phone' => '09123456789',
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '16-18',
        ]);
        $this->assertSame(1, Inquiry::count());
    }

    public function test_inquiry_validates_phone_number(): void
    {
        $property = Property::firstOrFail();

        $this->post(route('properties.inquiry', $property), [
            'name' => 'علی رضایی',
            'phone' => '12345',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(0, Inquiry::count());
    }

    public function test_agents_about_and_contact_pages_load(): void
    {
        $this->get(route('agents.index'))->assertOk()->assertSee('مشاوران');
        $this->get(route('about'))->assertOk()->assertSee('درباره');
        $this->get(route('contact'))->assertOk()->assertSee('تماس');
    }

    public function test_contact_form_stores_inquiry_without_property(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'سارا رضایی',
            'phone' => '09129876543',
            'message' => 'برای فروش آپارتمانم در رشدیه مشاوره می‌خواهم.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('inquiries', [
            'property_id' => null,
            'name' => 'سارا رضایی',
        ]);
    }
}
