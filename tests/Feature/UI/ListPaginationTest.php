<?php
namespace Tests\Feature\UI;

use App\Livewire\Traveler\AttractionBrowser;
use App\Livewire\Traveler\DestinationBrowser;
use App\Models\Attraction;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Destinations and attractions, traveler and admin, list 10 per page with
 * the Saved Trips pager (Prev, page numbers, Next).
 */
class ListPaginationTest extends TestCase
{
    use RefreshDatabase;

    /** 12 attractions named "Spot 01" … "Spot 12" (listed by name). */
    private function twelveAttractions(): void
    {
        foreach (range(1, 12) as $i) {
            Attraction::create([
                'name' => sprintf('Spot %02d', $i), 'destination' => 'Cebu City',
                'region' => 'local', 'category' => 'Nature', 'rating' => 4.5,
            ]);
        }
    }

    /** 12 planner cities, so the traveler list shows them. */
    private function twelveDestinations(): array
    {
        $names = array_slice(array_column(config('planner_cities.local'), 'name'), 0, 12);
        foreach ($names as $name) Destination::create(['name' => $name, 'country' => 'Philippines']);
        sort($names);

        return $names;
    }

    public function test_traveler_attractions_show_10_then_the_rest(): void
    {
        $this->twelveAttractions();

        Livewire::actingAs(User::factory()->create())->test(AttractionBrowser::class)
            ->assertSee('Spot 10')->assertDontSee('Spot 11')
            ->assertSee('class="tab-pager"', false)
            ->assertSee('Prev')->assertSee('Next')
            ->call('gotoPage', 2)
            ->assertSee('Spot 11')->assertSee('Spot 12')->assertDontSee('Spot 01');
    }

    public function test_a_new_search_starts_again_at_page_1(): void
    {
        $this->twelveAttractions();

        Livewire::actingAs(User::factory()->create())->test(AttractionBrowser::class)
            ->call('gotoPage', 2)
            ->set('search', 'Spot 0')
            ->assertSee('Spot 01')->assertSee('Spot 09');
    }

    public function test_no_pager_when_everything_fits_on_one_page(): void
    {
        Attraction::create(['name' => 'Kawasan Falls', 'destination' => 'Cebu City', 'region' => 'local', 'category' => 'Nature', 'rating' => 4.5]);

        Livewire::actingAs(User::factory()->create())->test(AttractionBrowser::class)
            ->assertSee('Kawasan Falls')->assertDontSee('class="tab-pager"', false);
    }

    public function test_traveler_destinations_show_10_per_page(): void
    {
        $names = $this->twelveDestinations();

        Livewire::actingAs(User::factory()->create())->test(DestinationBrowser::class)
            ->assertSee($names[9])->assertDontSee($names[11])
            ->assertSee('class="tab-pager"', false)
            ->call('gotoPage', 2)
            ->assertSee($names[10])->assertSee($names[11]);
    }

    public function test_admin_attractions_show_10_per_page(): void
    {
        $this->twelveAttractions();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/attractions')->assertOk()
            ->assertSee('Spot 10')->assertDontSee('Spot 11')
            ->assertSee('class="tab-pager"', false);

        $this->actingAs($admin)->get('/admin/attractions?page=2')->assertOk()
            ->assertSee('Spot 11')->assertDontSee('Spot 10');
    }

    public function test_admin_destinations_show_10_per_page(): void
    {
        foreach (range(1, 12) as $i) Destination::create(['name' => sprintf('Place %02d', $i), 'country' => 'Philippines']);
        $admin = User::factory()->admin()->create();

        $html = $this->actingAs($admin)->get('/admin/destinations')->assertOk()->getContent();
        preg_match_all('/Place (\d\d)/', strip_tags($html), $m);
        $this->assertCount(10, array_unique($m[1]));
        $this->assertStringContainsString('class="tab-pager"', $html);

        $this->actingAs($admin)->get('/admin/destinations?page=2')->assertOk()
            ->assertSee('Place 11')->assertSee('Place 12');
    }

    public function test_long_lists_shorten_the_page_numbers(): void
    {
        foreach (range(1, 95) as $i) {
            Attraction::create(['name' => sprintf('Spot %03d', $i), 'destination' => 'Cebu City', 'region' => 'local', 'category' => 'Nature', 'rating' => 4]);
        }

        // 10 pages, on page 5: 1 2 … 4 5 6 … 9 10
        $html = Livewire::actingAs(User::factory()->create())->test(AttractionBrowser::class)
            ->call('gotoPage', 5)->html();
        $this->assertSame(2, substr_count($html, 'class="tab-pager-gap"'));
        $this->assertStringContainsString('aria-current="page">5</span>', $html);
    }
}
