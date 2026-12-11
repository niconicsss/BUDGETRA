<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The Transportation line: flight type, airline, route — no ·, |, ( ). */
class FlightDetailTest extends TestCase
{
    public function test_builds_type_airline_route(): void
    {
        $this->assertSame('Round trip, Jetstar, NRT - KIX',
            flight_detail(['type' => 'Round Trip', 'airline' => 'Jetstar', 'dep_id' => 'NRT', 'arr_id' => 'KIX']));
        $this->assertSame('One way, Jetstar, NRT - KIX, Peach, KIX - OKA',
            flight_detail(['type' => 'One Way', 'airline' => 'Jetstar', 'dep_id' => 'NRT', 'arr_id' => 'KIX'],
                          ['airline' => 'Peach', 'dep_id' => 'KIX', 'arr_id' => 'OKA']));
        $this->assertNull(flight_detail(null));
    }

    public function test_rewrites_the_old_saved_wording(): void
    {
        $this->assertSame('Round trip, Jetstar, NRT - KIX',
            flight_detail_label('Jetstar · Round-trip flight (NRT - KIX | KIX - NRT)'));
        $this->assertSame('Round trip, Jetstar, NRT - KIX, Peach, KIX - OKA',
            flight_detail_label('Jetstar · Round-trip flight (NRT - KIX | KIX - NRT) + Peach (KIX - OKA)'));
        $this->assertSame('Jetstar, NRT - KIX', flight_detail_label('Jetstar (NRT - KIX)'));
        $this->assertSame('Cebu Pacific · Direct Flight', flight_detail_label('Cebu Pacific · Direct Flight'));
    }
}
