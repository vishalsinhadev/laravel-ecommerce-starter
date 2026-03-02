<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserFilterPreference extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_filter_preferences';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'device_token',
        'venue_id',
        'address',
        'state',
        'country',
        'lat',
        'lng',
        'radius'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }

    public function venueAdmin()
    {
        return $this->belongsTo(BizUsers::class, 'venue_id', 'venueid')->where([
            'biz_users_role' => 1
        ]);
    }
}
