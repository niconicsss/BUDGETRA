<?php
namespace Tests\Feature\UI;

use App\Livewire\Traveler\MultiTripHub;
use App\Livewire\Traveler\SavedTrips;
use App\Models\SavingsGoal;
use App\Models\Trip;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Saved Trips, Savings Goals and Multi-Trip show cards while a tab has 1–2
 * items and switch to list rows once it reaches 3.
 */
class ListFormAtThreeTest extends TestCase
{
    use RefreshDatabase;

    private function trips(User $user, int $n): void
    {
        foreach (range(1, $n) as $i) {
            Trip::factory()->create([
                'user_id' => $user->id, 'destination' => "Place {$i}",
                'start_date' => now()->addMonths($i)->toDateString(),
                'end_date' => now()->addMonths($i)->addDays(3)->toDateString(),
                'budget_limit' => 20000, 'total_cost' => 15000,
            ]);
        }
    }

    public function test_saved_trips_two_are_cards(): void
    {
        $user = User::factory()->create();
        $this->trips($user, 2);

        Livewire::actingAs($user)->test(SavedTrips::class)
            ->assertDontSee('class="item-row', false)
            ->assertSee('perPage: 3', false);
    }

    public function test_saved_trips_three_are_rows_ten_per_page(): void
    {
        $user = User::factory()->create();
        $this->trips($user, 3);

        $html = Livewire::actingAs($user)->test(SavedTrips::class)->html();
        $this->assertSame(3, substr_count($html, 'class="item-row '));
        $this->assertStringContainsString('perPage: 10', $html);
        $this->assertStringContainsString('View Details', $html);
        $this->assertStringContainsString('Add Expense', $html);
    }

    public function test_multi_trip_switches_at_three(): void
    {
        $user = User::factory()->create();
        $this->trips($user, 2);
        Livewire::actingAs($user)->test(MultiTripHub::class)->assertDontSee('class="item-row', false);

        $this->trips($user, 1);
        $html = Livewire::actingAs($user)->test(MultiTripHub::class)->html();
        $this->assertSame(3, substr_count($html, 'class="item-row '));
        $this->assertStringContainsString('Compare', $html);
    }

    public function test_savings_goals_switch_at_three(): void
    {
        $user = User::factory()->create();
        UserProfile::create(['user_id' => $user->id]);
        $goal = fn () => SavingsGoal::create([
            'user_id' => $user->id,
            'trip_id' => Trip::factory()->create([
                'user_id' => $user->id,
                'start_date' => now()->addMonth()->toDateString(),
                'end_date' => now()->addMonth()->addDays(3)->toDateString(),
            ])->id,
            'goal_name' => 'Fund', 'target_amount' => 10000, 'current_savings' => 0, 'deadline' => '2030-12-31',
        ]);

        $goal(); $goal();
        $this->actingAs($user)->get('/savings')->assertOk()->assertDontSee('class="item-row"', false);

        $goal();
        $html = $this->actingAs($user)->get('/savings')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'class="item-row"'));
        $this->assertStringContainsString('Add Savings', $html);
    }
}
