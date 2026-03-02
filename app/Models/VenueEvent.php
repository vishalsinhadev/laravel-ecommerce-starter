<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class VenueEvent extends Model
{
    use SearchableTrait;

    protected $table = 'venue_events';

    protected $primaryKey = 'id';

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'title' => 10
        ]
    ];

    protected $fillable = [
        'venue_id',
        'title',
        'event_date',
        'start_time',
        'end_time',
        'image',
        'state_id',
        'address',
        'lat',
        'lng'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}
