<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrdersItems extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'orderitems';

    protected $primaryKey = 'Id';

    public function product()
    {
        return $this->hasOne(Product::class, 'ProductId', 'pid');
    }

    static public function createOrderItems($user_id, $get_cart, $insert_order, $insert_ordervenue)
    {
        $value4 = array(
            'userid' => $user_id,
            'order_id' => $insert_order,
            'ordervenueid' => $insert_ordervenue,
            // 'ordervenuefulfillmentid' => $insert_orderfullfill,
            'name' => $get_cart->name,
            'quantity' => $get_cart->quantity,
            'price' => $get_cart->newprice,
            'photo' => $get_cart->photo,
            'venuename' => $get_cart->venuename,
            'pid' => $get_cart->pid,
            'otype' => $get_cart->otype,
            'vpid' => $get_cart->vpid,
            'productformat' => $get_cart->productformat,
            'venueid' => $get_cart->venueid,
            'venue_tax' => $get_cart->venue_tax
        );
        return DB::table('orderitems')->insertGetId($value4);
    }
}