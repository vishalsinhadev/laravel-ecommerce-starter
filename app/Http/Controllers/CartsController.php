<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use App\Models\Cart;
use App\Models\CartVenue;
use App\Models\NotificationQueue;
use App\Models\Venue;
use App\Models\VenueProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\VenueTax;
use App\Models\VendorFee;
use App\Http\Resources\VendorFeeResource;
use App\Http\Resources\VenueTaxResource;
use App\Models\OrderVenue;
use App\Models\Coupon\CouponCode;
use App\Service\CouponService;
use App\Models\Coupon\CouponCodeHistory;
use App\Http\Resources\Cart\CartResource;
use App\Http\Resources\Cart\CartVenueResource;

class CartsController extends Controller
{
    use ApiResponseTrait;

    public $coupon;

    public function __construct(CouponService $service)
    {
        $this->coupon = $service;
    }

    public function getCartCount(Request $request)
    {
        $data = [];
        $notification = 0;
        $cart = 0;
        $userId = getLoggedInUserId();
        if ($userId != null) {
            $cart = Cart::where([
                'userid' => $userId
            ])->count();
        } elseif ($request->get('device_token', '') != '') {
            $cart = Cart::where([
                'devicetoken' => $request->get('device_token')
            ])->count();
        }
        if ($userId != '') {
            $notification = NotificationQueue::where([
                'userid' => $userId,
                'readnotification' => '0',
                'status' => NotificationQueue::STATUS_SENT
            ])->count();
        }
        $data['cart-count'] = $cart;
        $data['notification-count'] = $notification;
        return $this->successWithData($data);
    }

