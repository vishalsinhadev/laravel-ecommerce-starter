<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Service\Payment;

use App\Models\Cart;
use App\Models\CartVenue;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\Product;
use App\Models\VenueTax;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ElavonService
{
    public $merchantId;

    public $userId;

    public $pinId;

    public $vendorId;

    public $serviceUrl;

    public function __construct()
    {
        $this->serviceUrl = getAppConfig('elavon_url');
    }
    function getXmlResponse($xmlData)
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

    public function ccPayment($grand_total, $currency, $order, $request, $user_data)
    {
        $giftCardAmount = $request->get('gift_card_amount', '');
        $ccAmount = $grand_total;
        if ($giftCardAmount != '') {
            $ccAmount = $grand_total - $giftCardAmount;
        }
        if ($ccAmount > 0) {
            $amount = $ccAmount; // number_format(($ccAmount * 100), 0, '', '');
        } else {
            return;
        }
        if ($request->get('card_type') == 'use_existing_card') {
            $user = User::where([
                'Id' => getLoggedInUserId()
            ])->first();
            $request->merge([
                'api_token' => $user->elavon_mu_token,
                'zip_code' => $user_data->ZipCode,
                'elevon_card_type' => $user_data->elevon_card_type,
                'ssl_approval_code' => $user_data->token_approval_code,
                'ssl_txn_time' => $user_data->token_date ? $user_data->token_date : Carbon::now()
            ]);
        }
        $user_id = getLoggedInUserId();
        $taxAmount = CartVenue::where([
            'userid' => $user_id
        ])->select([DB::raw("SUM(tax_amount) AS tax_amount"), DB::raw("SUM(coupon_amount) AS coupon_amount")])->first();
        $cartDetails = Cart::where([
            'userid' => $user_id
        ])->get();
        try {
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
            if (strtolower($request->get('elevon_card_type')) == "visa") {
                $xmlData .= '<ssl_salestax_indicator>1</ssl_salestax_indicator>';
                $xmlData .= '<ssl_national_tax_indicator>1</ssl_national_tax_indicator>';
                $xmlData .= '<ssl_national_tax_amount>' . $taxAmount->tax_amount . '</ssl_national_tax_amount>';
            }
            if (strtolower($request->get('elevon_card_type')) == "mc") {
                $xmlData .= '<ssl_salestax_indicator>Y</ssl_salestax_indicator>';
                $xmlData .= '<ssl_national_tax_indicator>Y</ssl_national_tax_indicator>';
                $xmlData .= '<ssl_national_tax_amount>' . $taxAmount->tax_amount . '</ssl_national_tax_amount>';
            }
            if ($request->get('card_holder_name', null) != null) {
                $xmlData .= '<ssl_first_name>' . $request->get('card_holder_name') . '</ssl_first_name>';
            }
            if ($request->get('zip_code', null) != null) {
                $xmlData .= '<ssl_avs_address>' . $user_data->Address1 . '</ssl_avs_address>';
                $xmlData .= '<ssl_avs_zip>' . $user_data->Address1 . '</ssl_avs_zip>';
            }
            $xmlData = sprintf(
                $xmlData,
                $this->merchantId,
                $this->userId,
                $this->pinId,
                $this->vendorId,
                $request->get('api_token'),
                $amount,
                $order->Id,
                $taxAmount->tax_amount,
                $taxAmount->coupon_amount,
                $user_id,
                Carbon::parse($order->orderdate)->format('ymd')
            );

            $lineItemXML = '';
            $code = getAppConfig('commodity_code');
            foreach ($cartDetails as $key => $value) {
                if (!empty($value)) {
                    $itemTotal =  $value->newprice - $value->venue_tax;
                    $productDept = Product::select('maincatid')->where([
                        'ProductId' => $value->pid
                    ])->first();
                    $getTax = VenueTax::where([
                        'venue_id' => $value->venueid,
                        'dept' => VenueTax::getDept($productDept->maincatid)
                    ])->first();
                    if ($getTax != null && $getTax->tax_type == 'percentage') {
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
                        <ssl_line_Item_unit_of_measure>ML</ssl_line_Item_unit_of_measure>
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
                        $taxRate
                    );
                    $lineItemXML .= $productXML;
                }
            }

            if (!empty($lineItemXML)) {
                $lineItemDetailXML = '<LineItemProducts>' . $lineItemXML . '</LineItemProducts>';
            } else {
                $lineItemDetailXML = '';
            }
            $finalXML = '<txn>' . $xmlData . $lineItemDetailXML . '</txn>';
            $response = $this->getXmlResponse($finalXML);

            if ($request->get('card_type') == 'use_existing_card') {
            } else {
                $number = substr($request->get('ssl_card_number'), -4);
                $user_data->update([
                    'elavon_mu_token' => $request->get('api_token'),
                    'elavon_last_card_no' => $number,
                    'elevon_card_type' => $request->get('elevon_card_type'),
                    'approval_code' => $request->get('ssl_approval_code'),
                    'token_date' => Carbon::parse($request->get('ssl_txn_time'))->format('Y-m-d h:i:s')
                ]);
            }
            if (isset($response['errorCode'])) {
                throw new \Exception($response['errorMessage']);
            }
            OrderTransactionHistoryService::store($response, $order->Id, $finalXML);
        } catch (\Exception $e) {
            // handle builder errors
            throw new \Exception($e->getMessage());
        }
        $lastCardNumber = $request->get('last_card_number');
        if ($lastCardNumber == null) {
            $lastCardNumber = $user_data->elavon_last_card_no;
        }
        $month = substr($response['ssl_exp_date'], 0, 2);
        $year = substr($response['ssl_exp_date'], -2);
        $dateTime = Carbon::parse($response['ssl_txn_time'])->format('Y-m-d h:i:s');
        $data = [
            'orderid' => $order->Id,
            'user_id' => $user_data->Id,
            // 'str_customer_id' => $customerId,
            'str_payment_method' => null,
            'str_cust_email' => $user_data->email,
            'str_cust_invoice_prefix' => null,
            'str_cust_card_type' => $response['ssl_card_type'],
            'str_cust_card_no' => $response['ssl_card_number'] == null ? $lastCardNumber : $response['ssl_card_number'],
            'str_cust_card_exp_month' => $month,
            'str_cust_card_exp_year' => $year,
            'str_cust_origin' => null,
            'str_cust_card_holder' => null,
            'str_cust_card_finger_print' => null,
            'str_payment_id' => $response['ssl_invoice_number'],
            'str_payment_object' => null, // (string) ($response),
            'str_total_amount' => $response['ssl_amount'],
            'str_payment_created_at' => $dateTime,
            'str_payment_currency' => $currency,
            'str_total_amount_received' => null,
            'str_payment_charge_id' => null,
            'str_payment_balance_transaction' => null,
            'str_payment_accept_at' => null,
            'str_payment_payment_method_id' => null,
            'str_payment_status' => $response['ssl_result_message'],
            'elavon_card_holder_name' => $request->get('card_holder_name'),
            'elavon_token' => $response['ssl_token'],
            'elavon_transaction_id' => $response['ssl_txn_id'],
            'elavon_exp_date' => $response['ssl_exp_date'],
            'type_id' => PaymentTransaction::PAYMENT_ELAVON
        ];
        PaymentTransaction::create($data);
        return true;
    }
}
