<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the average-price breakdown (hotel, food, transport, activities) and
 * the "why it costs this much" notes shown on /admin/travel-costs, then fills
 * them in for the destinations that already exist.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('destination_costs', function (Blueprint $table) {
            $table->unsignedInteger('hotel_avg_per_night')->nullable()->after('multiplier');
            $table->unsignedInteger('food_avg_per_day')->nullable()->after('hotel_avg_per_night');
            $table->unsignedInteger('transport_avg_per_day')->nullable()->after('food_avg_per_day');
            $table->unsignedInteger('activities_avg_per_day')->nullable()->after('transport_avg_per_day');
            $table->text('price_reasons')->nullable()->after('activities_avg_per_day');
        });

        $details = require database_path('data/travel_cost_details.php');
        foreach ($details as $destination => $values) {
            DB::table('destination_costs')
                ->where('destination', $destination)
                ->update($values);
        }
    }

    public function down(): void
    {
        Schema::table('destination_costs', function (Blueprint $table) {
            $table->dropColumn([
                'hotel_avg_per_night', 'food_avg_per_day', 'transport_avg_per_day',
                'activities_avg_per_day', 'price_reasons',
            ]);
        });
    }
};