    //NOT In Use
    public function store(Request $request)
    {
        $userId = getLoggedInUserId();
        $details = $request->get('details', []);
        $couponCode = $request->get('coupon_code', null);
        $venueCartDetails = $request->get('venue_cart_details', null);
        $prices = [];
        $cartId = '';
        if (count($details) > 0) {
            $errors = [];

            foreach ($details as $key => $detail) {
                $products = VenueProduct::where([
                    'ProductId' => $detail['product_id'],
                    'VenueId' => $detail['venue_id'],
                    'productformatid' => $detail['format_id']
                ])->first();
                if ($products != null) {
                    $isValid = $products->isValidToAddToCart($detail, $key, $details);

                    if (count($isValid) > 0) {
                        $errors = array_merge($errors, $isValid);
                    }
                    $prices[$key] = [
                        'price' => $products->Price,
                        'venue_product_id' => $products->Id
                    ];
                } else {
                    $name = $detail['product_name'];
                    $pfname = $detail['product_format_name'];
                    $errors[] = [
                        'type' => 'quantity',
                        'quantity' => "{$name} {$pfname} is Out of stock, Please update your cart and try again."
                    ];
                    return $this->errorsWithMessage($errors, '', 500);
                }
            }
            if (count($errors) > 0) {
                return $this->errorsWithMessage($errors, '', 500);
            }
            Cart::where([
                'userid' => $userId
            ])->delete();
            CartVenue::where([
                'userid' => $userId
            ])->delete();
            foreach ($details as $key => $detail) {
                $newprice = $prices[$key]['price'] * $detail['quantity'];
                $cart = Cart::where([
                    'userid' => $userId,
                    'devicetoken' => $detail['device_token'],
                    'vpid' => $prices[$key]['venue_product_id']
                ])->first();
                if ($cart == null) {
                    $cart = new Cart();
                }
                $cart->userid = $userId;
                $cart->name = $detail['product_name'];
                $cart->quantity = $detail['quantity'];
                $cart->price = $prices[$key]['price'];
                $cart->photo = $detail['product_logo'];
                $cart->venuename = $detail['venue_name'];
                $cart->pid = $detail['product_id'];
                $cart->otype = $detail['order_type'];
                $cart->vpid = $prices[$key]['venue_product_id'];
                $cart->productformat = $detail['product_format_name']; // $detail['format_id'];
                $cart->venueid = $detail['venue_id'];
                $cart->devicetoken = $detail['device_token'];
                $cart->comesform = $detail['comes_from'];
                $cart->newprice = $newprice;
                $cart->venue_tax = VenueTax::calculateTaxAmount($detail['venue_id'], $detail['product_id'], $newprice);
                $cart->delivery_pickup_slot = isset($detail['delivery_pickup_slot']) ? $detail['delivery_pickup_slot'] : null;
                $cart->save();
                if ($cartId == '') {
                    $cartId = $cart->Id;
                }
            }
            if ($venueCartDetails != null) {
                $venueId = $details[0]['venue_id'];
                $grandtotal = 0;
                $pickupAmount = 0;
                $delamount = 0;
                $shipamount = 0;
                $driveamount = 0;
                $taxAmount = 0;
                $drivertipnew = $venueCartDetails['tip'];
                $driverTipType = $venueCartDetails['drivertiptype']; // percentage / custom
                $cartDetail = Cart::where([
                    'userid' => $userId,
                    'venueid' => $venueId
                ])->first();

                $vdproduttotal = Cart::where([
                    'userid' => $userId,
                    'venueid' => $venueId
                ])->value(DB::raw("SUM(newprice)"));

                $venue = Venue::where([
                    'VenueId' => $details[0]['venue_id']
                ])->first();
                if ($cartDetail->otype == 'pickup') {
                    if ($venue->pickupfeestype == 'dollar') {
                        $pickupAmount = $venue->pickupfees;
                    } else {
                        $pickupAmount = ($venue->pickupfees / 100) * $vdproduttotal;
                    }
                    $pickupAmount = number_format((float) $pickupAmount, 2, '.', '');
                    if ($pickupAmount > 0) {
                        $grandtotal += $pickupAmount;
                    } else {
                        $pickupAmount = 0;
                    }
                }
                $couponAmount = 0;
                if ($couponCode != null && getLoggedInUserId()) {
                    $isValid = $this->coupon->validate($request, $request->get('cart_amount'));

                    if ($isValid['status'] == false) {
                        return $this->errorsWithMessage($isValid, 'this coupon is not valid.', 500);
                    }
                    $couponModel = CouponCode::where([
                        'code' => $couponCode,
                        'venue_id' => $details[0]['venue_id']
                    ])->first();
                    if ($couponModel != null) {
                        $type = $couponModel->type;
                        if ($type == 'dollar') {
                            $couponAmount = $couponModel->value;
                        } else {
                            $couponAmount = ($couponModel->value / 100) * $vdproduttotal;
                        }
                    }
                    CouponCodeHistory::create([
                        'user_id' => getLoggedInUserId(),
                        'venue_id' => $details[0]['venue_id'],
                        'code' => $couponCode,
                        'state_id' => CouponCodeHistory::STATE_PENDING
                    ]);
                }
                if ($couponAmount > 0) {
                    $couponAmount = number_format((float) $couponAmount, 2, '.', '');
                    $grandtotal -= $couponAmount;
                }

                if ($cartDetail->otype == 'delivery') {
                    if ($venue->deliveryfeestype == 'dollar') {
                        $delamount = $venue->deliveryfees;
                    } else {
                        $delamount = ($venue->deliveryfees / 100) * $vdproduttotal;
                    }
                    if ($venue->wawedeliveryfeesabove == '' || $vdproduttotal < $venue->wawedeliveryfeesabove) {
                        $grandtotal += $delamount;
                    } else {
                        $delamount = 0;
                    }
                    $drivertip = $drivertipnew;

                    if ($driverTipType == 'custom') {
                        $driveamount = $drivertip;
                    } else {
                        $driveamount = ($drivertip / 100) * $vdproduttotal;
                    }

                    $driveamount = number_format((float) $driveamount, 2, '.', '');
                    $grandtotal += $driveamount;
                }
                if ($cartDetail->otype == 'shipping') {
                    $sdproduttotal = $vdproduttotal;
                    if ($venue->shippingfeestype == 'dollar') {
                        $shipamount = $venue->shippingfees;
                    } else {
                        $shipamount = ($venue->shippingfees / 100) * $sdproduttotal;
                    }
                    $shipamount = number_format((float) $shipamount, 2, '.', '');
                    if ($venue->waveshippingfeesabove == '' || $sdproduttotal < $venue->waveshippingfeesabove) {
                        $grandtotal += $shipamount;
                    } else {
                        $shipamount = 0;
                    }
                }
                // if ($venue->tax_fees_value > 0) {
                // if ($venue->tax_fees_type == 'dollar') {
                // $taxAmount = $venue->tax_fees_value;
                // } else {
                // $taxAmount = ($venue->tax_fees_value / 100) * $vdproduttotal;
                // }
                // $taxAmount = number_format((float) $taxAmount, 2, '.', '');
                // $grandtotal += $taxAmount;
                // }
                $taxAmount = Cart::where([
                    'userid' => $userId,
                    'venueid' => $venueId
                ])->sum('venue_tax');
                if ($taxAmount > 0) {
                    $grandtotal += $taxAmount;
                }

                $serviceCharge = VendorFee::where([
                    'venue_id' => $venueId
                ])->first();
                $serviceChargeFromCustomer = 0;
                if ($serviceCharge != null) {
                    if ($cartDetail->otype == 'pickup') {
                        if ($serviceCharge->pickup_service_charge_to_customer == 1) {
                            $serviceChargeFromCustomer = 1;
                        }
                    }
                    if ($cartDetail->otype == 'delivery') {
                        if ($serviceCharge->delivery_service_charge_to_customer == 1) {
                            $serviceChargeFromCustomer = 1;
                        }
                    }
                    if ($cartDetail->otype == 'shipping') {
                        if ($serviceCharge->shipping_service_charge_to_customer == 1) {
                            $serviceChargeFromCustomer = 1;
                        }
                    }
                    $serviceChargeAmount = OrderVenue::getApplicationFee($venueId, $grandtotal, $cartDetail->otype);
                    $serviceChargeAmount = number_format((float) $serviceChargeAmount, 2, '.', '');
                    if ($serviceChargeFromCustomer == 1) {
                        $grandtotal += $serviceChargeAmount;
                    }
                }

                // print_r([
                // 'a' => $venueId,
                // 'b' => $grandtotal,
                // 'c' => $cartDetail->otype,
                // 'd' => $serviceChargeAmount,
                // 'e' => ($vdproduttotal + $taxAmount)
                // ]);
                // die();

                $grandtotal += $vdproduttotal;
                $cartVenue = CartVenue::where([
                    'userid' => $userId,
                    'venueid' => $details[0]['venue_id']
                ])->first();
                if ($cartVenue == null) {
                    $cartVenue = new CartVenue();
                }
                $cartVenue->cartid = $cartId;
                $cartVenue->userid = $userId;
                $cartVenue->venueid = $details[0]['venue_id'];
                $cartVenue->venuegrandtotal = $grandtotal;
                $cartVenue->venueproducttotal = $vdproduttotal;
                $cartVenue->venuepickupfee = $pickupAmount;
                $cartVenue->venuedeliverfee = $delamount;
                $cartVenue->venueshippingfee = $shipamount;
                $cartVenue->venuedrivertip = $driveamount;
                $cartVenue->tax_amount = $taxAmount;
                $cartVenue->coupon_amount = $couponAmount;
                $cartVenue->service_charge_from_customer = $serviceChargeFromCustomer;
                $cartVenue->service_charge_amount = $serviceChargeAmount;
                $cartVenue->save();
                array_push($details, [
                    'total_amount' => $grandtotal
                ]);
                return $this->successWithData($details, 'Cart Added Successfully');
            }
        }
    }

    public function getCarts(Request $request)
    {
        $data = [];
        $userId = getLoggedInUserId();
        // $deviceToken = $request->get('device_token');
        $carts = Cart::where([
            'userid' => $userId
        ])->get();
        $cartVenue = CartVenue::where([
            'userid' => $userId
        ])->get();

        $data['result'] = CartResource::collection($carts);
        $data['cartVenue'] = CartVenueResource::collection($cartVenue);

        return $this->successWithData($data);
    }

    public function getTaskAndService(Request $request)
    {
        $data = [];
        $venueId = $request->get('venue_id');
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            if ($venue == null) {
                return $this->errorsWithMessage(true, 'Venue Not Found', 500);
            }
            $venueId = $venue->VenueId;
        }
        $serviceCharge = VendorFee::where('venue_id', $venueId)->first();
        $venueTaxes = VenueTax::where('venue_id', $venueId)->get();
        $data['result'] = [
            'service_charge' => new VendorFeeResource($serviceCharge),
            'venue_taxes' => VenueTaxResource::collection($venueTaxes)
        ];
        return $this->successWithData($data);
    }
}
