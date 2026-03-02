<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Http\Controllers;

use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderTrackingResource;
use App\Http\Resources\UserGiftCardPurchaseResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\OrderGiftCard;
use App\Models\Orders;
use App\Models\OrdersItems;
use App\Models\OrderTracking;
use App\Models\UserGiftCardPurchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponseTrait;

    public function status(Request $request, $id)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $orders = Orders::where([
            'userid' => $userid,
            'Id' => $id
        ])->first();
        if ($orders == null) {
            return $this->errorsWithMessage(true, 'Order Not Found', 500);
        }
        $orderTracking = OrderTracking::where([
            'order_id' => $id
        ])->get();
        $data['results'] = OrderTrackingResource::collection($orderTracking);
        return $this->successWithData($data);
    }

    public function list(Request $request)
    {
        $data = [];
        $userId = getLoggedInUserId();
        $venueId = $request->get('venue_id', '');
        // $giftOrders = OrderGiftCard::where([
        // 'user_id' => $userid
        // ]);
        // $orders = Orders::select()->where('userid', '=', $userid)->orderBy('Id', 'desc')->paginate();

        $giftOrders = DB::table('order_gift_card')->select([
            'order_gift_card.id as Id',
            'order_gift_card.created_at'
        ])
            ->selectSub(function ($query) {
                $query->selectRaw("'0'");
            }, 'is_delivery_process')
            ->selectSub(function ($query) {
                $query->selectRaw("'gift_order'");
            }, 'type')
            ->selectSub(function ($query) {
                $query->selectRaw("'success'");
            }, 'status')
            ->selectSub(function ($query) {
                $query->selectRaw("amount");
            }, 'grand_total')
            ->selectSub(function ($query) {
                $query->selectRaw('created_at');
            }, 'orderdate')
            ->where([
                'user_id' => $userId
            ]);
        $orders = DB::table('orders')->select([
            'orders.Id',
            'orders.created_at',
            'orders.is_delivery_process'
        ])
            ->selectSub(function ($query) {
                $query->selectRaw("'order'");
            }, 'type')
            ->selectSub(function ($query) {
                $query->selectRaw("status");
            }, 'status')
            ->selectSub(function ($query) {
                $query->selectRaw("grand_total");
            }, 'grand_total')
            ->selectSub(function ($query) {
                $query->selectRaw('orderdate');
            }, 'orderdate')
            ->where([
                'orders.userid' => $userId
            ]);
        if ($venueId != '') {
            $orders = $orders->join('orderitems', 'orders.Id', '=', 'orderitems.order_id');
            $orders = $orders->where([
                'orderitems.venueid' => $venueId
            ]);
        }
        $orders = $orders->union($giftOrders)
            ->orderBy('created_at', 'DESC')
            ->paginate();
        // getCustomQuery($orders);
        // die();

        $data['result'] = OrderResource::collection($orders);
        $data['pagination'] = getPaginationData($orders);
        return $this->successWithData($data);
    }

    public function listItems($id)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $orders = Orders::where([
            'userid' => $userid,
            'Id' => $id
        ])->first();
        if ($orders == null) {
            return $this->errorsWithMessage(true, 'Order Not Found', 500);
        }
        $orderlist = OrdersItems::with('product')->where([
            'order_id' => $id
        ])->paginate();
        $timeZone = $orders->getOrderVenueTimeZone();
        OrderItemResource::$timeZone = $timeZone;
        $data['result'] = OrderItemResource::collection($orderlist);
        $data['pagination'] = getPaginationData($orderlist);
        return $this->successWithData($data);
    }

    public function giftOrderListItems($id)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $orders = OrderGiftCard::where([
            'user_id' => $userid,
            'id' => $id
        ])->first();
        if ($orders == null) {
            return $this->errorsWithMessage(true, 'Gift Order Not Found', 500);
        }
        $redeemOrder = DB::table('user_gift_card_redemption as gcr')->select([
            'gcr.id',
            'gcr.order_id',
            'gcr.created_at',
            'gcr.amount',
            'gcr.image_file'
        ])
            ->selectSub(function ($query) {
                $query->selectRaw("NULL");
            }, 'to_email')
            ->selectSub(function ($query) {
                $query->selectRaw("NULL");
            }, 'message')
            ->selectSub(function ($query) {
                $query->selectRaw("NULL");
            }, 'from_name')
            ->selectSub(function ($query) {
                $query->selectRaw("'Purchase'");
            }, 'type')
            ->where([
                'order_id' => $id
            ]);
        $orderlist = DB::table('user_gift_card_purchase')->select([
            'id',
            'order_id',
            'created_at',
            'amount',
            'image_file',
            'to_email',
            'message',
            'from_name'
        ])
            ->selectSub(function ($query) {
                $query->selectRaw("'Redemption'");
            }, 'type')
            ->where([
                'order_id' => $id,
                'user_id' => $userid
            ])
            ->union($redeemOrder)
            ->orderBy('created_at', 'DESC')
            ->paginate();
        $data['result'] = UserGiftCardPurchaseResource::collection($orderlist);
        $data['pagination'] = getPaginationData($orderlist);
        return $this->successWithData($data);
    }
}
