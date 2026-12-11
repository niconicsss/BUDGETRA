<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The currency a trip ended up planned in: the destination's when the
 * traveller accepted the planner's "convert to the destination currency?"
 * offer, otherwise their own (from the country picked at sign-up). Expenses
 * for the trip are typed in it. Null for trips saved before this — those
 * fall back to the traveller's home currency.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->string('display_currency', 3)->nullable()->after('budget_currency');
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn('display_currency');
        });
    }
};
