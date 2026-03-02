<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class VenuePopup extends Model
{
    use SearchableTrait;

    protected $table = 'venue_popup';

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
        'button',
        'state_id'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}
