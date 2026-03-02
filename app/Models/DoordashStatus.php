<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoordashStatus extends Model
{

    protected $table = 'doordash_status';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'venue_id',
        'order_id',
        'order_tracking_id',
        'status',
        'response',
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}
