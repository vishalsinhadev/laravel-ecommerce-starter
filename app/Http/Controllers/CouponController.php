<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use App\Models\Coupon\CouponCodeHistory;
use Illuminate\Http\Request;
use App\Models\Coupon\CouponCode;
use App\Http\Resources\CouponCode\CouponCodeResource;
use App\Service\CouponService;

class CouponController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(CouponService $service)
    {
        $this->service = $service;
    }

    public function validateCoupon(Request $request)
    {
        $this->validate($request, [
            'coupon_code' => 'required',
            'venue_id' => 'required'
        ]);
        $data = [];
        $couponCode = $request->get('coupon_code');

        $venueId = $request->get('venue_id');
        $isValid = $this->service->validate($request, $request->get('cart_amount'));

        if ($isValid['status'] == false) {
            return $this->errorsWithMessage(true, 'this coupon is not valid.', 500, $isValid);
        }
        $coupon = CouponCode::where([
            'code' => $couponCode,
            'venue_id' => $venueId
        ])->first();
        if ($coupon != null) {
            $data['result'] = new CouponCodeResource($coupon);
        }
        return $this->successWithData($data, "Success");
    }
}
