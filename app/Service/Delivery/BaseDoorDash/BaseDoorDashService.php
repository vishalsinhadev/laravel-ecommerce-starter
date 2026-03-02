<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Service\Delivery\BaseDoorDash;

class BaseDoorDashService
{
    
//     {
//         "developer_id": "9c8ce328-d915-40ca-b850-aeb0c13e0ee9",
//         "key_id": "c49dcd50-ea16-486c-babd-5245c40a99ff",
//         "signing_secret": "PzeiixK7l-PYLapI1a_1H-FWxOcsmL3f1f70eGrtP-M"
//     }

    private $developerId = '9c8ce328-d915-40ca-b850-aeb0c13e0ee9';

    private $keyId = 'c49dcd50-ea16-486c-babd-5245c40a99ff';

    private $signingSecret = 'PzeiixK7l-PYLapI1a_1H-FWxOcsmL3f1f70eGrtP-M';

    function base64UrlEncode(string $data): string
    {
        $base64Url = strtr(base64_encode($data), '+/', '-_');

        return rtrim($base64Url, '=');
    }

    function base64UrlDecode(string $base64Url): string
    {
        return base64_decode(strtr($base64Url, '-_', '+/'));
    }

    function createJwt()
    {
        $header = json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
            'dd-ver' => 'DD-JWT-V1'
        ]);

        $payload = json_encode([
            'aud' => 'doordash',
            'iss' => $this->developerId,
            'kid' => $this->keyId,
            'exp' => time() + 60,
            'iat' => time()
        ]);

        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->base64UrlDecode($this->signingSecret), true);
        $base64UrlSignature = $this->base64UrlEncode($signature);

        $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
        return $jwt;
    }
}