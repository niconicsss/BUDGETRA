<?php
namespace Tests\Feature\Livewire;

use App\Livewire\Traveler\ItineraryManager;
use App\Models\Itinerary;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Removing an activity from the itinerary calendar takes its cost off the
 * trip's breakdown and total — what Saved Trips, the PDF and the savings
 * goal read.
 */
class ItineraryCostSyncTest extends TestCase
{
    use RefreshDatabase;

    private function trip(User $user): Trip
    {
        return Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date'   => now()->addWeek()->addDays(3)->toDateString(),
            'total_cost' => 10000,
            'summary_data' => [
                'transportation' => ['detail' => 'PAL', 'cost' => 6000],
                'accommodation'  => ['detail' => null, 'cost' => 0],
                'food'           => ['detail' => 'Cafe A, Cafe B', 'cost' => 1500, 'extra' => 1],
                'attractions'    => ['detail' => 'Fort', 'cost' => 2500, 'extra' => 1],
                'emergency_fund' => ['detail' => 'Safety buffer', 'cost' => 0],
            ],
        ]);
    }

    private function item(Trip $trip, string $title, array $cost): Itinerary
    {
        return $trip->itinerary()->create([
            'title' => $title, 'type' => 'Activity',
            'start_datetime' => $trip->start_date->copy()->setTime(9, 0),
        ] + $cost);
    }

    public function test_removing_a_picked_venue_takes_its_cost_and_name_off(): void
    {
        $user = User::factory()->create();
        $trip = $this->trip($user);
        $item = $this->item($trip, 'Lunch at Cafe A', ['cost' => 500, 'cost_category' => 'food', 'cost_source' => 'selection', 'cost_label' => 'Cafe A']);

        Livewire::actingAs($user)->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->set('selectedDate', $trip->start_date->toDateString())
            ->call('deleteItem', $item->id);

        $trip->refresh();
        $this->assertEquals(9500, (float) $trip->total_cost);
        $this->assertEquals(1000, $trip->summary_data['food']['cost']);
        $this->assertSame('Cafe B', $trip->summary_data['food']['detail']);
        $this->assertDatabaseMissing('itinerary', ['id' => $item->id]);
    }

    public function test_removing_a_suggested_activity_lowers_the_extra_count(): void
    {
        $user = User::factory()->create();
        $trip = $this->trip($user);
        $item = $this->item($trip, 'Yehliu Geopark', ['cost' => 800, 'cost_category' => 'attractions', 'cost_source' => 'ai']);

        $item->delete();

        $trip->refresh();
        $this->assertEquals(9200, (float) $trip->total_cost);
        $this->assertEquals(1700, $trip->summary_data['attractions']['cost']);
        $this->assertSame(0, $trip->summary_data['attractions']['extra']);
        $this->assertSame('Fort', $trip->summary_data['attractions']['detail']);
    }

    public function test_removing_both_flight_rows_clears_the_line(): void
    {
        $user = User::factory()->create();
        $trip = $this->trip($user);
        $share = ['cost' => 3000, 'cost_category' => 'transportation', 'cost_source' => 'selection'];
        $a = $this->item($trip, 'PAL arrival', $share);
        $b = $this->item($trip, 'PAL departure', $share);

        $a->delete();
        $this->assertSame('PAL', $trip->fresh()->summary_data['transportation']['detail']);
        $b->delete();

        $trip->refresh();
        $this->assertEquals(4000, (float) $trip->total_cost);
        $this->assertEquals(0, $trip->summary_data['transportation']['cost']);
        $this->assertNull($trip->summary_data['transportation']['detail']);
    }

    public function test_rows_without_a_cost_change_nothing(): void
    {
        $user = User::factory()->create();
        $trip = $this->trip($user);
        $this->item($trip, 'Walk around', [])->delete();

        $this->assertEquals(10000, (float) $trip->fresh()->total_cost);
    }

    public function test_the_pdf_shows_the_lower_total(): void
    {
        $user = User::factory()->create();
        $trip = $this->trip($user);
        $this->item($trip, 'Lunch at Cafe A', ['cost' => 500, 'cost_category' => 'food', 'cost_source' => 'selection', 'cost_label' => 'Cafe A'])->delete();

        // The PDF's cost table and total come from these two columns.
        $svc  = app(\App\Services\ReportService::class);
        $rows = (fn ($t) => $this->costRows($t))->call($svc, $trip->fresh());
        $food = collect($rows)->firstWhere('label', 'Food & Dining');
        $this->assertEquals(1000, $food['cost']);
        $this->assertSame('Cafe B', $food['detail']);
        $this->assertEquals(9500, (fn ($t) => $this->totals($t, 0))->call($svc, $trip->fresh())['estimated']);
    }
}
