<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartVenue extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cartvenue';

    protected $primaryKey = 'Id';

    // tax_amount
    protected $fillable = [
        'cartid',
        'userid',
        'venueid',
        'venuegrandtotal',
        'venueproducttotal',
        'venuepickupfee',
        'venuedeliverfee',
        'venueshippingfee',
        'venuedrivertip',
        'tax_amount',
        'coupon_amount',
        'service_charge_from_customer',
        'service_charge_amount'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venueid', 'VenueId');
    }
}