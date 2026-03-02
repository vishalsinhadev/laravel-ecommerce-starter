<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VenueSetting;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;

/**
 * Class AuthController
 *
 * @group Auth
 * @package App\Http\Controllers
 */
class ElavonController extends Controller
{
    public $serviceUrl;
    public $tokenUrl;
    
    public function __construct()
    {
        $this->serviceUrl = getAppConfig('elavon_url');
        $this->tokenUrl = getAppConfig('elavon_token_url');
    }

    function getConfigData(){
        $user_id =getLoggedInUserId();
        $cart = DB::table('cart')->where('userid', $user_id)->first();
        if(isset($cart->venueid)) {
            $venueSetting = VenueSetting::where([
                'venue_id' => $cart->venueid
            ])->first();

            if(isset($venueSetting->venue_id)) {
                $elavonConfig =json_decode($venueSetting->elavon_config,true);
                if(!empty($elavonConfig)) {
                    return $elavonConfig;
                } else {
                    return null;
                }
            } else {
                return null;
            }
        } else{
            return null;
        }
    }

    function getToken(Request $request) {
        $user_id =getLoggedInUserId();
        $user_data = User::where([
            'Id' => $user_id
        ])->first();
        $this->validate($request, [
            'first_name' => 'required',
            'card_no' => 'required',
            'exp_date' => 'required|min:4|max:4',
            'avs_zip' => 'required',
            'ssl_cvv2cvc2' => 'required',
        ]);

        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_transaction_type'] = "ccgettoken";
            $params['ssl_card_number'] = $request->get('card_no');
            $params['ssl_exp_date'] = $request->get('exp_date');
            $params['ssl_verify'] = "Y";
            $params['ssl_add_token'] = "Y";
            $params['ssl_first_name'] = $request->get('first_name');
            $params['ssl_bin_lookup'] = "N";
            $params['ssl_card_present'] = "N";
            $params['ssl_avs_address'] = $user_data->Address1;
            $params['ssl_cvv2cvc2'] = $request->get('ssl_cvv2cvc2');
            // $params['ssl_cvv2cvc2_indicator'] = $request->get('ssl_cvv2cvc2_indicator');
            $params['ssl_cvv2cvc2_indicator'] = 2;
            $params['ssl_avs_zip'] = $request->get('avs_zip');

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            if(isset($response['errorCode'])) {
                return $this->errorsWithMessage(true, $response['errorMessage'], 500);
            } else if($response['ssl_token'] == null && empty($response['ssl_token']) && isset($response['ssl_token_response'])) {
                return $this->errorsWithMessage(true, $response['ssl_token_response'], 500);
            } else {
                $number = substr($response['ssl_card_number'], -4);
                $user_data->update([
                    'elavon_mu_token' => $response['ssl_token'],
                    'elavon_last_card_no' => $number
                ]);
                return $this->successWithMessage($response,200);
            }
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }

    public function void(Request $request) {
        $this->validate($request, [
            'transaction_id' => 'required',
        ]);
        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_show_form'] = "false";
            $params['ssl_transaction_type'] = "ccvoid";
            $params['ssl_txn_id'] = $request->get('transaction_id');

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            if(isset($response['errorCode'])) {
                return $this->errorsWithMessage(true, $response['errorMessage'], 500);
            } else {
                return $this->successWithMessage($response, 200);
            }
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }

    public function complete(Request $request) {
        $this->validate($request, [
            'transaction_id' => 'required',
        ]);
        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_transaction_type'] = "cccomplete";
            $params['ssl_txn_id'] = $request->get('transaction_id');

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            if(isset($response['errorCode'])) {
                return $this->errorsWithMessage(true, $response['errorMessage'], 500);
            } else {
                return $this->successWithMessage($response, 200);
            }
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }

    public function refund(Request $request) {
        $this->validate($request, [
            'transaction_id' => 'required',
        ]);
        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_transaction_type'] = "ccreturn";
            $params['ssl_amount'] = $request->get('amount');
            $params['ssl_txn_id'] = $request->get('transaction_id');

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            if(isset($response['errorCode'])) {
                return $this->errorsWithMessage(true, $response['errorMessage'], 500);
            } else {
                return $this->successWithMessage($response, 200);
            }
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }

    public function updateAmount(Request $request) {
        $this->validate($request, [
            'transaction_id' => 'required',
            'amount' => 'required',
        ]);
        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_transaction_type'] = "ccauthonly";
            $params['ssl_show_form'] = "false";
            $params['ssl_amount'] = $request->get('amount');
            $params['ssl_txn_id'] = $request->get('transaction_id');

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            if(isset($response['errorCode'])) {
                return $this->errorsWithMessage(true, $response['errorMessage'], 500);
            } else {
                return $this->successWithMessage($response,200);
            }
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }

    public function transactionToken(Request $request) {
        $this->validate($request, [
            'amount' => 'required',
        ]);
        $firstName = (auth()->check()) ? auth()->user()->FirstName  : null;
        $lastName = (auth()->check()) ? auth()->user()->LastName  : null;
        $elavonConfig = $this->getConfigData();
        if(!empty($elavonConfig)) {
            $params['ssl_merchant_id'] = $elavonConfig['ssl_merchant_id'];
            $params['ssl_user_id'] = $elavonConfig['ssl_user_id'];
            $params['ssl_pin'] = $elavonConfig['ssl_pin'];
            $params['ssl_vendor_id'] = $elavonConfig['ssl_vendor_id'];
            $params['ssl_result_format'] = "ascii";
            $params['ssl_show_form'] = "false";
            $params['ssl_transaction_type'] = "ccgettoken";
            $params['ssl_add_token'] = "Y";
            $params['ssl_get_token'] = "Y";
            $params['ssl_first_name'] = $firstName;
            $params['ssl_last_name'] = $lastName;
            $params['ssl_amount'] = $request->get('amount');
            $params['ssl_verify'] = "Y";

            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->tokenUrl, [
                'form_params' => $params
            ])->getBody()->getContents();
            return $this->successWithMessage($result ,200);
        } else{
            return $this->errorsWithMessage(true, "Elavon Config data not exist", 500);
        }
    }
}