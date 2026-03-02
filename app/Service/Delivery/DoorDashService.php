<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Service\Delivery;

use App\Service\Delivery\BaseDoorDash\BaseDoorDashService;

class DoorDashService extends BaseDoorDashService
{

    private $developerId = '9c8ce328-d915-40ca-b850-aeb0c13e0ee9';

    private $keyId = 'c49dcd50-ea16-486c-babd-5245c40a99ff';

    private $signingSecret = 'PzeiixK7l-PYLapI1a_1H-FWxOcsmL3f1f70eGrtP-M';

    public function __construct()
    {}

    public function estimation($request)
    {
        $jwt = $this->createJwt();

        // Modify pickup and drop off addresses below
        $request_body = json_encode([
            "external_delivery_id" => "1",
            "pickup_address" => "901 Market Street 6th Floor San Francisco, CA 94103",
            "pickup_business_name" => "Wells Fargo SF Downtown",
            "pickup_phone_number" => "+16505555555",
            "pickup_instructions" => "Enter gate code 1234 on the callbox.",

            "dropoff_address" => "901 Market Street 6th Floor San Francisco, CA 94103",
            "dropoff_business_name" => "Wells Fargo SF Downtown",
            "dropoff_phone_number" => "+16505555555",
            "dropoff_instructions" => "Enter gate code 1234 on the callbox.",
            "order_value" => 1999
        ]);

        $headers = array(
            "Content-type: application/json",
            "Authorization: Bearer " . $jwt
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://openapi.doordash.com/drive/v2/estimates/");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($ch);
        return $result;
    }
}