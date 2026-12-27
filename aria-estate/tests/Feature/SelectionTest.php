<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_favorite_can_be_toggled_and_listed(): void
    {
        $property = Property::firstOrFail();

        $this->post(route('favorites.toggle', $property))
            ->assertRedirect()
            ->assertSessionHas('favorites', [$property->id]);

        $this->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('علاقه‌مندی‌ها')
            ->assertSee($property->title);

        // Toggling again removes it.
        $this->post(route('favorites.toggle', $property))
            ->assertSessionHas('favorites', []);

        $this->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('هنوز ملکی را نشان نکرده‌اید');
    }

    public function test_compare_accepts_up_to_three_properties(): void
    {
        $properties = Property::take(4)->get();

        foreach ($properties->take(3) as $property) {
            $this->post(route('compare.toggle', $property))->assertRedirect();
        }

        $this->assertSame(
            $properties->take(3)->pluck('id')->all(),
            session('compare')
        );

        // The fourth one does not fit.
        $this->post(route('compare.toggle', $properties[3]))
            ->assertSessionHas('notice');

        $this->assertCount(3, session('compare'));
        $this->assertNotContains($properties[3]->id, session('compare'));

        $this->get(route('compare.index'))
            ->assertOk()
            ->assertSee('مقایسه ملک‌ها')
            ->assertSee($properties[0]->title)
            ->assertSee('قیمت هر متر');
    }

    public function test_compare_item_can_be_removed_and_list_cleared(): void
    {
        $property = Property::firstOrFail();

        $this->post(route('compare.toggle', $property));
        $this->post(route('compare.toggle', $property))
            ->assertSessionHas('compare', []);

        $this->post(route('compare.toggle', $property));
        $this->post(route('compare.clear'));
        $this->assertNull(session('compare'));
    }

    public function test_listing_can_be_filtered_by_area_range(): void
    {
        $small = Property::orderBy('area')->firstOrFail();
        $large = Property::orderByDesc('area')->firstOrFail();
        $this->assertLessThan($large->area, $small->area);

        $this->get(route('properties.index', ['min_area' => $large->area]))
            ->assertOk()
            ->assertSee($large->title)
            ->assertDontSee($small->title);

        $this->get(route('properties.index', ['max_area' => $small->area]))
            ->assertOk()
            ->assertSee($small->title)
            ->assertDontSee($large->title);
    }

    public function test_listing_can_be_filtered_by_minimum_price(): void
    {
        $expensive = Property::where('transaction', 'sale')->orderByDesc('price')->firstOrFail();
        $cheap = Property::where('transaction', 'sale')->orderBy('price')->firstOrFail();
        $this->assertLessThan($expensive->price, $cheap->price);

        $this->get(route('properties.index', [
            'transaction' => 'sale',
            'min_price' => $expensive->price,
        ]))
            ->assertOk()
            ->assertSee($expensive->title)
            ->assertDontSee($cheap->title);
    }

    public function test_sale_detail_shows_loan_calculator_and_lightbox(): void
    {
        $sale = Property::where('transaction', 'sale')->firstOrFail();

        $this->get(route('properties.show', $sale))
            ->assertOk()
            ->assertSee('ماشین‌حساب اقساط')
            ->assertSee('lightbox', false);

        $rent = Property::where('transaction', 'rent')->firstOrFail();

        $this->get(route('properties.show', $rent))
            ->assertOk()
            ->assertDontSee('ماشین‌حساب اقساط');
    }
}
