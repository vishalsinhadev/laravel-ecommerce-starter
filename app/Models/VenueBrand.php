<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Webpatser\Uuid\Uuid;
use App\Helper\FileHelper;
use App\Http\Traits\SearchableTrait;
use Illuminate\Support\Facades\DB;

class VenueBrand extends Model
{
    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_brands';

    // protected $keyType = 'char';
    protected $fillable = [
        'venue_id',
        'logo',
        'category_id',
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