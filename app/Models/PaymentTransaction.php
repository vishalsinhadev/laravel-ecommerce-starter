<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Stripe\Stripe;

class PaymentTransaction extends Model
{

    const PAYMENT_STRIPE = 1;

    const PAYMENT_HEARTLAND = 2;

    const PAYMENT_ELAVON = 3;

    protected $table = 'payment_transaction';

    protected $primaryKey = 'id';

    protected $fillable = [
        'orderid',
        'user_id',
        'str_customer_id',
        'str_payment_method',
        'str_cust_email',
        'str_cust_invoice_prefix',
        'str_cust_card_type',
        'str_cust_card_no',
        'str_cust_card_exp_month',
        'str_cust_card_exp_year',
        'str_cust_origin',
        'str_cust_card_holder',
        'str_cust_card_finger_print',
        'str_payment_id',
        'str_payment_object',
        'str_total_amount',
        'str_payment_created_at',
        'str_payment_currency',
        'str_total_amount_received',
        'str_payment_charge_id',
        'str_payment_balance_transaction',
        'str_payment_accept_at',
        'str_payment_payment_method_id',
        'str_payment_status',
        'hl_transaction_id',
        'hl_token',
        'hl_card_holder_name',
        'hl_number',
        'hl_exp_month',
        'hl_exp_year',
        'hl_cvn',
        'type_id',
        'elavon_token',
        'elavon_transaction_id',
        'elavon_card_holder_name',
        'elavon_exp_date',
    ];

    //
    static public function createPaymentTransaction($orderId, $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));
        $user_id = auth()->user()->Id;
        $card_name = $request->card_name;
        $currency = 'USD';

        // Grand total from cart for particular user
        $grand_total = DB::table('cart as c')->join('cartvenue as cv', 'cv.userid', '=', 'c.userid')
            ->where('c.userid', $user_id)
            ->sum('cv.venuegrandtotal');
        $amount = $grand_total;
        $amount2 = number_format($grand_total, 2);

        // Get data from user table
        $user_data = auth()->user();

        if (in_array($currency, [
            'bif',
            'clp',
            'djf',
            'gnf',
            'jpy',
            'kmf',
            'krw'
        ])) {
            $amount = number_format(ceil($amount), 0, '', '');
        } else {
            $amount = number_format(($amount * 100), 0, '', '');
        }

        // Create Payment Method In Stripe
        $method = \Stripe\PaymentMethod::create([
            // 'customer' => $customer->id,
            'type' => 'card',
            'card' => [
                'token' => $request->stripeToken
            ]
        ]);

        // Create Customer In Stripe
        $customer = \Stripe\Customer::create([
            "name" => $user_data->name,
            "email" => $user_data->email,
            "payment_method" => $method->id
        ]);

        // Charge Customer
        // $charge = \Stripe\Charge::create([
        // "amount" => $amount,
        // "currency" => $currency,
        // // "description" => $project_name,
        // "customer" => $customer->id
        // ]);

        // Charge PaymentIntent
        $charge = \Stripe\PaymentIntent::create([
            "amount" => $amount,
            "currency" => $currency,
            // "description" => $project_name,
            "customer" => $customer->id,
            'payment_method' => $method->id,
            'payment_method_types' => [
                'card'
            ],
            'confirmation_method' => 'manual'
        ]);
        // print_r($charge);

        $str_payment_method_id = $method->id;
        $str_cust_card_no = 'xxxx xxxx xxxx ' . $method->card->last4;
        $str_cust_card_exp_month = $method->card->exp_month;
        $str_cust_card_exp_year = $method->card->exp_year;

        $card_brand = $method->card->brand;
        $card_funding = $method->card->funding;
        $card_type = $method->type;
        $str_cust_card_type = $card_brand . ' ' . $card_funding . ' ' . $card_type;

        $str_cust_card_finger_print = $method->card->fingerprint;
        $card_origin = $method->card->country;

        $str_customer_id = $customer->id;
        // $str_create_at = $customer->created;
        $str_cust_email = $customer->email;
        $str_cust_invoice_prefix = $customer->invoice_prefix;
        $str_cust_card_holder = $customer->name;
        $str_payment_id = $charge->id;
        $str_payment_object = $charge->object;
        $str_total_amount = number_format(($charge->amount / 100), 2);
        $str_total_amount_received = $charge->amount_received;
        $str_payment_created_at = date('Y-m-d H:i:s', $charge->created);
        $str_payment_currency = $charge->currency;
        $str_payment_status = $charge->status;

        // insert data in payment method table
        $data2 = [
            'orderid' => $orderId,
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
            'str_total_amount_received' => $str_total_amount_received,
            'str_payment_created_at' => $str_payment_created_at,
            'str_payment_currency' => $str_payment_currency,
            'str_payment_status' => $str_payment_status
        ];
        return DB::table('payment_transaction')->insertGetId($data2);
    }
}
