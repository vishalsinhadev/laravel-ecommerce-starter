<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueNearByArea extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_near_by_areas';

    protected $primaryKey = 'id';

    protected $fillable = [
        'city',
        'state',
        'state_full',
        'lat',
        'lng',
        'venue_id'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'venue_id');
    }
}