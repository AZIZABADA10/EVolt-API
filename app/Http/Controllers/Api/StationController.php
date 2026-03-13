<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StationRequest;
use App\Models\Reservation;
use App\Models\Station;
use Illuminate\Http\Request;

class StationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $stations = Station::all();
        return response()->json($stations,200);
    }

    public function search(Request $request)
    {
        $query = Station::query(); 

        if ($request->has('zone')) {
            $query->where('zone_geographique','like','%'.$request->zone . '%');
        }

        if ($request->has('connector_type')) {
            $query->where('connector_type',$request->connector_type);
        }

        if($request->has('puissance'))
        {
            $query->where('puissance','>=',$request->puissance);
        }

        if ($request->has('status')) {
            $query->where('status',$request->status);
        }
         
        $stations = $query->get();

        return response()->json($stations,200);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StationRequest $request)
    {
        $station = Station::create($request->all());
        return response()->json([
            'message' =>'Borne Créée avec succès',
            'station' => $station
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $station = Station::find($id);
        if (!$station) {
            return response()->json([
                'message' => 'born introvable'
            ],404);
        }

        return response()->json($station,200);
    }

    /**
     * Update the specified resource in storage.
     */
     public function update(StationRequest $request, $id)
    {
        $station = Station::find($id);

        if (!$station) {
            return response()->json(['message' => 'Borne introuvable'], 404);
        }

        $station->update($request->all());

        return response()->json([
            'message' => 'Borne mise à jour',
            'station' => $station
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $station = Station::find($id);
        if (!$station) {
            return response()->json([
                'message'=>'borne introuvable'
            ],404);
        }

        $station->delete();

        return response()->json([
            'message'=>'borne a été suppremer avec success'
        ],200);
    }

    public function stats()
    {
        $totalStations = Station::count();
        $disponibles   = Station::where('status', 'disponible')->count();
        $occupees      = Station::where('status', 'non_disponible')->count();
        $tauxOccupation = $totalStations > 0
            ? round(($occupees / $totalStations) * 100, 2)
            : 0;

        $reservationsParStatut = Reservation::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

         $energieDeliveree = Reservation::where('status', 'terminer')
            ->join('stations', 'reservations.station_id', '=', 'stations.id')
            ->selectRaw('SUM(stations.puissance * reservations.duration / 60) as total_kwh')
            ->value('total_kwh');

        return response()->json([
            'total_stations' => $totalStations,
            'disponibles' => $disponibles,
            'occupees' => $occupees,
            'taux_occupation_pct'    => $tauxOccupation,
            'reservations_par_statut'=> $reservationsParStatut,
            'energie_deliveree_kwh'  => round($energieDeliveree ?? 0, 2),
        ]);
    }
}
