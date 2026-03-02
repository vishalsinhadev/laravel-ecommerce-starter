<?php
namespace App\Models\Coupon;

use Illuminate\Database\Eloquent\Model;
use App\Models\Venue;
use App\Models\User;

class CouponCodeHistory extends Model
{

    const STATE_PENDING = 0;

    const STATE_APPLY = 1;

    const STATE_CANCEL = 2;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'coupon_code_history';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'venue_id',
        'code',
        'state_id'
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'Id', 'user_id');
    }

    public function venue()
    {
        return $this->hasOne(Venue::class, 'VenueId', 'venue_id');
    }
}