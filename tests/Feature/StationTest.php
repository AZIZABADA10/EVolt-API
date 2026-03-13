<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_view_stations()
    {
        Station::create([
            'name' => 'Station 1',
            'zone_geographique' => 'Safi',
            'connector_type' => 'Type 2',
            'puissance' => 22,
            'status' => 'disponible',
        ]);

        $response = $this->getJson('/api/stations');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_admin_can_create_station()
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@evolt.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $token = $admin->createToken('admin-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/stations', [
                'name' => 'New Station',
                'zone_geographique' => 'Lyon',
                'connector_type' => 'Combo CCS',
                'puissance' => 50,
                'status' => 'disponible',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('stations', ['name' => 'New Station']);
    }

    public function test_user_cannot_create_station()
    {
        $user = User::create([
            'name' => 'User',
            'email' => 'user@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $token = $user->createToken('user-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/stations', [
                'name' => 'Unauthorized Station',
                'zone_geographique' => 'Casa',
                'connector_type' => 'Combo CCS',
                'puissance' => 50,
                'status' => 'disponible',
            ]);

        $response->assertStatus(403);
    }
}
