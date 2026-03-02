<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueListing extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_listings';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'user_id',
        'phone',
        'email'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}