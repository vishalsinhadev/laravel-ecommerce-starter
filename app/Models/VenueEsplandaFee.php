<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorFee extends Model
{
    protected $table = 'venue_fees';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'pickup_fee_type',
        'pickup_fee',
        'delivery_fee_type',
        'delivery_fee',
        'shipping_fee_type',
        'shipping_fee',
        'pickup_service_charge_to_customer',
        'delivery_service_charge_to_customer',
        'shipping_service_charge_to_customer'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
    
    static public function createDefault($venueId)
    {
        $isExist = VendorFee::where([
            'venue_id' => $venueId
        ])->first();
        if ($isExist == null) {
            return VendorFee::create([
                'venue_id' => $venueId,
                'pickup_fee_type' => 'percentage',
                'pickup_fee' => '1.59',
                'delivery_fee_type' => 'percentage',
                'delivery_fee' => '1.59',
                'shipping_fee_type' => 'percentage',
                'shipping_fee' => '1.59'
            ]);
        }
    }
}
