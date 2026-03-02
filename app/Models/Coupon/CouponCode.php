<?php
namespace App\Models\Coupon;

use Illuminate\Database\Eloquent\Model;
use App\Models\Venue;
use App\Http\Traits\SearchableTrait;

class CouponCode extends Model
{
    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'coupon_code';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'code',
        'type',
        'value',
        'valid_from',
        'valid_to',
        'limit',
        'min_purchase',
        'state_id',
        'valid_for',
        'first_purchase'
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
            'coupon_code.code' => 10,
            'coupon_code.type' => 10
        ]
    ];

    public function venue()
    {
        return $this->hasOne(Venue::class, 'VenueId', 'venue_id');
    }
}