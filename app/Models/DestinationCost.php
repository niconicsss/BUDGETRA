<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationCost extends Model
{
    /**
     * The trip estimator still scales its budget by `multiplier`, but admins
     * no longer type it — it follows from the cost level they pick.
     */
    public const LEVEL_MULTIPLIERS = [
        'Budget-friendly' => 0.800,
        'Moderate'        => 1.000,
        'Pricey'          => 1.200,
        'Very Expensive'  => 1.500,
    ];

    protected $fillable = [
        'destination', 'category', 'cost_level',
        'multiplier', 'image_url', 'description',
        'hotel_avg_per_night', 'food_avg_per_day',
        'transport_avg_per_day', 'activities_avg_per_day',
        'price_reasons',
    ];

    protected function casts(): array
    {
        return [
            'multiplier'             => 'decimal:3',
            'hotel_avg_per_night'    => 'integer',
            'food_avg_per_day'       => 'integer',
            'transport_avg_per_day'  => 'integer',
            'activities_avg_per_day' => 'integer',
        ];
    }

    public static function multiplierFor(string $costLevel): float
    {
        return self::LEVEL_MULTIPLIERS[$costLevel] ?? 1.000;
    }

    /** Food + transport + activities per person per day (hotel is per room). */
    public function getDailySpendAttribute(): ?int
    {
        $parts = [$this->food_avg_per_day, $this->transport_avg_per_day, $this->activities_avg_per_day];
        if (count(array_filter($parts, fn ($v) => $v !== null)) === 0) {
            return null;
        }
        return array_sum(array_map('intval', $parts));
    }

    /** price_reasons split into one bullet per line. */
    public function getReasonListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $this->price_reasons))));
    }
}
