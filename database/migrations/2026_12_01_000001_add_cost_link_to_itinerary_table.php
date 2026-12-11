<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What each itinerary row costs and which line of the trip's cost breakdown
 * (trips.summary_data) that money sits in, so removing the row can take its
 * share back off the breakdown and trips.total_cost. Rows added by hand or
 * saved before this have none and change no totals.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('itinerary', function (Blueprint $table) {
            $table->decimal('cost', 12, 2)->nullable()->after('notes');
            // transportation | accommodation | food | attractions
            $table->string('cost_category', 20)->nullable()->after('cost');
            // selection (a picked flight/hotel/venue/attraction) | ai | custom
            $table->string('cost_source', 20)->nullable()->after('cost_category');
            // The name shown in the breakdown's detail line, for a selection.
            $table->string('cost_label')->nullable()->after('cost_source');
        });
    }

    public function down(): void
    {
        Schema::table('itinerary', function (Blueprint $table) {
            $table->dropColumn(['cost', 'cost_category', 'cost_source', 'cost_label']);
        });
    }
};
