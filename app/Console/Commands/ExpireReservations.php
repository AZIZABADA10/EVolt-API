<?php
namespace App\Console\Commands;

use App\Jobs\ExpireReservationsJob;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature   = 'reservations:expire';
    protected $description = 'Expire les réservations terminées et libère les bornes';

    public function handle(): void
    {
        ExpireReservationsJob::dispatch();
        $this->info('Job dispatché avec succès.');
    }
}