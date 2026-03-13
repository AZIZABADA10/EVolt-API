<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\SessionRecharge;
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

    // ✅ MODIFIÉ - Ajout calcul end_time
    public function store(Request $request)
    {
        $data = $request->validate([
            'station_id' => 'required|exists:stations,id',
            'start_time' => 'required|date|after:now',
            'duration'   => 'required|integer|min:1|max:480',
        ]);

        $station = Station::findOrFail($data['station_id']);

        if ($station->status === 'non_disponible') {
            return response()->json([
                'message' => 'Cette borne est non disponible'
            ], 422);
        }

        $start   = Carbon::parse($data['start_time']);
        $end     = $start->copy()->addMinutes($data['duration']);

        $conflict = Reservation::where('station_id', $station->id)
            ->whereNotIn('status', ['annuler', 'terminer'])
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Ce créneau est déjà réservé'
            ], 422);
        }

        $reservation = Reservation::create([
            'user_id'    => $request->user()->id,
            'station_id' => $station->id,
            'start_time' => $start,
            'end_time'   => $end,       // ← NOUVEAU
            'duration'   => $data['duration'],
            'status'     => 'en_attente',
        ]);

        $station->update(['status' => 'non_disponible']);

        return response()->json([
            'message'     => 'Réservation créée avec succès',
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
            'duration'   => 'sometimes|integer|min:1|max:480',
        ]);

        $start = Carbon::parse($data['start_time'] ?? $reservation->start_time);
        $end   = $start->copy()->addMinutes($data['duration'] ?? $reservation->duration);

        $conflict = Reservation::where('station_id', $reservation->station_id)
            ->where('id', '!=', $reservation->id)
            ->whereNotIn('status', ['annuler', 'terminer'])
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Ce créneau est déjà réservé'
            ], 422);
        }

        $reservation->update(array_merge($data, [
            'end_time' => $end    
        ]));

        return response()->json([
            'message'     => 'Réservation mise à jour',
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
            return response()->json([
                'message' => 'Impossible d\'annuler une réservation terminée'
            ], 422);
        }

        $reservation->station->update(['status' => 'disponible']);
        $reservation->update(['status' => 'annuler']);

        return response()->json(['message' => 'Réservation annulée avec succès'], 200);
    }

     public function approuveReservation(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:en_cours,annuler,terminer'
        ]);

        $reservation = Reservation::with('station')->findOrFail($id);

        if ($reservation->status === 'terminer') {
            return response()->json(['message' => 'Réservation déjà terminée'], 422);
        }

        $oldStatus = $reservation->status;
        $reservation->update(['status' => $request->status]);

         if ($request->status === 'en_cours' && $oldStatus === 'en_attente') {
             SessionRecharge::create([
                'reservation_id' => $reservation->id,
                'user_id' => $reservation->user_id,
                'station_id' => $reservation->station_id,
                'started_at' => now(),
                'status' => 'en_cours',
            ]);
            $reservation->station->update(['status' => 'non_disponible']);
        }

        if (in_array($request->status, ['annuler', 'terminer'])) {
             $session = SessionRecharge::where('reservation_id', $reservation->id)
                ->where('status', 'en_cours')
                ->first();

            if ($session) {
                $dureeReelle   = $session->started_at->diffInHours(now(), true);
                $energieKwh    = $dureeReelle * $reservation->station->puissance;

                $session->update([
                    'ended_at' => now(),
                    'energie_consommee' => round($energieKwh, 2),
                    'status' => $request->status === 'terminer' ? 'terminee' : 'interrompue',
                ]);
            }

            $reservation->station->update(['status' => 'disponible']);
        }

        return response()->json([
            'message' => 'Statut mis à jour',
            'reservation' => $reservation->load('station')
        ]);
    }

    public function sessions(Request $request)
    {
        $sessions = SessionRecharge::with('station', 'reservation')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($sessions, 200);
    }
}