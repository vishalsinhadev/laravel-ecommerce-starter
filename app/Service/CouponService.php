<?php
namespace App\Service;

use App\Models\Coupon\CouponCodeHistory;
use App\Models\Coupon\CouponCode;
use App\Models\Orders;

/**
 *
 * @author Sinha
 *        
 */
class CouponService
{

    function isUnderLimit($model)
    {
        $limit = $model->limit;
        $couponHistory = CouponCodeHistory::where([
            'code' => $model->code,
            'user_id' => getLoggedInUserId()
        ])->count();
        if ($limit < $couponHistory) {
            return true;
        }
        return false;
    }

    function isMinPurchase($model, $cartAmount)
    {
        $minPurchase = $model->min_purchase;
        if ($cartAmount < $minPurchase) {
            return true;
        }
        return false;
    }

    function isExpired($couponCode, $venueId)
    {
        $model = CouponCode::where([
            'venue_id' => $venueId,
            'code' => $couponCode
        ])->whereDate('valid_from', '<=', date('Y-m-d'))->whereDate('valid_to', '>=', date('Y-m-d'))->first();
        if ($model == null) {
            return true;
        }
        return false;
    }

    function isUsed($userId, $couponCode)
    {
        $model = CouponCodeHistory::where([
            'user_id' => $userId,
            'code' => $couponCode
        ])->whereNotIn('state_id', [
            CouponCodeHistory::STATE_PENDING,
            CouponCodeHistory::STATE_CANCEL
        ])->first();
        if ($model != null) {
            return true;
        }
        return false;
    }

    function isFirstPurchase($userId)
    {
        $order = Orders::where([
            'userid' => $userId
        ])->first();
        if ($order != null) {
            return true;
        }
        return false;
    }

    function isOrderValidFor($model, $orderType)
    {
        $validFor = $model->valid_for;
        $arr = explode(',', $validFor);
        if (in_array($orderType, $arr)) {
            return true;
        }
        return false;
    }

    public function validate($request, $grandtotal)
    {
        $userId = getLoggedInUserId();
        $couponCode = $request->get('coupon_code');
        $venueId = $request->get('venue_id');
        $cartAmount = $grandtotal;// $request->get('cart_amount');
        $orderType = $request->get('order_type'); // delivery, pickup, shipping

        $model = CouponCode::where([
            'venue_id' => $venueId,
            'code' => $couponCode
        ])->first();
        if ($model == null){
            return [
                'message' => 'Coupon Code Not found',
                'status' => false
            ];
        }
        if ($model->first_purchase == 1) {
            $isFirstPurchase = $this->isFirstPurchase($userId);
            if ($isFirstPurchase == true) {
                return [
                    'message' => 'Only valid for first purchase',
                    'status' => false
                ];
            }
        }
        $isOrderValidFor = $this->isOrderValidFor($model, $orderType);
        if ($isOrderValidFor == false) {
            return [
                'message' => 'Not Valid for ' . $orderType,
                'status' => false
            ];
        }

        $isUsed = $this->isUsed($userId, $couponCode);
        if ($isUsed == true) {
            return [
                'message' => 'Already Used',
                'status' => false
            ];
        }
        $isExpired = $this->isExpired($couponCode, $venueId);
        if ($isExpired == true) {
            return [
                'message' => 'Expired',
                'status' => false
            ];
        }
        $isMinPurhase = $this->isMinPurchase($model, $cartAmount);
        if ($isMinPurhase == true) {
            return [
                'message' => 'Min Purchase',
                'status' => false
            ];
        }
        return [
            'message' => '',
            'status' => true
        ];
    }
}