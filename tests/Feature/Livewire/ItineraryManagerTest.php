<?php
namespace Tests\Feature\Livewire;

use App\Livewire\Traveler\ItineraryManager;
use App\Models\Itinerary;
use App\Models\Moment;
use App\Models\MomentPhoto;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ItineraryManagerTest extends TestCase
{
    use RefreshDatabase;

    private function makeTrip(User $user): Trip
    {
        return Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays(3)->toDateString(),
        ]);
    }

    public function test_itinerary_page_loads(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/itinerary')->assertStatus(200);
    }

    public function test_component_mounts_with_first_trip(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->assertSet('selectedTripId', $trip->id);
    }

    public function test_can_open_add_pin_modal_for_an_ongoing_trip(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date'   => now()->addDay()->toDateString(),
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.0, 120.0)
            ->assertSet('showPinModal', true);
    }

    public function test_cannot_open_add_pin_modal_for_an_upcoming_trip(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date'   => now()->addWeek()->addDays(3)->toDateString(),
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.0, 120.0)
            ->assertSet('showPinModal', false);
    }

    public function test_cannot_open_add_pin_modal_for_a_completed_trip(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date'   => now()->subMonth()->addDays(3)->toDateString(),
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.0, 120.0)
            ->assertSet('showPinModal', false);
    }

    public function test_savePin_rejects_a_non_ongoing_trip_even_if_called_directly(): void
    {
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date'   => now()->addWeek()->addDays(3)->toDateString(),
        ]);

        // Bypasses openAddPinModal()'s own guard entirely — simulates a
        // request sent straight to savePin(), the scenario its own
        // server-side abort_if() is there to catch.
        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->set('pinPlaceName', 'Test Spot')
            ->set('pinVisitedDate', now()->toDateString())
            ->set('pinLat', 10.0)
            ->set('pinLng', 120.0)
            ->call('savePin')
            ->assertStatus(403);

        $this->assertDatabaseMissing('moments', ['trip_id' => $trip->id]);
    }

    public function test_selecting_trip_loads_days(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectTrip', $trip->id)
            ->assertSet('selectedTripId', $trip->id);
    }

    public function test_selecting_a_day(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        $date = now()->toDateString();
        Livewire::actingAs($user)
            ->test(ItineraryManager::class)
            ->call('selectDay', $date)
            ->assertSet('selectedDate', $date);
    }

    // ── Moments: travel pins ────────────────────────────────

    public function test_add_pin_creates_moment_with_coordinates(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.3157, 123.8854)
            ->assertSet('showPinModal', true)
            ->assertSet('pinModalMode', 'add')
            ->set('pinPlaceName', "Magellan's Cross")
            ->set('pinDescription', 'Historic landmark')
            ->set('pinVisitedDate', '2026-08-01')
            ->call('savePin')
            ->assertSet('showPinModal', false)
            ->assertDispatched('pin-saved');

        $this->assertDatabaseHas('moments', [
            'trip_id'    => $trip->id,
            'place_name' => "Magellan's Cross",
        ]);
        $moment = Moment::where('trip_id', $trip->id)->first();
        $this->assertEqualsWithDelta(10.3157, (float) $moment->lat, 0.0001);
        $this->assertEqualsWithDelta(123.8854, (float) $moment->lng, 0.0001);
    }

    public function test_add_pin_with_multiple_photos_stores_all_of_them(): void
    {
        Storage::fake('public');
        $user   = User::factory()->create();
        $trip   = $this->makeTrip($user);
        $photos = [UploadedFile::fake()->image('spot1.jpg'), UploadedFile::fake()->image('spot2.jpg')];

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.0, 123.0)
            ->set('pinPlaceName', 'Beach')
            ->set('pinVisitedDate', '2026-08-02')
            ->set('pinPhotos', $photos)
            ->call('savePin');

        $moment = Moment::where('trip_id', $trip->id)->first();
        $this->assertCount(2, $moment->photos);
        foreach ($moment->photos as $photo) {
            Storage::disk('public')->assertExists($photo->photo_path);
        }
    }

    public function test_remove_new_photo_before_saving_excludes_it(): void
    {
        Storage::fake('public');
        $user   = User::factory()->create();
        $trip   = $this->makeTrip($user);
        $photos = [UploadedFile::fake()->image('keep.jpg'), UploadedFile::fake()->image('drop.jpg')];

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('openAddPinModal', 10.0, 123.0)
            ->set('pinPlaceName', 'Beach')
            ->set('pinVisitedDate', '2026-08-02')
            ->set('pinPhotos', $photos)
            ->call('removeNewPhoto', 1) // drop the second selection
            ->assertCount('pinPhotos', 1)
            ->call('savePin');

        $moment = Moment::where('trip_id', $trip->id)->first();
        $this->assertCount(1, $moment->photos);
    }

    public function test_remove_existing_photo_deletes_file_and_row(): void
    {
        Storage::fake('public');
        $user   = User::factory()->create();
        $trip   = $this->makeTrip($user);
        $moment = Moment::create([
            'trip_id' => $trip->id, 'place_name' => 'Spot',
            'visited_date' => '2026-08-01', 'lat' => 10.0, 'lng' => 123.0,
        ]);
        $path = 'moment-photos/existing.jpg';
        Storage::disk('public')->put($path, 'fake-content');
        $photo = MomentPhoto::create(['moment_id' => $moment->id, 'photo_path' => $path]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('openEditPinModal', $moment->id)
            ->assertCount('pinExistingPhotos', 1)
            ->call('removeExistingPhoto', $photo->id)
            ->assertCount('pinExistingPhotos', 0);

        $this->assertDatabaseMissing('moment_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_edit_pin_updates_existing_moment(): void
    {
        $user   = User::factory()->create();
        $trip   = $this->makeTrip($user);
        $moment = Moment::create([
            'trip_id' => $trip->id, 'place_name' => 'Old Name',
            'visited_date' => '2026-08-01', 'lat' => 10.0, 'lng' => 123.0,
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('openEditPinModal', $moment->id)
            ->assertSet('pinModalMode', 'edit')
            ->assertSet('pinPlaceName', 'Old Name')
            ->set('pinPlaceName', 'New Name')
            ->call('savePin');

        $this->assertDatabaseHas('moments', ['id' => $moment->id, 'place_name' => 'New Name']);
        $this->assertDatabaseCount('moments', 1); // edit, not a duplicate insert
    }

    public function test_delete_pin_removes_moment_and_its_photos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        $path = 'moment-photos/test.jpg';
        Storage::disk('public')->put($path, 'fake-content');
        $moment = Moment::create([
            'trip_id' => $trip->id, 'place_name' => 'Spot', 'visited_date' => '2026-08-01',
            'lat' => 10.0, 'lng' => 123.0,
        ]);
        $photo = MomentPhoto::create(['moment_id' => $moment->id, 'photo_path' => $path]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id)
            ->call('confirmDeletePin', $moment->id)
            ->assertSet('pinToDelete', $moment->id)
            ->call('deletePin')
            ->assertDispatched('pin-deleted');

        $this->assertDatabaseMissing('moments', ['id' => $moment->id]);
        $this->assertDatabaseMissing('moment_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_pins_passed_to_map_are_ordered_by_visited_date(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        Moment::create(['trip_id' => $trip->id, 'place_name' => 'Second', 'visited_date' => '2026-08-05', 'lat' => 1, 'lng' => 1]);
        Moment::create(['trip_id' => $trip->id, 'place_name' => 'First',  'visited_date' => '2026-08-01', 'lat' => 2, 'lng' => 2]);

        $html = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('showTripOnMap', $trip->id) // drill into this trip's Moments map
            ->html();

        $firstPos  = strpos($html, 'First');
        $secondPos = strpos($html, 'Second');
        $this->assertNotFalse($firstPos);
        $this->assertNotFalse($secondPos);
        $this->assertLessThan($secondPos, $firstPos, 'Earlier visited_date should be serialized first for polyline ordering.');
    }

    public function test_cannot_edit_pin_belonging_to_another_users_trip(): void
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();
        $trip   = $this->makeTrip($owner);
        $moment = Moment::create([
            'trip_id' => $trip->id, 'place_name' => 'Secret',
            'visited_date' => '2026-08-01', 'lat' => 1, 'lng' => 1,
        ]);

        // $other has no trip selected that resolves to $trip (selectedTrip is
        // scoped to auth()->id()), so editing must no-op, not leak the data.
        Livewire::actingAs($other)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('openEditPinModal', $moment->id)
            ->assertSet('showPinModal', false)
            ->assertSet('pinPlaceName', '');
    }

    // selectedTripId is a public property, settable directly by a client
    // request without ever going through selectTrip()'s ownership check —
    // Livewire::set() is the standard way to simulate exactly that (it's
    // the same mechanism a wire:model binding or a hand-crafted request
    // uses). Confirms getEventsProperty()/getDayItemsProperty() can't be
    // used to read another traveler's itinerary this way.
    public function test_tampering_selected_trip_id_does_not_leak_another_users_itinerary(): void
    {
        $attacker = User::factory()->create();
        $victim   = User::factory()->create();
        $victimTrip = $this->makeTrip($victim);
        Itinerary::create([
            'trip_id' => $victimTrip->id, 'title' => 'VICTIM SECRET PLAN',
            'type' => 'Activity', 'start_datetime' => now()->addDay()->toDateString() . ' 19:00:00',
        ]);

        $component = Livewire::actingAs($attacker)
            ->test(ItineraryManager::class, ['tab' => 'itinerary'])
            ->set('selectedTripId', $victimTrip->id)
            ->set('showDayModal', true)
            ->set('selectedDate', now()->addDay()->toDateString());

        $component->assertDontSee('VICTIM SECRET PLAN');
        $this->assertEmpty($component->get('events'));
        $this->assertCount(0, $component->get('dayItems'));
    }

    // Same tampering vector as above, but against the destructive action —
    // confirms deleteItem() can't be used to delete another traveler's
    // itinerary item just by pointing selectedTripId at their trip.
    public function test_tampering_selected_trip_id_cannot_delete_another_users_itinerary_item(): void
    {
        $attacker = User::factory()->create();
        $victim   = User::factory()->create();
        $victimTrip = $this->makeTrip($victim);
        $victimItem = Itinerary::create([
            'trip_id' => $victimTrip->id, 'title' => 'Victim item',
            'type' => 'Activity', 'start_datetime' => now()->addDay()->toDateString() . ' 19:00:00',
        ]);

        Livewire::actingAs($attacker)
            ->test(ItineraryManager::class, ['tab' => 'itinerary'])
            ->set('selectedTripId', $victimTrip->id)
            ->call('deleteItem', $victimItem->id);

        $this->assertDatabaseHas('itinerary', ['id' => $victimItem->id]);
    }

    // Same tampering vector, against getInitialPinsProperty() (the trip
    // map's Moment pins) instead of the itinerary calendar.
    public function test_tampering_selected_trip_id_does_not_leak_another_users_moments(): void
    {
        $attacker = User::factory()->create();
        $victim   = User::factory()->create();
        $victimTrip = $this->makeTrip($victim);
        Moment::create([
            'trip_id' => $victimTrip->id, 'place_name' => 'Victim secret spot',
            'visited_date' => '2026-08-01', 'lat' => 1, 'lng' => 1,
        ]);

        $component = Livewire::actingAs($attacker)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('selectedTripId', $victimTrip->id)
            ->set('momentsMode', 'trip');

        $this->assertEmpty($component->get('initialPins'));
    }

    // ── Moments: destination overview map ───────────────────

    public function test_moments_tab_defaults_to_overview_mode(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->assertSet('momentsMode', 'overview');
    }

    public function test_moments_deep_link_with_trip_id_skips_straight_to_trip_mode(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $response = $this->actingAs($user)->get("/moments?trip_id={$trip->id}");

        // "Ongoing" alone isn't a reliable absence check — it also appears
        // inside the always-present initOverviewMap JS source. Check the
        // overview map's own wire:key instead, which only renders in overview mode.
        $response->assertStatus(200)
            ->assertSee('All Destinations')                       // trip-mode back button present
            ->assertDontSee('moments-overview-map', false);        // overview map div absent
    }

    public function test_show_trip_on_map_selects_trip_and_switches_to_trip_mode(): void
    {
        $user  = User::factory()->create();
        $trip1 = $this->makeTrip($user);
        $trip2 = $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->assertSet('momentsMode', 'overview')
            ->call('showTripOnMap', $trip2->id)
            ->assertSet('momentsMode', 'trip')
            ->assertSet('selectedTripId', $trip2->id);
    }

    public function test_back_to_overview_resets_mode(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('showTripOnMap', $trip->id)
            ->assertSet('momentsMode', 'trip')
            ->call('backToOverview')
            ->assertSet('momentsMode', 'overview');
    }

    public function test_overview_pins_includes_every_trip_with_correct_status(): void
    {
        $user = User::factory()->create();
        $past = Trip::factory()->create([
            'user_id' => $user->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date'   => now()->subDays(5)->toDateString(),
            'destination' => 'Cebu City',
        ]);
        $ongoing = Trip::factory()->create([
            'user_id' => $user->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date'   => now()->addDay()->toDateString(),
            'destination' => 'Bohol',
        ]);
        $upcoming = Trip::factory()->create([
            'user_id' => $user->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(15)->toDateString(),
            'destination' => 'Boracay',
        ]);

        $component    = Livewire::actingAs($user)->test(ItineraryManager::class, ['tab' => 'moments']);
        $overviewPins = collect($component->get('overviewPins'))->keyBy('id');

        $this->assertSame('past', $overviewPins[$past->id]['status']);
        $this->assertSame('active', $overviewPins[$ongoing->id]['status']);
        $this->assertSame('upcoming', $overviewPins[$upcoming->id]['status']);
        $this->assertEqualsWithDelta(10.3157, $overviewPins[$past->id]['lat'], 0.0001); // Cebu City coords
    }

    public function test_overview_pin_status_honors_manual_override_from_saved_trips_edit(): void
    {
        // Dates alone would compute "upcoming", but the traveler manually
        // set this trip's status to "active" via Saved Trips > Edit Trip.
        // Moments must reflect that override, not the raw date computation.
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'     => $user->id,
            'start_date'  => now()->addDays(10)->toDateString(),
            'end_date'    => now()->addDays(15)->toDateString(),
            'destination' => 'Boracay',
            'status'      => 'active',
        ]);

        $component    = Livewire::actingAs($user)->test(ItineraryManager::class, ['tab' => 'moments']);
        $overviewPins = collect($component->get('overviewPins'))->keyBy('id');

        $this->assertSame('active', $overviewPins[$trip->id]['status']);
    }

    public function test_itinerary_tab_still_shows_calendar_unaffected_by_moments_changes(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        $this->actingAs($user)->get('/itinerary')
            ->assertStatus(200)
            ->assertDontSee('All Destinations');
    }

    // ── Moments: overview map memory markers ────────────────

    public function test_all_moment_pins_includes_moments_from_every_trip(): void
    {
        $user  = User::factory()->create();
        $trip1 = $this->makeTrip($user);
        $trip2 = $this->makeTrip($user);
        $m1 = Moment::create(['trip_id' => $trip1->id, 'place_name' => 'Spot A', 'visited_date' => '2026-08-01', 'lat' => 1, 'lng' => 1]);
        $m2 = Moment::create(['trip_id' => $trip2->id, 'place_name' => 'Spot B', 'visited_date' => '2026-08-02', 'lat' => 2, 'lng' => 2]);

        $component = Livewire::actingAs($user)->test(ItineraryManager::class, ['tab' => 'moments']);
        $allMoments = collect($component->get('allMomentPins'))->keyBy('id');

        $this->assertSame($trip1->id, $allMoments[$m1->id]['trip_id']);
        $this->assertSame($trip2->id, $allMoments[$m2->id]['trip_id']);
    }

    public function test_open_add_pin_modal_from_overview_resolves_nearest_trip(): void
    {
        $user    = User::factory()->create();
        $boracay = $this->makeTrip($user);
        $boracay->update(['destination' => 'Boracay']); // [11.9674, 121.9248]
        $tokyo = $this->makeTrip($user);
        $tokyo->update(['destination' => 'Tokyo']); // [35.6762, 139.6503]

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('openAddPinModalFromOverview', 11.9, 121.9) // near Boracay, far from Tokyo
            ->assertSet('selectedTripId', $boracay->id)
            ->assertSet('showPinModal', true)
            ->assertSet('pinModalMode', 'add');
    }

    public function test_edit_pin_from_overview_focuses_the_moments_own_trip(): void
    {
        $user  = User::factory()->create();
        $trip1 = $this->makeTrip($user);
        $trip2 = $this->makeTrip($user);
        $moment = Moment::create([
            'trip_id' => $trip2->id, 'place_name' => 'Old Name',
            'visited_date' => '2026-08-01', 'lat' => 2, 'lng' => 2,
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip1->id) // simulate selectedTripId pointing elsewhere
            ->call('openEditPinModalFromOverview', $moment->id)
            ->assertSet('selectedTripId', $trip2->id)
            ->assertSet('pinModalMode', 'edit')
            ->assertSet('pinPlaceName', 'Old Name');
    }

    public function test_confirm_delete_pin_from_overview_focuses_the_moments_own_trip(): void
    {
        $user  = User::factory()->create();
        $trip1 = $this->makeTrip($user);
        $trip2 = $this->makeTrip($user);
        $moment = Moment::create([
            'trip_id' => $trip2->id, 'place_name' => 'Spot',
            'visited_date' => '2026-08-01', 'lat' => 2, 'lng' => 2,
        ]);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip1->id)
            ->call('confirmDeletePinFromOverview', $moment->id)
            ->assertSet('selectedTripId', $trip2->id)
            ->assertSet('pinToDelete', $moment->id);
    }

    public function test_edit_pin_from_overview_ignores_another_users_moment(): void
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();
        $trip   = $this->makeTrip($owner);
        $moment = Moment::create([
            'trip_id' => $trip->id, 'place_name' => 'Secret',
            'visited_date' => '2026-08-01', 'lat' => 1, 'lng' => 1,
        ]);
        $otherTrip = $this->makeTrip($other);

        Livewire::actingAs($other)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('openEditPinModalFromOverview', $moment->id)
            ->assertSet('selectedTripId', $otherTrip->id) // unchanged from mount()
            ->assertSet('showPinModal', false);
    }

    // ── Moments: entry data (day numbers, ordering, fields) ──

    public function test_moment_entries_computes_correct_day_numbers(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user); // start_date = today, end_date = today+3

        $dayOne   = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Arrival Spot', 'visited_date' => now()->toDateString(), 'lat' => 1, 'lng' => 1]);
        $dayThree = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Beach', 'visited_date' => now()->addDays(2)->toDateString(), 'lat' => 2, 'lng' => 2]);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id);

        $entries = collect($component->get('momentEntries'))->keyBy('id');

        $this->assertSame(1, $entries[$dayOne->id]['day_number']);
        $this->assertSame(3, $entries[$dayThree->id]['day_number']);
    }

    /**
     * A moment can be dated anything — savePin() only validates 'date', not
     * that it falls inside the trip. Counting from start_date is what gives a
     * correct Day 4, but one logged before the trip began would read "Day 0"
     * or "Day -8", which is why the numbering was once changed to rank the
     * dates instead. Clamping keeps both: no gap collapses, nothing goes below 1.
     */
    public function test_a_moment_dated_before_the_trip_never_shows_a_zero_or_negative_day(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user); // start_date = today

        $dayBefore = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Airport Hotel', 'visited_date' => now()->subDay()->toDateString(), 'lat' => 1, 'lng' => 1]);
        $wayBefore = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Packing', 'visited_date' => now()->subDays(8)->toDateString(), 'lat' => 2, 'lng' => 2]);
        $dayTwo    = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Beach', 'visited_date' => now()->addDay()->toDateString(), 'lat' => 3, 'lng' => 3]);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id);

        $entries = collect($component->get('momentEntries'))->keyBy('id');

        $this->assertSame(1, $entries[$dayBefore->id]['day_number']);
        $this->assertSame(1, $entries[$wayBefore->id]['day_number']);

        // And an in-window moment still counts from the start, not from
        // whichever moment happens to be earliest.
        $this->assertSame(2, $entries[$dayTwo->id]['day_number']);
    }

    public function test_moment_entries_ordered_by_visited_date(): void
    {
        $user    = User::factory()->create();
        $trip    = $this->makeTrip($user);
        $later   = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Later Spot', 'visited_date' => now()->addDays(2)->toDateString(), 'lat' => 1, 'lng' => 1]);
        $earlier = Moment::create(['trip_id' => $trip->id, 'place_name' => 'Earlier Spot', 'visited_date' => now()->toDateString(), 'lat' => 2, 'lng' => 2]);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id);

        $entries = $component->get('momentEntries');

        $this->assertSame('Earlier Spot', $entries[0]['place_name']);
        $this->assertSame('Later Spot', $entries[1]['place_name']);
    }

    public function test_moment_entries_includes_posted_at_and_photo_urls_fields(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);
        Moment::create(['trip_id' => $trip->id, 'place_name' => 'Spot', 'description' => 'Nice place', 'visited_date' => now()->toDateString(), 'lat' => 1, 'lng' => 1]);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('selectTrip', $trip->id);

        $entries = $component->get('momentEntries');

        $this->assertArrayHasKey('posted_at', $entries[0]);
        $this->assertArrayHasKey('photo_urls', $entries[0]);
        $this->assertSame('Nice place', $entries[0]['description']);
    }

    public function test_moment_entries_empty_when_user_has_no_trips(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(ItineraryManager::class, ['tab' => 'moments']);

        $this->assertSame([], $component->get('momentEntries'));
    }

    // ── Captura: the traveler's own picture picks ───────────
    // Captura is its own feature: nothing here should touch a Moment, a pin,
    // or moment_photos. Picks stay in Livewire's temporary upload storage.

    public function test_picking_pictures_fills_captura_photos(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [
                UploadedFile::fake()->image('siargao.jpg'),
                UploadedFile::fake()->image('bohol.png'),
            ])
            ->assertHasNoErrors()
            ->assertCount('capturaPhotos', 2);
    }

    public function test_a_non_image_is_refused_and_does_not_break_the_page(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [UploadedFile::fake()->create('itinerary.pdf', 120)]);

        $component->assertHasErrors(['capturaPhotos.0' => 'image']);

        // And it must be gone, not merely flagged: the panel draws thumbnails
        // with temporaryUrl(), which throws FileNotPreviewableException on a
        // non-image and takes the whole view down with it.
        $component->assertCount('capturaPhotos', 0);
        $component->assertOk();
    }

    public function test_a_picture_over_the_size_cap_is_refused(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        // Deliberately inside Livewire's own 12MB temp-upload ceiling: past
        // that it refuses the file outright and this rule never gets to speak.
        $tooBig = UploadedFile::fake()->image('huge.jpg')
            ->size(ItineraryManager::CAPTURA_MAX_KILOBYTES + 256);

        $this->assertLessThan(12288, ItineraryManager::CAPTURA_MAX_KILOBYTES + 256,
            'The oversize fixture has to stay under Livewire temp-upload cap, or Livewire rejects it first and this tests nothing.');

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [$tooBig])
            ->assertHasErrors(['capturaPhotos.0' => 'max']);
    }

    public function test_removing_a_picture_drops_the_right_one_and_reindexes(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [
                UploadedFile::fake()->image('first.jpg'),
                UploadedFile::fake()->image('second.jpg'),
                UploadedFile::fake()->image('third.jpg'),
            ])
            ->call('removeCapturaPhoto', 1);

        $component->assertCount('capturaPhotos', 2);

        // Re-indexed, not sparse: a gap here renders holes in the grid and
        // makes the next remove target the wrong picture.
        $remaining = $component->get('capturaPhotos');
        $this->assertSame([0, 1], array_keys($remaining));
        $this->assertSame('first.jpg', $remaining[0]->getClientOriginalName());
        $this->assertSame('third.jpg', $remaining[1]->getClientOriginalName());
    }

    public function test_clearing_drops_every_picked_picture(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ])
            ->call('clearCapturaPhotos')
            ->assertCount('capturaPhotos', 0);
    }

    public function test_captura_does_not_create_any_moment(): void
    {
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', [UploadedFile::fake()->image('loose.jpg')]);

        // The whole point of Captura being separate from Moments.
        $this->assertDatabaseCount('moments', 0);
        $this->assertDatabaseCount('moment_photos', 0);
    }

    // ── Captura: collage layouts ────────────────────────────

    /** Picks n fake images, which is what decides the layouts on offer. */
    private function pickCaptura(int $n): array
    {
        return array_map(
            fn (int $i) => UploadedFile::fake()->image("pick{$i}.jpg"),
            range(1, $n)
        );
    }

    public function test_a_layout_matching_the_picture_count_is_accepted(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(4))
            ->call('selectCapturaLayout', 'grid-2x2')
            ->assertSet('capturaLayout', 'grid-2x2');
    }

    public function test_a_layout_with_the_wrong_slot_count_is_refused(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        // Two pictures cannot fill a four-slot grid; the view disables this
        // option, but the action is reachable directly and must refuse it.
        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('selectCapturaLayout', 'grid-2x2')
            ->assertSet('capturaLayout', '');
    }

    public function test_an_unknown_layout_key_is_refused(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('selectCapturaLayout', 'spiral-of-doom')
            ->assertSet('capturaLayout', '');
    }

    public function test_removing_a_picture_drops_a_layout_that_no_longer_fits(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        // The bug this guards: a four-slot grid left holding three pictures
        // renders a visible hole, and only after a removal — easy to miss.
        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(4))
            ->call('selectCapturaLayout', 'grid-2x2')
            ->assertSet('capturaLayout', 'grid-2x2')
            ->call('removeCapturaPhoto', 0)
            ->assertSet('capturaLayout', '');
    }

    public function test_adding_pictures_past_the_layout_drops_it_too(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('selectCapturaLayout', 'two-cols')
            ->assertSet('capturaLayout', 'two-cols')
            ->set('capturaPhotos', $this->pickCaptura(5))
            ->assertSet('capturaLayout', '');
    }

    public function test_clearing_pictures_clears_the_layout(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(3))
            ->call('selectCapturaLayout', 'three-cols')
            ->call('clearCapturaPhotos')
            ->assertSet('capturaLayout', '');
    }

    public function test_only_layouts_matching_the_count_are_marked_as_fitting(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(3));

        $fitting = collect($component->get('capturaLayoutOptions'))
            ->where('fits', true)->pluck('key')->sort()->values()->all();

        // All six stay in the list — they are disabled, not hidden.
        $this->assertCount(6, $component->get('capturaLayoutOptions'));
        $this->assertSame(['one-top-two', 'three-cols'], $fitting);
    }

    public function test_five_or_more_pictures_fit_no_layout(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        // The gap the six reference layouts leave: they hold 2-4, but up to
        // CAPTURA_MAX_PHOTOS can be picked. The panel explains it; this pins
        // the fact that nothing silently matches.
        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(5));

        $this->assertEmpty(
            collect($component->get('capturaLayoutOptions'))->where('fits', true)
        );
    }

    public function test_downloading_without_a_layout_produces_nothing(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        // The header button is disabled in this state, but the action is
        // reachable directly and must refuse rather than render a bare grid.
        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(3))
            ->call('downloadCapturaCollage')
            ->assertNoFileDownloaded();
    }

    public function test_a_chosen_layout_downloads_a_jpeg(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(4))
            ->call('selectCapturaLayout', 'grid-2x2')
            ->call('downloadCapturaCollage')
            ->assertFileDownloaded('captura-collage-' . now()->format('Y-m-d') . '.jpg');
    }

    // ── Captura: generating a video ─────────────────────────

    private function skipWithoutFfmpeg(): void
    {
        if (!app(\App\Services\CapturaVideoService::class)->isAvailable()) {
            $this->markTestSkipped('ffmpeg is not installed on this machine.');
        }
    }

    public function test_the_duration_defaults_to_three_seconds(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->assertSet('capturaSeconds', 3);
    }

    public function test_an_unsupported_duration_falls_back_to_the_default(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaSeconds', 99)
            ->assertSet('capturaSeconds', 3);
    }

    public function test_the_stated_length_is_photos_times_seconds(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(3))
            ->set('capturaSeconds', 3)
            ->assertSet('capturaVideoLength', 9);
    }

    public function test_the_mode_defaults_to_collage(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->assertSet('capturaMode', 'collage');
    }

    public function test_the_video_card_selects_the_video_editor(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('setCapturaMode', 'video')
            ->assertSet('capturaMode', 'video');
    }

    public function test_the_collage_card_selects_the_collage_editor(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('setCapturaMode', 'video')
            ->call('setCapturaMode', 'collage')
            ->assertSet('capturaMode', 'collage');
    }

    public function test_an_unknown_mode_is_refused(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('setCapturaMode', 'slideshow')
            ->assertSet('capturaMode', 'collage');
    }

    public function test_the_video_editor_is_refused_without_ffmpeg(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        $this->app->instance(
            \App\Services\CapturaVideoService::class,
            new class extends \App\Services\CapturaVideoService {
                public function isAvailable(): bool
                {
                    return false;
                }
            }
        );

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->call('setCapturaMode', 'video')
            ->assertSet('capturaMode', 'collage');
    }

    public function test_switching_modes_keeps_the_pictures_and_the_layout(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('selectCapturaLayout', 'two-cols')
            ->call('setCapturaMode', 'video')
            ->call('setCapturaMode', 'collage');

        $component->assertSet('capturaLayout', 'two-cols');
        $this->assertCount(2, $component->get('capturaPhotos'));
    }

    public function test_switching_modes_keeps_a_generated_video(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo');

        $path = $component->get('capturaVideoPath');
        $this->assertNotSame('', $path);

        $component->call('setCapturaMode', 'collage')
            ->call('setCapturaMode', 'video')
            ->assertSet('capturaVideoPath', $path);
    }

    public function test_creating_a_video_stores_a_playable_file(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo');

        $path = $component->get('capturaVideoPath');

        $this->assertNotSame('', $path);
        Storage::disk('public')->assertExists($path);
    }

    /**
     * The whole reason the stored video is discarded on input changes: left
     * alone it keeps playing and downloading while silently disagreeing with
     * the pictures below it.
     */
    public function test_adding_a_picture_discards_the_video_and_its_file(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo');

        $path = $component->get('capturaVideoPath');
        $this->assertNotSame('', $path);

        $component->set('capturaPhotos', $this->pickCaptura(3));

        $component->assertSet('capturaVideoPath', '');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_a_picture_discards_the_video(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(3))
            ->call('createCapturaVideo')
            ->call('removeCapturaPhoto', 0);

        $component->assertSet('capturaVideoPath', '');
    }

    public function test_changing_the_duration_discards_the_video(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $component = Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo')
            ->set('capturaSeconds', 3);

        $component->assertSet('capturaVideoPath', '');
    }

    public function test_make_another_clears_the_video(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo')
            ->call('forgetCapturaVideo')
            ->assertSet('capturaVideoPath', '');
    }

    public function test_a_single_picture_creates_nothing(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(1))
            ->call('createCapturaVideo')
            ->assertSet('capturaVideoPath', '');
    }

    /** Nothing else would ever remove these; one per attempt would pile up. */
    public function test_old_videos_are_pruned_but_fresh_ones_are_kept(): void
    {
        $this->skipWithoutFfmpeg();

        $user = User::factory()->create();
        $this->makeTrip($user);

        $disk = Storage::disk('public');
        $disk->put('captura-videos/stale.mp4', 'old');
        $disk->put('captura-videos/recent.mp4', 'new');

        // Backdate one past the day-old cutoff.
        touch($disk->path('captura-videos/stale.mp4'), now()->subDays(2)->getTimestamp());

        Livewire::actingAs($user)
            ->test(ItineraryManager::class, ['tab' => 'moments'])
            ->set('capturaPhotos', $this->pickCaptura(2))
            ->call('createCapturaVideo');

        $disk->assertMissing('captura-videos/stale.mp4');
        $disk->assertExists('captura-videos/recent.mp4');
    }

    // ── The per-trip map's hint chip ────────────────────────────────

    public function test_a_trip_that_has_not_started_says_so_on_the_map(): void
    {
        // The notice used to be a paragraph above the map, where it read as
        // page furniture. It now sits over the map's lower-left corner, the
        // way the all-trips overview map already carried its own.
        $user = User::factory()->create();
        $trip = Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
        ]);

        $html = $this->actingAs($user)->get("/moments?trip_id={$trip->id}")->getContent();

        $this->assertStringContainsString('moments-trip-map-shell', $html);
        $this->assertStringContainsString('moments-float-hint', $html);
        $this->assertStringContainsString('moments can be added once it starts', $html);
        // The positive copy belongs to the ongoing case only.
        $this->assertStringNotContainsString('Click anywhere on the map to drop a pin', $html);
    }

    public function test_an_ongoing_trip_gets_the_invitation_in_the_same_chip(): void
    {
        // Same element, other branch — so the chip is not a dead-end that only
        // ever renders the negative case.
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);   // starts today => resolved_status 'active'

        $html = $this->actingAs($user)->get("/moments?trip_id={$trip->id}")->getContent();

        $this->assertStringContainsString('moments-float-hint', $html);
        $this->assertStringContainsString('Click anywhere on the map to drop a pin', $html);
        $this->assertStringNotContainsString('moments can be added once it starts', $html);
    }

    public function test_the_notice_sits_inside_the_map_shell_not_above_it(): void
    {
        // Ordering is the whole point: a chip rendered before the shell would
        // be back to being a paragraph above the map.
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        $html = $this->actingAs($user)->get("/moments?trip_id={$trip->id}")->getContent();

        $shell = strpos($html, 'moments-trip-map-shell');
        $hint  = strpos($html, 'moments-float-hint');

        $this->assertNotFalse($shell);
        $this->assertNotFalse($hint);
        $this->assertGreaterThan($shell, $hint, 'the hint escaped the map shell');
    }

    public function test_the_notice_cannot_swallow_a_map_click_or_cover_a_modal(): void
    {
        // Two separate hazards, both invisible until they bite:
        //   - clicking the map is how a pin is dropped, so the chip must not
        //     intercept a click meant for the map underneath it;
        //   - Leaflet stacks its controls at z-index 1000 and this page's pin
        //     modal is also 1000, so the chip has to outrank Leaflet without
        //     escaping to float over the modal. isolation:isolate is what
        //     keeps the raise local.
        $user = User::factory()->create();
        $trip = $this->makeTrip($user);

        // The rules live in style.css, not the view: moments.blade.php has two
        // mutually exclusive <style> blocks, one per mode, and the first cut of
        // this put them in the overview one while the markup was in trip mode —
        // so the chip rendered with no styling at all.
        $css = file_get_contents(public_path('css/style.css'));

        // Both shells open a stacking context, and both raise their chips.
        $this->assertStringContainsString(
            ".moments-trip-map-shell,
.moments-overview-shell { isolation: isolate; }",
            $css
        );
        $this->assertStringContainsString(
            ".moments-trip-map-shell .moments-float-chip,
"
            . ".moments-overview-shell .moments-float-chip { z-index: 1001; pointer-events: none; }",
            $css
        );
        // And the base chip classes must be reachable from trip mode too.
        $this->assertStringContainsString('.moments-float-hint {', $css);
        $this->assertStringContainsString('.moments-float-chip {', $css);
    }

    public function test_the_overview_map_notice_is_not_buried_under_the_tiles(): void
    {
        // The reported symptom was a notice that appeared only while zooming.
        // Leaflet stacks tile panes at z-index 400 and controls at 1000, and
        // .leaflet-container does not open a stacking context, so a chip with
        // z-index:auto paints UNDER the tiles however late it sits in the DOM.
        // A zoom animation re-transforms the panes and flashes it into view.
        // The chip must therefore carry an explicit z-index above Leaflet's.
        $user = User::factory()->create();
        Trip::factory()->create([
            'user_id'    => $user->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
        ]);

        $html = $this->actingAs($user)->get('/moments')->getContent();
        $css  = file_get_contents(public_path('css/style.css'));

        // Overview mode, no ongoing trip -> the notice renders.
        $this->assertStringContainsString('moments-overview-shell', $html);
        $this->assertStringContainsString(
            'No ongoing trips yet — moments can be added once a trip starts',
            $html
        );

        // ...and is raised above Leaflet rather than left at z-index:auto.
        $this->assertStringContainsString('.moments-overview-shell { isolation: isolate; }', $css);
        $this->assertStringContainsString(
            '.moments-overview-shell .moments-float-chip { z-index: 1001; pointer-events: none; }',
            $css
        );
    }

    public function test_an_ongoing_trip_flips_the_overview_notice(): void
    {
        $user = User::factory()->create();
        $this->makeTrip($user);   // starts today => ongoing

        $html = $this->actingAs($user)->get('/moments')->getContent();

        $this->assertStringContainsString('Click anywhere to post a Moment', $html);
        $this->assertStringNotContainsString(
            'No ongoing trips yet — moments can be added once a trip starts',
            $html
        );
    }
}
