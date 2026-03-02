<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueHour extends Model
{

    protected $table = 'venuehours';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'venuetimings',
        'dayname',
        'isclosed',
        'opentimehours',
        'opentimemins',
        'closedtimehours',
        'closedtimemins',
        'venueid'
    ];

    public function venue()
    {
        return $this->hasOne(Venue::class, 'venueid', 'VenueId');
    }

    public function slots()
    {
        return $this->hasMany(VenueHourSlot::class, 'Id');
    }

    static public function getTimeInterval($openHour, $openMin, $closeHour, $closeMin)
    {
        $customHours = [];
        for ($i = $openHour; $i < $closeHour; $i ++) {
            $to = $i + 1;
            $customHours[] = str_replace(' ', '', date("g:i a", strtotime("{$i}:00")) . "-" . date("g:i a", strtotime("{$to}:00")));
        }
        return $customHours;
    }
}
