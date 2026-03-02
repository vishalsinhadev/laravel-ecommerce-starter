<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueDeliveryZones extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_delivery_zones';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'radius_from',
        'radius_to',
        'fee_type',
        'fees',
        'min_delivery_amount'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'venue_id');
    }
}