<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Itinerary extends Model
{
    protected $table = 'itinerary';

    protected $fillable = [
        'trip_id', 'title', 'type',
        'start_datetime', 'end_datetime', 'location', 'notes',
        'cost', 'cost_category', 'cost_source', 'cost_label',
    ];

    protected function casts(): array
    {
        return [
            'start_datetime' => 'datetime',
            'end_datetime'   => 'datetime',
            'cost'           => 'float',
        ];
    }

    public function trip() { return $this->belongsTo(Trip::class); }

    /**
     * Removing a row the planner priced takes its cost back off the trip's
     * breakdown (summary_data) and total_cost. Saved Trips, the trip PDF and
     * the savings goal all read those two, so they stay in step with the
     * calendar. Only fires for model deletes: delete rows one by one
     * (->each->delete()), not with a bulk query delete.
     */
    protected static function booted(): void
    {
        static::deleted(function (Itinerary $item) {
            if (!$item->cost_category) return;

            DB::transaction(function () use ($item) {
                $trip = Trip::whereKey($item->trip_id)->lockForUpdate()->first();
                if (!$trip) return; // the trip itself is being deleted

                $cost = (float) ($item->cost ?? 0);
                $key  = $item->cost_category;
                $data = $trip->summary_data ?? [];

                if (isset($data[$key])) {
                    $row = $data[$key];
                    $row['cost'] = max(0, round((float) ($row['cost'] ?? 0) - $cost, 2));

                    // The "+N more from suggested itinerary" count.
                    if ($item->cost_source === 'ai' && in_array($key, ['food', 'attractions'], true)) {
                        $row['extra'] = max(0, (int) ($row['extra'] ?? 0) - 1);
                    }

                    $sameStillThere = fn () => $trip->itinerary()
                        ->where('cost_category', $key)
                        ->where('cost_label', $item->cost_label)
                        ->exists();

                    // A picked venue/attraction leaves the comma list once its
                    // last row is gone.
                    if ($item->cost_source === 'selection' && $item->cost_label
                        && in_array($key, ['food', 'attractions'], true) && !$sameStillThere()) {
                        $names = array_map('trim', explode(',', (string) ($row['detail'] ?? '')));
                        $names = array_values(array_filter($names, fn ($n) => $n !== '' && $n !== $item->cost_label));
                        $row['detail'] = $names ? implode(', ', $names) : null;
                    }

                    // Flight or hotel: once nothing in that line is left on
                    // the calendar and it costs nothing, drop its description
                    // so the empty line disappears from the summary.
                    if (in_array($key, ['transportation', 'accommodation'], true) && $row['cost'] <= 0
                        && !$trip->itinerary()->where('cost_category', $key)->exists()) {
                        $row['detail'] = null;
                    }

                    $data[$key] = $row;
                }

                $trip->summary_data = $data;
                if ($trip->total_cost !== null) {
                    $trip->total_cost = max(0, round((float) $trip->total_cost - $cost, 2));
                }
                $trip->save();
            });
        });
    }
}
