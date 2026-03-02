<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class VenueFormat extends Model
{
    use SearchableTrait;

    protected $table = 'venue_formats';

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
            'venue_id' => 10
        ]
    ];

    protected $fillable = [
        'venue_id',
        'app_format',
        'venue_format',
        'state_id'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}
