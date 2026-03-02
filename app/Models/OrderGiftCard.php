<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class OrderGiftCard extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'order_gift_card';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'qty',
        'amount'
    ];

    static public function createPayment($request)
    {
        $amount = number_format(($request->get('amount') * 100), 0, '', '');
        $apiToken = $request->get('api_token');
        $userId = getLoggedInUserId();
        $carts = DB::table('cart')->where('userid', $userId)->get();
        if ($carts) {
            $qty = 0;
            $totalAmount = 0;
            foreach ($carts as $cart) {
                $qty = $qty + 1;
                $totalAmount = $totalAmount + $cart->price;
            }
            if ($totalAmount != $request->get('amount')) {
                throw new \Exception('Amount Not Match' . $totalAmount . '-' . $request->get('amount'));
            }
            $value = [
                'user_id' => $userId,
                'qty' => $qty,
                'amount' => $totalAmount
            ];
            $orderGiftCard = OrderGiftCard::create($value);

            self::handlePayments($request, $amount, $orderGiftCard);

            foreach ($carts as $cart) {
                if ($cart->to_email != null) {
                    $randomNumber = Str::uuid()->toString();
                    $model = UserGiftCardPurchase::create([
                        'user_id' => $userId,
                        'gift_card_id' => $cart->pid,
                        'gift_card_number' => $randomNumber,
                        'amount' => $cart->price,
                        'order_id' => $orderGiftCard->id,
                        'to_email' => $cart->to_email,
                        'message' => $cart->message,
                        'from_name' => $cart->from_name,
                        'image_file' => $cart->photo
                    ]);
                    EmailQueue::add([
                        'view' => 'mails.gift-card',
                        'data' => [
                            'model' => $model,
                            'redeemUrl' => getBaseUrl() . '/giftcardhistory?redeemcode=' . $randomNumber
                        ],
                        'subject' => " You have received a gift card ",
                        'to_email' => $cart->to_email,
                        'to_name' => $cart->to_email
                    ]);
                } else {
                    UserGiftCardRedemption::create([
                        'gift_card_id' => $cart->pid,
                        'order_id' => $orderGiftCard->id,
                        'user_id' => $userId,
                        'gift_card_number' => null,
                        'amount' => $cart->price,
                        'purchase_user_id' => $userId,
                        'image_file' => $cart->photo
                    ]);
                    UserGiftCardBalance::handleBalance($userId, $cart->price);
                    // @todo Directly Redeemed
                }
            }
            DB::table('cart')->where('userid', $userId)->delete();
            return true;
        }
    }

    static public function handlePayments($request, $amount, $orderGiftCard)
    {
        $currency = 'USD';
        $apiToken = $request->get('api_token');
        $userId = getLoggedInUserId();
        $user_data = User::where([
            'Id' => $userId
        ])->first();

        // @todo Used Existing cards

        $customer = PaymentTransaction::where([
            'user_id' => $user_data->Id,
            'type_id' => PaymentTransaction::PAYMENT_STRIPE
        ])->first();
        // Create Payment Method In Stripe

        if (($customer == null) || ($request->get('api_token', '') != '')) {
            $method = \Stripe\PaymentMethod::create([
                // 'customer' => $customer->id,
                'type' => 'card',
                'card' => [
                    'token' => $apiToken
                ]
            ]);
        } else {
            $method = $customer;
        }

        // Create Customer In Stripe

        if (null == $customer) {
            $customer = \Stripe\Customer::create([
                "name" => $user_data->name,
                "email" => $user_data->email,
                "payment_method" => ($method instanceof PaymentTransaction) ? $method->str_payment_method : $method->id,
                "description" => 'Gift Card Order'
            ]);
        }

        self::handlePaymentsTransaction($method, $customer, $user_data, $amount, $orderGiftCard, $request);

        return true;
    }

    static public function handlePaymentsTransaction($method, $customer, $user_data, $amount, $orderGiftCard, $request)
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
        $str_cust_email = $customerEmail;
        $str_cust_card_holder = $customerName;
        $str_cust_invoice_prefix = $customerInvoicePrefix;
        // /* ############## After Success insert all this table ##################### */
        // // Get venue Id
        // Get all data from cart table
        // Charge PaymentIntent

        // $ccAmount = $grand_total;
        // $amount = number_format(($ccAmount * 100), 0, '', '');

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
                'capture_method' => 'automatic'
            ]);
        } else {
            $stripePaymentIntent = \Stripe\PaymentIntent::create([
                "amount" => $amount,
                "currency" => 'USD',
                "customer" => $customerId,
                'payment_method' => $methodId,
                'payment_method_types' => [
                    'card'
                ],
                'confirmation_method' => 'automatic',
                'capture_method' => 'automatic',
                'setup_future_usage' => 'off_session',
                'confirm' => true,
                'error_on_requires_action' => true
            ]);
        }
        $retrivePaymentIntent = \Stripe\PaymentIntent::retrieve($stripePaymentIntent->id);

        if ($retrivePaymentIntent->status == 'requires_payment_method') {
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
        $data2 = array(
            'orderid' => $orderGiftCard->id,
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
            'str_payment_created_at' => $str_payment_created_at,
            'str_payment_currency' => $str_payment_currency,
            'str_total_amount_received' => $str_total_amount_received,
            'str_payment_charge_id' => $str_payment_charge_id,
            'str_payment_balance_transaction' => $str_payment_balance_transaction,
            'str_payment_accept_at' => $str_payment_accept_at,
            'str_payment_payment_method_id' => $str_payment_payment_method_id,
            'str_payment_status' => $str_payment_status
        );
        $insert_pay_method = DB::table('payment_transaction')->insertGetId($data2);

        $user_data->update([
            'str_customer_id' => $str_customer_id,
            'str_payment_method' => $str_payment_method_id,
            'str_cust_card_type' => $str_cust_card_type,
            'str_cust_card_no' => $str_cust_card_no
        ]);

        return $insert_pay_method;
    }
}