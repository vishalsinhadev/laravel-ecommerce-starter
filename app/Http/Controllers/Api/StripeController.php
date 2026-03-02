<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\OrderError;
use Illuminate\Support\Facades\Log;
use App\Models\CartVenue;
use App\Models\EmailQueue;
use App\Models\UserGiftCardBalance;
use App\Models\Coupon\CouponCodeHistory;
use App\Models\OrderVenue;

class StripeController extends Controller
{

    public function stripe_apk_payment(Request $request)
    {
        $giftCardAmount = $request->get('gift_card_amount', '');
        $couponCode = $request->get('coupon_code', null);
        $grand_total = $request->get('amount');
        $user_id = getLoggedInUserId();

        $grand_totalVenue = CartVenue::where([
            'userid' => $user_id
        ])->sum('venuegrandtotal');

        if (($grand_total != $grand_totalVenue) && ($giftCardAmount != '')) {
            EmailQueue::add([
                'view' => 'mails.critical',
                'data' => [
                    'data' => 'Price Mismatch for user : ' . $user_id . ' Grand Total : ' . $grand_total . ' Venue Total : ' . $grand_totalVenue
                ],
                'subject' => "Price Mismatch in stripe",
                'to_email' => getAppConfig('email.bcc_email'),
                'to_name' => getAppConfig('email.bcc_name'),
                'cc_email' => null,
                'cc_name' => null,
                'bcc_email' => null,
                'bcc_name' => null
            ]);
            return json_encode(array(
                'status' => 0,
                'response' => 'Your Order not processed due to price mismatch.'
            ));
        }
        $grand_total = $grand_totalVenue;

        $user_data = User::where([
            'Id' => $user_id
        ])->first();
        $amount = number_format(($grand_total * 100), 0, '', '');
        try {
            DB::beginTransaction();

            if ($giftCardAmount != '') {
                UserGiftCardBalance::handleOrderAmount($giftCardAmount, $user_id);
            }

            $insert_pay_method = Orders::createPayment($user_id, $user_data, $request, $grand_total, $amount, 'Order From APP');

            if ($couponCode != null) {
                CouponCodeHistory::where([
                    'user_id' => getLoggedInUserId(),
                    'code' => $couponCode
                ])->update([
                    'state_id' => CouponCodeHistory::STATE_APPLY
                ]);
            }

            if ($insert_pay_method) {
                DB::commit();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Success'
                ));
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();
            OrderError::createOrderErrorOnFailed($user_id, $grand_total, $e->getMessage());
            return json_encode(array(
                'status' => 0,
                'response' => $e->getMessage(),
                'detail' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ));
        }

        // venueId
        // ProductId
        // ProductName
        // Format
        // Quantity
        // Price 
        // FE Amount
        // BE Amount

        // Sent to bcc 
        // order_discripency

        //Something went wrong with your purchase. Please remove all items from your cart and try again. If this problem persists, please email us at {{bcc}}


        return json_encode(array(
            'status' => 0,
            'response' => 'Please Try again'
        ));
    }
}
