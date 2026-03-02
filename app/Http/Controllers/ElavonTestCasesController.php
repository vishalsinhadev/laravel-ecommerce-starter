<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartVenue;
use App\Models\Product;
use App\Models\VenueTax;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Class AuthController
 *
 * @group Auth
 * @package App\Http\Controllers
 */
class ElavonTestCasesController extends Controller
{
    public $merchantId = "";

    public $userId = "";

    public $pinId = "";

    public $vendorId = "";

    public $serviceUrl;

    public function __construct()
    {
        $this->serviceUrl = getAppConfig('elavon_url');
    }

    function getResponse($xmlData)
    {
        $url = getAppConfig('elavon_url');
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "xmldata=" . $xmlData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 300);
        $data = curl_exec($ch);
        curl_close($ch);
        $response = simplexml_load_string($data);
        $json = json_encode($response);
        return json_decode($json, true);
    }

    public function testMain($type) {
        $params['ssl_merchant_id'] = $this->merchantId;
        $params['ssl_user_id'] = $this->userId;
        $params['ssl_pin'] = $this->pinId;
        $params['ssl_result_format'] = "ascii";
        $params['ssl_show_form'] = "false";
        $params['ssl_transaction_type'] = $type;
        return $params;
    }

    public function testParams($type, $cardNo = null, $name, $address, $zip, $token = null, $amount = null) {
        $params['ssl_merchant_id'] = $this->merchantId;
        $params['ssl_user_id'] = $this->userId;
        $params['ssl_pin'] = $this->pinId;
        $params['ssl_result_format'] = "ascii";
        $params['ssl_show_form'] = "false";
        $params['ssl_transaction_type'] = $type;
        if($cardNo) {
            $params['ssl_card_number'] = $cardNo;
            $params['ssl_add_token'] = "Y";
            $params['ssl_cvv2cvc2'] = 121;
            $params['ssl_cvv2cvc2_indicator'] = 2;
            $params['ssl_exp_date'] = "0226";
            $params['ssl_verify'] = "Y";
            $params['ssl_amount'] = "2.00";
        }
        if($token) {
            $params['ssl_amount'] = $amount;
            $params['ssl_token'] = $token;
        }
        $params['ssl_avs_address'] = $address;
        $params['ssl_avs_zip'] = $zip;

        return $params;
    }

    public function testParams1($type, $request, $token = null, $amount= null ) {
        $params['ssl_merchant_id'] = $this->merchantId;
        $params['ssl_user_id'] = $this->userId;
        $params['ssl_pin'] = $this->pinId;
        $params['ssl_result_format'] = "ascii";
        $params['ssl_show_form'] = "false";
        $params['ssl_transaction_type'] = $type;
        if($request->get('card_no')) {
            $params['ssl_card_number'] = $request->get('card_no');
            $params['ssl_add_token'] = "Y";
            $params['ssl_cvv2cvc2'] = $request->get('ssl_cvv2cvc2');
            $params['ssl_cvv2cvc2_indicator'] = 2;
            $params['ssl_exp_date'] = "0226";
            $params['ssl_verify'] = "Y";
        }
        if($token) {
            $params['ssl_amount'] = $amount;
            $params['ssl_token'] = $token;
        }
        $params['ssl_avs_address'] = $request->get('avs_address');
        $params['ssl_avs_zip'] = $request->get('avs_zip');

        return $params;
    }

    public function testCase($formParams) {
        try {
            $client = new Client(); // GuzzleHttp\Client
            $result = (string) $client->post($this->serviceUrl, [
                'form_params' => $formParams
            ])->getBody()->getContents();
            $response = [];
            foreach (explode("\n", $result) as $part) {
                $pParts = explode('=', $part);
                if (isset($pParts[1])) {
                    $response[$pParts[0]] = $pParts[1];
                }
            }
            return $response;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function tc1001(Request $request)
    {
        $token = $this->testCase($this->testParams1('ccgettoken', $request));
        if(isset($token['errorCode'])) {
            return $this->errorsWithMessage(true, $token['errorMessage'], 500);
        } else {
            return $this->successWithMessage($token,200);
        }
    }

    public function tc1002(Request $request)
    {
        $data = $this->testCase(
            $this->testParams(
                'ccgettoken',
                '370000000000002',
                'Lida Moore',
                '1301 Carriage Court',
                '92024'
            ));
        return $this->successWithMessage($data,200);
    }

    public function tc1003(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '36111111111111', 'Milca Estévez', '4260 C Street # 7119, Wrentham, MA', '02093'));
        return $this->successWithMessage($data,200);
    }

    public function tc1004(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '5121212121212124', 'Ianina Jurado', '4715 Small Street', '10005'));
        return $this->successWithMessage($data,200);
    }
    
    public function tc1005(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '370000000000002', 'Hedda Ruiz', '3993 Deans Lane # 548', '10590'));
        return $this->successWithMessage($data,200);
    }

    public function tc1006(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '4000000000000002', 'Alphonse Gladu', '1288 Thompson Street', '90247'));
        return $this->successWithMessage($data,200);
    }

    public function tc1007(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '6011000000000004', 'Myrna Negrete', '3263 Lynn Ogden Lane', '75938'));
        return $this->successWithMessage($data,200);
    }

    public function tc1008(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '370000000000002', 'Thomas Goodman', '4290 Ash Avenue # 4198', '63101'));
        return $this->successWithMessage($data,200);
    }

    public function tc1009(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '6011000000000004', 'Alberto Dunn', '1661 Dale Avenue', '98109'));
        return $this->successWithMessage($data,200);
    }

    public function tc1010(Request $request)
    {
        $data = $this->testCase($this->testParams('ccgettoken', '6011000000000004', 'Marjolaine Boucher', '3163 Ingram Road', '27401'));
        return $this->successWithMessage($data,200);
    }

    public function tc1011(Request $request)
    {
        $user_id = '';
        $taxAmount = CartVenue::where([
            'userid' => $user_id
        ])->select([DB::raw("SUM(tax_amount) AS tax_amount"), DB::raw("SUM(coupon_amount) AS coupon_amount")])->first();
        $cartDetails = Cart::where([
            'userid' => $user_id
        ])->get();
        $code = getAppConfig('commodity_code');
        $xmlData = '
                <ssl_merchant_id>%s</ssl_merchant_id>
                <ssl_user_id>%s</ssl_user_id>
                <ssl_pin>%s</ssl_pin>
                <ssl_vendor_id>%s</ssl_vendor_id>
                <ssl_transaction_type>ccauthonly</ssl_transaction_type>
                <ssl_token>%s</ssl_token>
                <ssl_merchant_initiated_unscheduled>Y</ssl_merchant_initiated_unscheduled>
                <ssl_amount>%s</ssl_amount>
                <ssl_invoice_number>%s</ssl_invoice_number>
                <ssl_level3_indicator>Y</ssl_level3_indicator>
                <ssl_salestax>%s</ssl_salestax>
                <ssl_discount_amount>%s</ssl_discount_amount>
                <ssl_customer_code>%s</ssl_customer_code>
                <ssl_order_date>%s</ssl_order_date>';
                if(strtolower($request->get('elevon_card_type')) == "visa") {
                    $xmlData .= '<ssl_salestax_indicator>1</ssl_salestax_indicator>';
                    $xmlData .= '<ssl_national_tax_indicator>1</ssl_national_tax_indicator>';
                    $xmlData .= '<ssl_national_tax_amount>'.$taxAmount->tax_amount.'</ssl_national_tax_amount>';
                } 
                if(strtolower($request->get('elevon_card_type')) == "mc") {
                    $xmlData .='<ssl_salestax_indicator>Y</ssl_salestax_indicator>';
                    $xmlData .='<ssl_national_tax_indicator>Y</ssl_national_tax_indicator>';
                    $xmlData .='<ssl_national_tax_amount>'.$taxAmount->tax_amount.'</ssl_national_tax_amount>';
                }
                if ($request->get('card_holder_name', null) != null) {
                    $xmlData .= '<ssl_first_name>'.$request->get('card_holder_name').'</ssl_first_name>';
                }
                if ($request->get('zip_code', null) != null) {
                    $xmlData .= '<ssl_avs_address>one</ssl_avs_address>';
                    $xmlData .= '<ssl_avs_zip>twu</ssl_avs_zip>';
                }
            $xmlData = sprintf(
                $xmlData,
                $this->merchantId,
                $this->userId,
                $this->pinId,
                $this->vendorId,
                $request->get('token'),
                1.00,
                1,
                $taxAmount->tax_amount,
                $taxAmount->coupon_amount,
                $user_id,
                Carbon::parse(Carbon::now())->format('ymd')
            );

            $lineItemXML= '';
            foreach ($cartDetails as $key => $value) {
                if(!empty($value)) {
                    $itemTotal =  $value->newprice - $value->venue_tax;
                    $productDept = Product::select('maincatid')->where([
                        'ProductId' => $value->pid
                    ])->first();
                    $getTax = VenueTax::where([
                        'venue_id' => $value->venueid,
                        'dept' => VenueTax::getDept($productDept->maincatid)
                    ])->first();
                    if ($getTax->tax_type == 'percentage' && $getTax != null) {
                        $taxRate = $getTax->tax_value; 
                    } else {
                        $taxRate = 0.00; 
                    }
                    $productXML = '<product>
                        <ssl_line_Item_commodity_code>%s</ssl_line_Item_commodity_code>
                        <ssl_line_Item_description>%s</ssl_line_Item_description>
                        <ssl_line_Item_product_code>%s</ssl_line_Item_product_code>
                        <ssl_line_Item_quantity>%s</ssl_line_Item_quantity>
                        <ssl_line_Item_unit_cost>%s</ssl_line_Item_unit_cost>
                        <ssl_line_Item_tax_amount>%s</ssl_line_Item_tax_amount>
                        <ssl_line_Item_extended_total>%s</ssl_line_Item_extended_total>
                        <ssl_line_Item_total>%s</ssl_line_Item_total>
                        <ssl_line_Item_unit_of_measure>%s</ssl_line_Item_unit_of_measure>
                        <ssl_line_Item_tax_rate>%s</ssl_line_Item_tax_rate>
                        <ssl_line_Item_discount_indicator>N</ssl_line_Item_discount_indicator>
                        <ssl_line_Item_tax_indicator>Y</ssl_line_Item_tax_indicator>
                        <ssl_line_Item_tax_type>041</ssl_line_Item_tax_type>
                    </product>
                    ';
        
                    $productXML = sprintf(
                        $productXML,
                        $code,
                        $value->name,
                        $value->Id,
                        $value->quantity,
                        $value->price,
                        $value->venue_tax,
                        $value->newprice,
                        $itemTotal,
                        $value->productformat,
                        $taxRate
                    );
                    $lineItemXML .= $productXML;
                }
            }
    
            if(!empty($lineItemXML)) {
                $lineItemDetailXML = '<LineItemProducts>'. $lineItemXML . '</LineItemProducts>';
            } else {
                $lineItemDetailXML = '';
            }
            $finalXML = '<txn>'. $xmlData. $lineItemDetailXML.'</txn>';


    $response = $this->getResponse($finalXML);
    if(isset($response['errorCode'])) {
        return $this->errorsWithMessage(true, $response['errorMessage'], 500);
    } else {
        return $this->successWithMessage($response,200);
    }
}

    public function complete(Request $request)
    {
        $params = $this->testMain('cccomplete');
        $params['ssl_txn_id'] = $request->get('ssl_txn_id');
        $client = new Client();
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
        return $response;
    }

    public function ccdelete(Request $request)
    {
        $params = $this->testMain('ccdelete');
        $params['ssl_txn_id'] = $request->get('ssl_txn_id');
        $client = new Client();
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
        return $response;
    }

    public function ccsale(Request $request)
    {
        $params = $this->testMain('ccsale');
        $params['ssl_token'] = $request->get('token');
        $params['ssl_amount'] = $request->get('amount');
        $params["ssl_first_name"] = $request->get('first_name');
        $params["ssl_avs_address"] = $request->get('avs_address');
        $params["ssl_avs_zip"] = $request->get('avs_zip');
        $params["ssl_invoice_number"] = 1;
        $params["ssl_level3_indicator"] = "Y";
        $params["ssl_other_tax"] = 0;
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
        return $response;
    }

    public function refund(Request $request)
    {
        $params = $this->testMain('ccreturn');
        $params['ssl_txn_id'] = $request->get('ssl_txn_id');
        $params['ssl_amount'] = $request->get('amount');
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
        return $response;
    }

}