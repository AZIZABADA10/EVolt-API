<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'user_id', 'station_id', 'start_time',
        'end_time', 'duration', 'status'  
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time'   => 'datetime',   
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }
}