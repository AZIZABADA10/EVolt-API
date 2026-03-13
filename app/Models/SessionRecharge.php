<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionRecharge extends Model
{
    protected $fillable = [
        'reservation_id', 'user_id', 'station_id',
        'started_at', 'ended_at', 'energie_consommee', 'status'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function user()       
    {
         return $this->belongsTo(User::class); 
    }

    public function station()    
    {
        return $this->belongsTo(Station::class); 
    }

    public function reservation()
    {
         return $this->belongsTo(Reservation::class); 
    }

}
