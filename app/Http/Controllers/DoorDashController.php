<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use App\Models\BizUsers;
use App\Models\Orders;
use App\Models\Venue;
use App\Service\Delivery\DoorDashService;
use Illuminate\Http\Request;

class DoorDashController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct()
    {
        $this->service = new DoorDashService();
    }

    public function estimation(Request $request)
    {
        try {
            $data = $this->service->estimation(99);
            return $this->successWithData($data, "Successfully Created");
        } catch (\Exception $e) {
            return $this->errorsWithMessage(true, $e->getMessage(), 500);
        }
    }

    public function deliveryStatus(Request $request)
    {
        $jwt = $this->createJwt();
        $id = $request->get('id');

        $headers = array(
            "Content-type: application/json",
            "Authorization: Bearer " . $jwt
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://openapi.doordash.com/drive/v2/deliveries/{$id}");
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($ch);
        print_r(json_encode($result));
    }
}