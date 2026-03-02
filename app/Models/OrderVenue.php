<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrderVenue extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'ordervenue';

    protected $primaryKey = 'Id';

    static public function createOrderVenue($user_id, $cartVenue, $insert_order, $oType)
    {
        $order = Orders::where([
            'Id' => $insert_order
        ])->first();
        $value2 = [
            'orderid' => $insert_order,
            'userid' => $user_id,
            'venueid' => $cartVenue->venueid,
            'venuegrandtotal' => $cartVenue->venuegrandtotal,
            'venueproducttotal' => $cartVenue->venueproducttotal,
            'venuedeliverfee' => $cartVenue->venuedeliverfee,
            'venueshippingfee' => $cartVenue->venueshippingfee,
            'venuedrivertip' => $cartVenue->venuedrivertip,
            'pickupfees' => $cartVenue->venuepickupfee,
            'tax_amount' => $cartVenue->tax_amount, // total tax amount (OrderItem will have individual amount)
            'coupon_amount' => $cartVenue->coupon_amount,
            'orderdate' => \Carbon\Carbon::now(),
            'stripe_fee' => OrderVenue::getStripeFee($order->cc_amount), // OrderVenue::getStripeFee($cartVenue->venuegrandtotal),
            'ecommerce_fee' => OrderVenue::getApplicationFee($cartVenue->venueid, $cartVenue->venuegrandtotal, $oType), // service_charge_amount
            'service_charge_from_customer' => $cartVenue->service_charge_from_customer
        ];
        return DB::table('ordervenue')->insertGetId($value2);
    }

    static public function getStripeFee($grandTotal)
    {
        return round((($grandTotal * 0.029) + 0.30), 2);
    }

    static public function getApplicationFee($venueId, $grandTotal, $oType)
    {
        $VendorFee = VendorFee::where([
            'venue_id' => $venueId
        ])->first();
        if ($VendorFee == null) {
            $VendorFee = VendorFee::createDefault($venueId);
        }
        if ($oType == 'delivery') {
            $feeType = $VendorFee->delivery_fee_type;
            $fees = $VendorFee->delivery_fee;
        } elseif ($oType == 'pickup') {
            $feeType = $VendorFee->pickup_fee_type;
            $fees = $VendorFee->pickup_fee;
        } else {
            $feeType = $VendorFee->shipping_fee_type;
            $fees = $VendorFee->shipping_fee;
        }
        $ecommerceFee = $fees;
        if ($feeType == 'percentage') {
            $ecommerceFee = round($grandTotal * ($fees / 100), 2);
        }
        return $ecommerceFee;
    }
}