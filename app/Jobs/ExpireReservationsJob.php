<?php

namespace App\Jobs;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpireReservationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $expiredReservations = Reservation::where('end_time', '<', now())
            ->whereNotIn('status', ['annuler', 'terminer'])
            ->get();

        foreach ($expiredReservations as $reservation) {
            $reservation->update(['status' => 'terminer']);
            $reservation->station->update(['status' => 'disponible']);
        }
    }
}