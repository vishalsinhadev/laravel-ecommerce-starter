<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class VenueCategory extends Model
{
    // Enable Disable Categories, if Venue specified a list of category id in this modal, Then only those category will be listed
    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_categories';

    // protected $keyType = 'char';
    protected $fillable = [
        'venue_id',
        'category_ids',
        'state_id'
    ];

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

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
}