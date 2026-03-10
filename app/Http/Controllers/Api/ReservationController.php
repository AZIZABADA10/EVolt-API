<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Station;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $reservations = Reservation::with('station')
            ->where('user_id', $request->user()->id)
            ->orderBy('start_time', 'desc')
            ->get();

        return response()->json($reservations, 200);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'station_id' => 'required|exists:stations,id',
            'start_time' => 'required|date|after:now',
            'duration'   => 'required|integer|min:1',
        ]);

        $station = Station::findOrFail($data['station_id']);

        if ($station->status === 'non_disponible') {
            return response()->json([
                'message' => 'Cette borne est non disponible'
            ], 422);
        }

        $start = Carbon::parse($data['start_time']);
        $end   = $start->copy()->addMinutes($data['duration']);

        $conflict = Reservation::where('station_id', $station->id)
            ->whereNotIn('status', ['annuler', 'terminer'])
            ->where('start_time', '<', $end)
            ->whereRaw('DATE_ADD(start_time, INTERVAL duration MINUTE) > ?', [$start])
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Ce créneau est déjà réservé'
            ], 422);
        }

        $reservation = Reservation::create([
            'user_id' => $request->user()->id,
            'station_id' => $station->id,
            'start_time' => $data['start_time'],
            'duration' => $data['duration'],
            'status' => 'en_attente',
        ]);

        $station->update([
            'status' => 'non_disponible'
        ]);

        return response()->json([
            'message' => 'Réservation créée avec succès',
            'reservation' => $reservation->load('station')
        ], 201);
    }


    public function update(Request $request, $id)
    {
        $reservation = Reservation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($reservation->status !== 'en_attente') {
            return response()->json([
                'message' => 'Impossible de modifier cette réservation'
            ], 422);
        }

        $data = $request->validate([
            'start_time' => 'sometimes|date|after:now',
            'duration'   => 'sometimes|integer|min:1',
        ]);

        $start = Carbon::parse($data['start_time'] ?? $reservation->start_time);
        $end   = $start->copy()->addMinutes($data['duration'] ?? $reservation->duration);

        $conflict = Reservation::where('station_id', $reservation->station_id)
            ->where('id', '!=', $reservation->id)
            ->whereNotIn('status', ['annuler', 'terminer'])
            ->where('start_time', '<', $end)
            ->whereRaw('DATE_ADD(start_time, INTERVAL duration MINUTE) > ?', [$start])
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Ce créneau est déjà réservé'
            ], 422);
        }

        $reservation->update($data);

        return response()->json([
            'message' => 'Réservation mise à jour',
            'reservation' => $reservation->load('station')
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $reservation = Reservation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$reservation) {
            return response()->json(['message' => 'Réservation introuvable'], 404);
        }

        if ($reservation->status === 'terminer') {
            return response()->json(['message' => 'Impossible d\'annuler une réservation terminée'], 422);
        }

        $reservation->station->update(['status' => 'disponible']);

        $reservation->update(['status' => 'annuler']);

        return response()->json(['message' => 'Réservation annulée avec succès'], 200);
    }
}