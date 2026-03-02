<?php

namespace App\Models;

use App\Service\Payment\ElavonService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Service\Payment\StripeService;
use App\Service\Payment\HeartLandService;

class Orders extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'orders';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'userid',
        'grand_total',
        'status',
        'orderaddress',
        'order_lat',
        'order_lng',
        'orderdate',
        'transfer_group',
        'customer_comment',
        'is_gifted',
        'gift_message',
        'delivery_pickup_slot',
        'gift_card_amount',
        'cc_amount',
        'order_phone_number'
    ];

    static public function createOrder($userData, $grand_total)
    {
        $value = [
            'userid' => $userData->Id,
            'grand_total' => $grand_total,
            'status' => 'o',
            'drivertip' => '0',
            'orderaddress' => $userData->Address1 . ',' . $userData->City . ',' . $userData->State . ',' . $userData->Country,
            'orderdate' => \Carbon\Carbon::now()
        ];
        return DB::table('orders')->insertGetId($value);
    }

    public function getTransferGroup()
    {
        $timestamp = strtotime($this->orderdate);
        return "Order_{$this->Id}_{$timestamp}";
    }

    static public function createPayment($user_id, $user_data, $request, $grand_total, $amount, $from = "Order From WEB")
    {
        $currency = 'USD';
        $giftCardAmount = $request->get('gift_card_amount', '');

        $cartVenue = CartVenue::where([
            'userid' => getLoggedInUserId()
        ])->first();
        $venue = Venue::where([
            'VenueId' => $cartVenue->venueid
        ])->first();
        $paymentType = $venue->payment_type;
        if ($paymentType == null) {
            throw new \Exception("This store is not setup to accept payment yet.");
        }

        $ccAmount = $grand_total;
        if ($giftCardAmount != '') {
            $ccAmount = $grand_total - $giftCardAmount;
        }

        $orderAddress = $request->get('order_address', null);
        $orderPhoneNumber = $request->get('order_phone_number', null);
        if ($orderAddress != null) {
            $orderLat = $request->get('order_lat', null);
            $orderLng = $request->get('order_lng', null);
        } else {
            $orderAddress = $user_data->Address1 . ' ' . $user_data->Address2 . ',' . $user_data->City . ',' . $user_data->State . ',' . $user_data->Country;
            $orderLat = $user_data->latitude;
            $orderLng = $user_data->longitude;
        }

        $venueid = DB::table('cart')->where('userid', $user_id)->first();
        if ($venueid) {
            $value = array(
                'userid' => $user_id,
                'grand_total' => $grand_total,
                'status' => 'o',
                'orderaddress' => $orderAddress,
                'order_lat' => $orderLat,
                'order_lng' => $orderLng,
                'orderdate' => \Carbon\Carbon::now(),
                'customer_comment' => $request->comment,
                'is_gifted' => $request->get('is_gifted', 0),
                'gift_message' => $request->get('gift_message', null),
                'delivery_pickup_slot' => $request->get('delivery_pickup_slot', null),
                'gift_card_amount' => $giftCardAmount == '' ? 0 : $giftCardAmount,
                'cc_amount' => $ccAmount,
                'order_phone_number' => $orderPhoneNumber
            );
            $order = Orders::create($value);
            $insert_order = $order->Id;
            OrderError::$orderId = $insert_order;

            if ($paymentType == Venue::PAYMENT_STRIPE) {
                $result = (new StripeService())->handleCustomer($user_data, $request, $from);
                $method = $result['method'];
                $customer = $result['customer'];
                $order->update([
                    'transfer_group' => $order->getTransferGroup()
                ]);
                (new StripeService())->savePaymentTransaction($method, $customer, $user_data, $grand_total, $insert_order, $amount, $currency, $order, $request);
            }

            if ($paymentType == Venue::PAYMENT_HEARTLAND) {
                $heartLandService = new HeartLandService();
                $venueSetting = VenueSetting::where([
                    'venue_id' => $venueid->venueid
                ])->first();

                $heartLandService->serviceUrl = $venueSetting->hl_service_url;
                $heartLandService->secretApiKey = $venueSetting->hl_secret_api_key;
                $heartLandService->developerId = $venueSetting->hl_developer_id;
                $heartLandService->versionNumber = $venueSetting->hl_version_number;
                $heartLandService->init();

                // $customer = $heartLandService->handleCustomer($user_data);

                $order->update([
                    'transfer_group' => $order->getTransferGroup()
                ]);
                // $heartLandService->doPayment($customer, $grand_total, $currency, $order, $request, $user_data);
                $heartLandService->doPayment("NA", $grand_total, $currency, $order, $request, $user_data);
            }

            if ($paymentType == Venue::PAYMENT_ELAVON) {
                $elavonService = new ElavonService;
                $venueSetting = VenueSetting::where([
                    'venue_id' => $venueid->venueid
                ])->first();
                if (!empty($venueSetting->elavon_config)) {
                    $elavonConfig = json_decode($venueSetting->elavon_config, true);
                    if (!empty($elavonConfig)) {
                        $elavonService->merchantId = $elavonConfig['ssl_merchant_id'];
                        $elavonService->userId = $elavonConfig['ssl_user_id'];
                        $elavonService->pinId = $elavonConfig['ssl_pin'];
                        $elavonService->vendorId = $elavonConfig['ssl_vendor_id'];

                        $order->update([
                            'transfer_group' => $order->getTransferGroup()
                        ]);

                        $elavonService->ccPayment($grand_total, $currency, $order, $request, $user_data);
                    } else {
                        throw new \Exception("Elavon Config data not exist");
                    }
                } else {
                    throw new \Exception("Elavon Config data not exist");
                }
            }

            $cartVenues = CartVenue::where([
                'userid' => $user_id
            ])->get();
            if (null !== $cartVenues) {
                foreach ($cartVenues as $key => $cartVenue) {
                    if ($giftCardAmount != '') {
                        $isExist = UserGiftCardVenueOrder::where([
                            'user_id' => $user_id,
                            'order_id' => $insert_order,
                            'venue_id' => $cartVenue->venueid
                        ])->first();
                        if ($isExist == null) {
                            UserGiftCardVenueOrder::create([
                                'user_id' => $user_id,
                                'order_id' => $insert_order,
                                'venue_id' => $cartVenue->venueid,
                                'total_order_amount' => $grand_total,
                                'cc_charged_amount' => $ccAmount,
                                'gift_card_amount_used' => $giftCardAmount
                            ]);
                        }
                    }

                    $get_cart = DB::table('cart')->where('userid', $user_id)
                        ->where('venueid', $cartVenue->venueid)
                        ->first();
                    $insert_ordervenue = OrderVenue::createOrderVenue($user_id, $cartVenue, $insert_order, $get_cart->otype);
                    $venue = BizUsers::where([
                        'venueid' => $cartVenue->venueid,
                        'biz_users_role' => 1
                    ])->first();
                    if ($venue != null) {
                        if ($venue->contact_no != null) {
                            TwilioQueue::createQueue([
                                'title' => 'New Order Created',
                                'message' => sprintf('A New %s order has been placed', getAppConfig('name')),
                                'contact_no' => $venue->contact_no
                            ]);
                        }
                    }

                    OrderTracking::createOrderTracking([
                        'order_id' => $insert_order,
                        'venue_id' => $cartVenue->venueid,
                        'order_action' => 'Created',
                        'action_taken_from' => $from
                    ]);
                    $get_carts = DB::table('cart')->where('userid', $user_id)
                        ->where('venueid', $cartVenue->venueid)
                        ->get();
                    foreach ($get_carts as $get_cart) {
                        OrdersItems::createOrderItems($user_id, $get_cart, $insert_order, $insert_ordervenue);
                        VenueProduct::where('Id', '=', $get_cart->vpid)->decrement('stockqty', $get_cart->quantity);
                    }
                }
            }
            /**
             * Email Start
             *
             * @var \Illuminate\Support\Collection $details
             */
            $details = DB::table('users as u')->join('ordervenue as of', 'of.userid', '=', 'u.Id')
                ->join('payment_transaction as pt', 'pt.orderid', '=', 'of.orderid')
                ->join('venue as v', 'v.VenueId', '=', 'of.venueid')
                ->select([
                    'pt.str_cust_invoice_prefix',
                    'of.orderdate',
                    'u.name',
                    'u.Address1',
                    'u.Address2',
                    'u.City',
                    'u.State',
                    'u.Country',
                    'u.ZipCode',
                    'u.phonenumber',
                    'v.Name as venuename',
                    'pt.str_cust_card_no',
                    'of.venuegrandtotal',
                    'of.venueproducttotal',
                    'of.pickupfees',
                    'of.venuedeliverfee',
                    'of.venueshippingfee',
                    'of.venuedrivertip',
                    'of.tax_amount',
                    'of.service_charge_from_customer',
                    'of.ecommerce_fee',
                    'v.Address1 as vaddress1',
                    'v.Address2 as vaddress2',
                    'v.City as vcity',
                    'v.State as vstate',
                    'v.Country as vcountry',
                    'v.Zip as vzip',
                    'v.Phone as vPhone',
                    'v.VenueId as VenueId',
                    'v.VenueLogo as VenueLogo',
                    'of.Id as ovid',
                    'v.timeZone',
                    'v.Venueid'
                ])
                ->where('of.orderid', $insert_order)
                ->get();

            foreach ($details as $odetails) {
                $orders = DB::table('orderitems as ot')->join('ordervenue as of', 'ot.ordervenueid', '=', 'of.Id')
                    ->join('product as p', 'p.ProductId', '=', 'ot.pid')
                    ->select('ot.quantity', 'ot.name', 'ot.productformat', 'ot.price', 'p.SKU', 'ot.otype')
                    ->where('ot.order_id', $insert_order)
                    ->where('of.Id', $odetails->ovid)
                    ->get();
                $get_email = DB::table('ordervenue as ov')->join('orderitems as oi', 'oi.ordervenueid', '=', 'ov.Id')
                    ->join('biz_users as bu', 'bu.venueid', '=', 'ov.venueid')
                    ->join('users as u', 'u.Id', '=', 'ov.userid')
                    ->select('bu.email as bizemail', 'bu.name as bizname', 'u.name as username', 'u.email as useremail', 'oi.otype')
                    ->where('ov.orderid', $insert_order)
                    ->where('ov.Id', $odetails->ovid)
                    ->where('bu.biz_users_role', '1')
                    ->first();

                $order_type = DB::table('orderitems as ot')->join('ordervenue as of', 'ot.ordervenueid', '=', 'of.Id')
                    ->join('product as p', 'p.ProductId', '=', 'ot.pid')
                    ->select('ot.otype')
                    ->where('ot.order_id', $insert_order)
                    ->where('of.Id', $odetails->ovid)
                    ->first();

                $newordertype = '';
                $ordertypedata = $order_type->otype;
                if ($ordertypedata == 'pickup') {
                    $newordertype = 'Pickup';
                    $emailConfigType = VenueEmailConfig::TYPE_PICKUP_ORDER_PLACED;
                }
                if ($ordertypedata == 'delivery') {
                    $newordertype = 'Delivery';
                    $emailConfigType = VenueEmailConfig::TYPE_DELIVERY_ORDER_PLACED;
                }
                if ($ordertypedata == 'shipping') {
                    $newordertype = 'Shipping';
                    $emailConfigType = VenueEmailConfig::TYPE_SHIPPING_ORDER_PLACED;
                }
                if ($get_email != null) {
                    $appName = getAppConfig('name');

                    $emailConfigText = VenueEmailConfig::where([
                        'venue_id' => $odetails->VenueId,
                        'type' => $emailConfigType
                    ])->first();

                    EmailQueue::add([
                        'view' => 'mails.sendmail',
                        'data' => [
                            'details' => $odetails,
                            'orders' => $orders,
                            'newordertype' => $newordertype,
                            'orderId' => $insert_order,
                            'orderDetails' => $order,
                            'emailConfigText' => $emailConfigText
                        ],
                        'subject' => "New {$appName} {$newordertype} order # {$insert_order} has been placed",
                        'to_email' => $get_email->useremail,
                        'to_name' => $get_email->username,
                        'cc_email' => $get_email->bizemail,
                        'cc_name' => $get_email->bizname,
                        'bcc_email' => getAppConfig('email.bcc_email'), 
                        'bcc_name' => getAppConfig('email.bcc_name')
                    ]);
                }

                BizNotificationQueue::createNotifyBizVenueUsers($odetails->Venueid, $newordertype, $insert_order);
            }

            DB::table('cart')->where('userid', $user_id)->delete();
            DB::table('cartvenue')->where('userid', $user_id)->delete();
            return $insert_order;
        }
    }

    public function getOrderVenueTimeZone()
    {
        $venue = OrderVenue::join('venue', 'venue.VenueId', '=', 'ordervenue.venueid')->select([
            'venue.timeZone',
            'ordervenue.orderid'
        ])
            ->where([
                'ordervenue.orderid' => $this->Id
            ])
            ->first();
        if (null != $venue)
            return $venue->timeZone;
    }

    static public function getVenueTimeZoneByOrder($id)
    {
        $venue = OrderVenue::join('venue', 'venue.VenueId', '=', 'ordervenue.venueid')->select([
            'venue.timeZone',
            'ordervenue.orderid'
        ])
            ->where([
                'ordervenue.orderid' => $id
            ])
            ->first();
        if (null != $venue)
            return $venue->timeZone;
    }

    public function getCustomDeliveryPickupSlot($deliveryPickupSlot)
    {
        $deliveryPickupSlot = explode(' ', $deliveryPickupSlot);
        list($date, $timeSlot, $dayName) = $deliveryPickupSlot;
        return date('d M yy', strtotime($date)) . ' ' . $timeSlot . ' ' . $dayName;
    }
}
