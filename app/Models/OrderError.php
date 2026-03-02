<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrderError extends Model
{

    public static $orderId = null;

    public static $data = [];

    protected $table = 'order_errors';

    protected $primaryKey = 'id';

    protected $fillable = [
        'order_id',
        'grand_total',
        'user_id',
        'order_venue_id',
        'name',
        'quantity',
        'price',
        'order_type',
        'product_format',
        'venue_grand_total',
        'venue_product_total',
        'venue_delivery_fee',
        'venue_driver_tip',
        'venue_shipment_fee',
        'error_reason'
    ];

    static public function createOrderErrorOnFailed($user_id, $grand_total, $errorMessage)
    {
        
        $insert_order = self::$orderId;
        if ($insert_order == null) {
            $insert_order = DB::table('orders')->latest()->first();
            if (null != $insert_order) {
                $insert_order = $insert_order->Id;
            } else {
                $insert_order = 1;
            }
        }
        $cartVenues = CartVenue::where([
            'userid' => $user_id
        ])->get();
        if (null !== $cartVenues) {
            foreach ($cartVenues as $cartVenue) {
                $get_carts = DB::table('cart')->where('userid', $user_id)
                    ->where('venueid', $cartVenue->venueid)
                    ->get();
                foreach ($get_carts as $get_cart) {
                    self::$data[] = [
                        'order_id' => $insert_order,
                        'grand_total' => $grand_total,
                        'user_id' => $user_id,
                        'order_venue_id' => $cartVenue->venueid,
                        'name' => $get_cart->name,
                        'quantity' => $get_cart->quantity,
                        'price' => $get_cart->newprice,
                        'order_type' => $get_cart->otype,
                        'product_format' => $get_cart->productformat,
                        'venue_grand_total' => $cartVenue->venuegrandtotal,
                        'venue_product_total' => $cartVenue->venueproducttotal,
                        'venue_delivery_fee' => $cartVenue->venuedeliverfee,
                        'venue_shipment_fee' => $cartVenue->venueshippingfee,
                        'venue_driver_tip' => $cartVenue->venuedrivertip,
                        'error_reason' => $errorMessage
                    ];
                }
            }
            self::insert(self::$data);
        }
    }
}
