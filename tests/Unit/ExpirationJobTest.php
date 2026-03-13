<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Station;
use App\Models\Reservation;
use App\Jobs\ExpireReservationsJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class ExpirationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_expires_past_reservations()
    {
        $user = User::factory()->create();
        $station = Station::create([
            'name' => 'Station Test',
            'zone_geographique' => 'Zone',
            'connector_type' => 'Type',
            'puissance' => 22,
            'status' => 'non_disponible',
        ]);

         $reservation = Reservation::create([
            'user_id' => $user->id,
            'station_id' => $station->id,
            'start_time' => Carbon::now()->subHours(2),
            'end_time' => Carbon::now()->subHour(),
            'duration' => 60,
            'status' => 'en_attente',
        ]);

         (new ExpireReservationsJob())->handle();

         $this->assertEquals('terminer', $reservation->fresh()->status);
        
         $this->assertEquals('disponible', $station->fresh()->status);
    }
}
