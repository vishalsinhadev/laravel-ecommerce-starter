<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Service\Payment;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Stripe\Stripe;

class StripeService
{

    public $apiToken = '';

    public function __construct()
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        // $token = \Stripe\Token::create(array(
        // "card" => array(
        // "number" => "4242424242424242",
        // "exp_month" => 1,
        // "exp_year" => 2022,
        // "cvc" => "314"
        // )
        // ));

        // // echo "<pre>";
        // // print_r($token->id);
        // // die();

        // $request->merge([
        // 'api_token' => $token->id
        // ]);
    }

    public function handleCustomer($user_data, $request, $from)
    {
        $customer = PaymentTransaction::where([
            'user_id' => $user_data->Id,
            'type_id' => PaymentTransaction::PAYMENT_STRIPE
        ])->orderBy('id', 'DESC')->first();

        if (($customer == null) || ($request->get('api_token', '') != '')) {
            $method = \Stripe\PaymentMethod::create([
                // 'customer' => $customer->id,
                'type' => 'card',
                'card' => [
                    'token' => $request->api_token
                ]
            ]);
        } else {
            $userPaymentMethodId = $user_data->str_payment_method;
            $customer = PaymentTransaction::where([
                'str_payment_method' => $userPaymentMethodId
            ])->orderBy('id', 'DESC')->first();
            $method = $customer;
        }

        // Create Customer In Stripe

        if (null == $customer) {
            $customer = \Stripe\Customer::create([
                "name" => $user_data->name,
                "email" => $user_data->email,
                "payment_method" => ($method instanceof PaymentTransaction) ? $method->str_payment_method : $method->id,
                "description" => $from
            ]);
        }
        return compact('method', 'customer');
    }

    public function savePaymentTransaction($method, $customer, $user_data, $grand_total, $insert_order, $amount, $currency, $order, $request)
    {
        if ($customer instanceof PaymentTransaction) {
            $customerId = $customer->str_customer_id;
            $customerEmail = $customer->str_cust_email;
            $customerName = $customer->str_cust_card_holder;
            $customerInvoicePrefix = $customer->str_cust_invoice_prefix;
        } else {
            $customerId = $customer->id;
            $customerEmail = $customer->email;
            $customerName = $customer->name;
            $customerInvoicePrefix = $customer->invoice_prefix;
        }

        if ($method instanceof PaymentTransaction) {
            $methodId = $method->str_payment_method;
            $methodLast4 = $method->str_cust_card_no;
            $methodExpiryMonth = $method->str_cust_card_exp_month;
            $methodExpiryYear = $method->str_cust_card_exp_year;
            $methodFingerPrint = $method->str_cust_card_finger_print;
            $methodCardOrigin = $method->str_cust_origin;

            $str_cust_card_type = $method->str_cust_card_type;
        } else {
            $methodId = $method->id;
            $methodLast4 = 'xxxx xxxx xxxx ' . $method->card->last4;
            $methodExpiryMonth = $method->card->exp_month;
            $methodExpiryYear = $method->card->exp_year;
            $methodCardBrand = $method->card->brand;
            $methodCardFunding = $method->card->funding;
            $methodType = $method->type;

            $methodFingerPrint = $method->card->fingerprint;
            $methodCardOrigin = $method->card->country;

            $card_brand = $method->card->brand;
            $card_funding = $method->card->funding;
            $card_type = $method->type;
            $str_cust_card_type = $card_brand . ' ' . $card_funding . ' ' . $card_type;
        }

        $str_payment_method_id = $methodId;
        $str_cust_card_no = $methodLast4;
        $str_cust_card_exp_month = $methodExpiryMonth;
        $str_cust_card_exp_year = $methodExpiryYear;

        $str_cust_card_finger_print = $methodFingerPrint;
        $card_origin = $methodCardOrigin;

        $str_customer_id = $customerId;
        // $str_create_at = $customer->created;
        $str_cust_email = $customerEmail;
        $str_cust_card_holder = $customerName;
        $str_cust_invoice_prefix = $customerInvoicePrefix;

        // /* ############## After Success insert all this table ##################### */
        // // Get venue Id

        // Get all data from cart table

        // Charge PaymentIntent

        $giftCardAmount = $request->get('gift_card_amount', '');

        $ccAmount = $grand_total;
        if ($giftCardAmount != '') {
            $ccAmount = $grand_total - $giftCardAmount;
        }
        if ($ccAmount != 0) {
            $amount = number_format(($ccAmount * 100), 0, '', '');
            if ($request->get('card_type') == 'use_existing_card') {
                $customerId = $user_data->str_customer_id;
                $paymentMethodId = $user_data->str_payment_method;
                $stripePaymentIntent = \Stripe\PaymentIntent::create([
                    'amount' => $amount,
                    'currency' => 'USD',
                    'customer' => $customerId,
                    'payment_method' => $paymentMethodId,
                    'off_session' => true,
                    'confirm' => true,
                    'capture_method' => 'manual',
                    'transfer_group' => $order->transfer_group
                ]);
            } else {
                $stripePaymentIntent = \Stripe\PaymentIntent::create([
                    "amount" => $amount,
                    "currency" => $currency, // "description" => $project_name,
                    "customer" => $customerId,
                    'payment_method' => $methodId,
                    'payment_method_types' => [
                        'card'
                    ],
                    'confirmation_method' => 'automatic',
                    'capture_method' => 'manual',
                    'transfer_group' => $order->transfer_group,
                    'setup_future_usage' => 'off_session',
                    'confirm' => true,
                    'error_on_requires_action' => true // "application_fee_amount" => 1
                ]);
            }

            $retrivePaymentIntent = \Stripe\PaymentIntent::retrieve($stripePaymentIntent->id);

            if ($retrivePaymentIntent->status == 'requires_payment_method') {
                $order->delete();
                throw new \Exception('Require Payment Method');
            }

            $str_payment_id = $stripePaymentIntent->id;
            $str_payment_object = $stripePaymentIntent->object;
            $str_total_amount = number_format(($stripePaymentIntent->amount / 100), 2);
            $str_total_amount_received = $stripePaymentIntent->amount_received;
            $str_payment_created_at = date('Y-m-d H:i:s', $stripePaymentIntent->created);
            $str_payment_currency = $stripePaymentIntent->currency;
            $str_payment_status = $stripePaymentIntent->status;
            $str_total_amount_received = number_format(($retrivePaymentIntent->amount_received) / 100, 2);
            $str_payment_charge_id = $retrivePaymentIntent->charges->data[0]->id;
            $str_payment_balance_transaction = $retrivePaymentIntent->charges->data[0]->balance_transaction;
            $str_payment_payment_method_id = $retrivePaymentIntent->payment_method;
            $str_payment_accept_at = date('Y-m-d H:i:s', $retrivePaymentIntent->created);
            $str_payment_status = $retrivePaymentIntent->status;

            // Update on orderid in payment_transaction table
            $data2 = [
                'orderid' => $insert_order,
                'user_id' => $user_data->Id,
                'str_customer_id' => $str_customer_id,
                'str_payment_method' => $str_payment_method_id,
                'str_cust_email' => $str_cust_email,
                'str_cust_invoice_prefix' => $str_cust_invoice_prefix,
                'str_cust_card_type' => $str_cust_card_type,
                'str_cust_card_no' => $str_cust_card_no,
                'str_cust_card_exp_month' => $str_cust_card_exp_month,
                'str_cust_card_exp_year' => $str_cust_card_exp_year,
                'str_cust_origin' => $card_origin,
                'str_cust_card_holder' => $str_cust_card_holder,
                'str_cust_card_finger_print' => $str_cust_card_finger_print,
                'str_payment_id' => $str_payment_id,
                'str_payment_object' => $str_payment_object,
                'str_total_amount' => $str_total_amount,
                // 'str_total_amount_received' => $str_total_amount_received,
                'str_payment_created_at' => $str_payment_created_at,
                'str_payment_currency' => $str_payment_currency,
                // 'str_payment_status' => $str_payment_status,
                'str_total_amount_received' => $str_total_amount_received,
                'str_payment_charge_id' => $str_payment_charge_id,
                'str_payment_balance_transaction' => $str_payment_balance_transaction,
                'str_payment_accept_at' => $str_payment_accept_at,
                'str_payment_payment_method_id' => $str_payment_payment_method_id,
                'str_payment_status' => $str_payment_status
            ];
            $insert_pay_method = DB::table('payment_transaction')->insertGetId($data2);
            $user_data->update([
                'str_customer_id' => $str_customer_id,
                'str_payment_method' => $str_payment_method_id,
                'str_cust_card_type' => $str_cust_card_type,
                'str_cust_card_no' => $str_cust_card_no
            ]);
            return $insert_pay_method;
        }
        $user_data->update([
            'str_customer_id' => $str_customer_id,
            'str_payment_method' => $str_payment_method_id,
            'str_cust_card_type' => $str_cust_card_type,
            'str_cust_card_no' => $str_cust_card_no
        ]);
        return true;
    }
}