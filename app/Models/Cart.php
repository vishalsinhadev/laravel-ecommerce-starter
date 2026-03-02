<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cart';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'name',
        'quantity',
        'price',
        'photo',
        'venuename',
        'pid',
        'otype',
        'vpid',
        'productformat',
        'venueid',
        'userid',
        'newprice',
        'devicetoken',
        'comesform',
        'to_email',
        'from_name',
        'message',
        'venue_tax',
        'delivery_pickup_slot'
    ];

    public function getCardImageLink()
    {
        return getBaseImageUrl("Cards/{$this->photo}");
    }

    public function cartVenue()
    {
        return $this->hasOne(CartVenue::class, 'userid', 'userid');
    }

    public function venueProduct()
    {
        return $this->hasOne(VenueProduct::class, 'Id', 'vpid');
    }
}