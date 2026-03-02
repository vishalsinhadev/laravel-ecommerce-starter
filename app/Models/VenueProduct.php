<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use App\Http\Resources\Venue\VenueHoursResource;
use App\Service\VenueService;

class VenueProduct extends Model
{

    const IS_PRIMARY_YES = 1;

    const IS_PRIMARY_NO = 0;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venueproduct';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'productformatid',
        'ProductId',
        'VenueId',
        'Price',
        'tax',
        'stockqty',
        'noWebSales',
        'limited',
        'deal',
        'venuemenuid',
        'is_primary'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'VenueId');
    }

    public function format()
    {
        $format = ProductFormat::where([
            'pfID' => $this->productformatid
        ])->first();
        return ($format != null) ? $format->pfID : null;
    }

    public function getProduct()
    {
        return $this->hasOne(Product::class, 'ProductId', 'ProductId');
    }

    public function product()
    {
        $product = Product::where([
            'ProductId' => $this->ProductId
        ])->first();
        return ($product != null) ? $product : null;
    }

    public function isNewProduct()
    {
        $yesterday = date('Y-m-d h:i:s', strtotime("-24 hours"));

        $productCreateTime = $this->created_at ? \Carbon\Carbon::parse($this->created_at)->format('Y-m-d h:i:s') : null;

        if ($productCreateTime == null) {
            return false;
        }
        return (strtotime($productCreateTime) > strtotime($yesterday));
    }

    public function getFormat()
    {
        return $this->hasOne(ProductFormat::class, 'pfID', 'productformatid');
    }

    static public function getVenueDataWithProducts($formatteddate, $venueid)
    {
        $picks = DB::table('venueproduct')->select('venueproduct.VenueId', 'venue.Name', DB::raw('COUNT(DISTINCT venueproduct.ProductId) as cp'))
            ->Join('venue', 'venueproduct.VenueId', '=', 'venue.VenueId')
            ->where('venueproduct.created_at', '>', $formatteddate)
            ->where('venueproduct.VenueId', '=', $venueid)
            ->
            // ->groupBy('venueproduct.VenueId')
            get();
        return $picks;
    }

    static public function getVenueDataWithEvents($formatteddate, $to, $venueid)
    {
        $picks = DB::table('event')->select('venue.VenueId', 'venue.Name', DB::raw('COUNT(*) as cp'))
            ->Join('venue', 'event.AddedBy', '=', 'venue.VenueId')
            ->whereBetween('AddedDate', [
                $formatteddate,
                $to
            ])
            ->where('event.AddedBy', '=', $venueid)
            ->get();
        return $picks;
    }

    function isAlreadyBuy($detail, $limited)
    {
        $productId = $detail['product_id'];
        $productFormat = $detail['product_format_name'];
        $requestedQuantity = $detail['quantity'];
        $venueId = $detail['venue_id'];
        $userId = getLoggedInUserId();
        if (request('req_from', null) == 'pos') {
            $userId = request('user_id'); // customer Id
        }
        if ($userId != null) {
            $sql = "SELECT SUM(`quantity`) as `totalQuantity` FROM `orderitems` WHERE `created_at` >= now() - INTERVAL 1 DAY AND `pid`='{$productId}' AND `productformat`='{$productFormat}' AND `userid`='{$userId}' AND `venueid`='{$venueId}';";
            $result = DB::selectOne($sql);
            if ($result != null) {
                $oldQuantity = $result->totalQuantity;
                $newQuantity = $oldQuantity + $requestedQuantity;
                if ($newQuantity > $limited) {
                    return true;
                }
            }
        }
        return false;
    }

    public function isValidToAddToCart($detail, $key, $details)
    {
        $errors = [];
        $name = $detail['product_name'];
        $pfname = $detail['product_format_name'];
        $quantity = $detail['quantity'];
        if ($this->noWebSales > 0) {
            $errors[] = [
                'type' => 'no_web_sales',
                'quantity' => "{$name} {$pfname} is out of stock, Please check a different format"
            ];
        }
        if ($this->limited > 0) {
            //             if ($this->isAlreadyBuy($detail, $this->limited)) {
            //                 $errors[] = [
            //                     'type' => 'limited',
            //                     'quantity' => "You can only purchase {$this->limited} of {$name}"
            //                 ];
            //             }
            if ($quantity > $this->limited) {
                $errors[] = [
                    'type' => 'limited',
                    'quantity' => "You can only purchase {$this->limited} of {$name}"
                ];
            }
        }

        if ($this->stockqty < $quantity) {
            $errors[] = [
                'type' => 'quantity',
                'quantity' => "{$name} {$pfname} is Out of stock, Please update your cart and try again."
            ];
        }
        if (isset($details[$key - 1]['venue_name']) && $details[$key - 1]['venue_name'] != $details[$key]['venue_name']) {
            $errors[] = [
                'type' => 'venue_name',
                'quantity' => "You can only purchase from one venue at a time"
            ];
        }
        if (isset($details[$key - 1]['venue_name']) && $details[$key - 1]['order_type'] != $details[$key]['order_type']) {
            $orderType = $details[$key - 1]['order_type'];
            $errors[] = [
                'type' => 'order_type',
                'quantity' => "You currently have {$orderType} items in your cart, Please choose {$orderType} fulfillments method to add more items"
            ];
        }
        return $errors;
    }

    public function getTimeSlots($venueId, $type)
    {
        $result = (new VenueService())->getVenueSlot($venueId, $type)->get();
        return VenueHoursResource::collection($result);
    }
}
