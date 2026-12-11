<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AttractionSeeder used to label every attraction "local", so places like
 * Amsterdam, Tokyo and Los Angeles showed up under the Local tab in the
 * admin. This relabels attractions whose destination is outside the
 * Philippines as "international":
 *   - destinations in the known foreign list, and
 *   - any destination the Destinations table already marks international.
 */
return new class extends Migration {
    public function up(): void
    {
        $foreign = array_map('strtolower', require database_path('data/international_attraction_destinations.php'));

        $markedInternational = DB::table('destinations')
            ->where('region', 'international')
            ->pluck('name')
            ->map(fn ($n) => strtolower($n))
            ->all();

        $names = array_values(array_unique(array_merge($foreign, $markedInternational)));

        foreach (array_chunk($names, 200) as $chunk) {
            DB::table('attractions')
                ->where('region', 'local')
                ->whereIn(DB::raw('LOWER(destination)'), $chunk)
                ->update(['region' => 'international']);
        }
    }

    public function down(): void
    {
        // Not reversible in a meaningful way: the old values were wrong.
    }
};
