<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Station;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_reservation()
    {
        $user = User::create([
            'name' => 'aziz',
            'email' => 'aziz@evolt.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $station = Station::create([
            'name' => 'Safi 1',
            'zone_geographique' => 'Safi',
            'connector_type' => 'Type 2',
            'puissance' => 22,
            'status' => 'disponible',
        ]);

        $token = $user->createToken('token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/reservations', [
                'station_id' => $station->id,
                'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i:s'),
                'duration' => 60,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'station_id' => $station->id,
        ]);
        
        $this->assertEquals('non_disponible', $station->fresh()->status);
    }

    public function test_cannot_reserve_occupied_station()
    {
        $user = User::factory()->create();
        $station = Station::create([
            'name' => 'Safi 1',
            'zone_geographique' => 'Safi',
            'connector_type' => 'Type 2',
            'puissance' => 22,
            'status' => 'non_disponible',
        ]);

        $token = $user->createToken('token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/reservations', [
                'station_id' => $station->id,
                'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i:s'),
                'duration' => 60,
            ]);

        $response->assertStatus(422);
    }
}
