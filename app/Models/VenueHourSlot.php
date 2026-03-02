<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueHourSlot extends Model
{

    protected $table = 'venue_hour_slots';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_hour_id',
        'opentimehours',
        'opentimemins',
        'closedtimehours',
        'closedtimemins',
        'status'
    ];

    public function venueHour()
    {
        return $this->belongsTo(VenueHour::class, 'Id', 'venue_hour_id');
    }
}
