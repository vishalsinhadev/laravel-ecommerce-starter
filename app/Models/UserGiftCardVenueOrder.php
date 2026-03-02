<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGiftCardVenueOrder extends Model
{

    const STATE_NEW = 1;

    const STATE_CANCEL = 2;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_gift_card_venue_orders';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'order_id',
        'venue_id',
        'total_order_amount',
        'cc_charged_amount',
        'gift_card_amount_used'
    ];

    public function order()
    {
        return $this->hasOne(Orders::class, 'Id', 'order_id');
    }
}