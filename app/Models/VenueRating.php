<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueRating extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venuerating';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'VenueId',
        'UserId',
        'Rating'
    ];

    public function scopeAvgRating($query)
    {
        return round($query->where([
            'VenueId' => $this->VenueId
        ])->avg('Rating'), 2);
    }
}