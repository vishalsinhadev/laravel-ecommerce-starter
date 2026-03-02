<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Service\Payment;

use App\Models\Country;
use App\Models\PaymentTransaction;
use App\Models\User;
use GlobalPayments\Api\ServicesContainer;
use GlobalPayments\Api\Entities\Address;
use GlobalPayments\Api\Entities\Customer;
use GlobalPayments\Api\Entities\Exceptions\ApiException;
use GlobalPayments\Api\PaymentMethods\CreditCardData;
use GlobalPayments\Api\ServiceConfigs\Gateways\PorticoConfig;
use GlobalPayments\Api\Utils\GenerationUtils;

class HeartLandService
{

    // Public Key: pkapi_cert_aP2AfBZtLYD8XsRWHf
    // Secret Key: skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw
    public $secretApiKey;

    public $serviceUrl;

    public $developerId;

    public $versionNumber;

    public function __construct()
    {

        // Production
        // https://api.realexpayments.com/epage-remote.cgi
        // Sandbox
        // https://api.sandbox.realexpayments.com/epage-remote.cgi
        // $config = new GpEcomConfig();
        // $config->merchantId = "dev017708610525350248";
        // // $config->accountId = "dev017708610525350248";
        // $config->accountId = "internet";
        // $config->sharedSecret = "bJMpFpnMhh";
        // $config->serviceUrl = "https://api.sandbox.realexpayments.com/epage-remote.cgi";
        // ServicesContainer::configureService($config);
    }

    protected function getConfig($venueSetting)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = 'skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw';
        $config->serviceUrl = 'https://cert.api2.heartlandportico.com';
        return $config;
    }

    public function init()
    {
        $config = new PorticoConfig();
        $config->secretApiKey = $this->secretApiKey; // 'skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw';
        $config->serviceUrl = $this->serviceUrl; // 'https://cert.api2.heartlandportico.com';
        $config->developerId = $this->developerId; // 002914
        $config->versionNumber = $this->versionNumber; // 5365

        ServicesContainer::configureService($config);
    }

    function getCountryCode($name)
    {
        $model = Country::where(function ($query) use ($name) {
            $query->where('country_name', $name)->orWhere('country_code', $name);
        })->first();
        if ($model == null) {
            return $name;
        }
        return $model->country_code;
    }

    public function handleCustomer($user_data)
    {
        $customer = PaymentTransaction::where([
            'user_id' => $user_data->Id,
            'type_id' => PaymentTransaction::PAYMENT_HEARTLAND
        ])->orderBy('id', 'DESC')->first();
        if ($customer == null) {
            $customer = new Customer();
            $customer->key = GenerationUtils::getGuid();
            $customer->id = GenerationUtils::getGuid(); // $user_data->Id;
            $fname = substr($user_data->FirstName, 0, 24);
            $lname = substr($user_data->LastName, 0, 24);

            $customer->firstName = $fname;
            $customer->lastName = $lname;
            $customer->email = $user_data->email;
            $customer->status = "Active";
            $customer->address = new Address();
            // $customer->address->streetAddress1 = $user_data->Address1;
            // $customer->address->streetAddress2 = $user_data->Address2;
            // $customer->address->streetAddress1 = $this->clean(substr($user_data->Address1, 0, 98));
            // $left = substr($user_data->Address1, 99, 130);
            // if ($left != '') {
            // $customer->address->streetAddress2 = $this->clean($left);
            // }

            // $customer->address->city = $user_data->City;
            // $customer->address->postalCode = $user_data->ZipCode;
            $customer->address->country = "USA"; // $this->getCountryCode($user_data->Country);
            // $customer->mobilePhone = $user_data->phonenumber;
            try {
                $response = $customer->create();
                return $response;
                // TODO: add a card/payment method to the payer, see next step
            } catch (ApiException $e) {
                return 45;
                // throw new \Exception($e->getMessage());
                // TODO: Add your error handling here
            }
        }
        return $customer;
    }

    private function getIdentifier($identifier)
    {
        $identifierBase = substr(sprintf('%s-%%s', GenerationUtils::getGuid()), 0, 10);
        $todayDate = date('Ymd');
        return sprintf($identifierBase, $todayDate, $identifier);
    }

    function createPaymentMethod($customer, $request)
    {
        $card = $this->getCard($request);

        $paymentMethod = $customer->addPaymentMethod($this->getIdentifier('CreditV'), $card)
            ->create();

        return $paymentMethod;
    }

    function getCard($request)
    {
        // For Android
        if ($request->get('card_from') == 'android') {
            $card = new CreditCardData();
            $card->cardHolderName = $request->get('card_holder_name');
            $card->number = $request->get('number');
            $card->expMonth = $request->get('exp_month');
            $card->expYear = $request->get('exp_year');
            $card->cvn = $request->get('cvn');
            return $card;
        }
        // From Token
        if ($request->get('card_type') == 'use_existing_card') {
            $user = User::where([
                'Id' => getLoggedInUserId()
            ])->first();
            $request->merge([
                'api_token' => $user->hl_mu_token
            ]);
        }
        $card = new CreditCardData();
        $card->token = $request->get('api_token');
        return $card;

        // From Card Number
        $card = new CreditCardData();
        $card->cardHolderName = "Sinha";
        $card->number = "4111111111111111";
        $card->expMonth = "12";
        $card->expYear = "2025";
        $card->cvn = "123";
        return $card;
    }

    function clean($string)
    {
        $string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.

        return trim(preg_replace('/[^A-Za-z0-9\-]/', '', $string)); // Removes special chars.
    }

    public function doPayment($customer, $grand_total, $currency, $order, $request, $user_data)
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
        $card = $this->getCard($request);

        try {
            if ($request->get('zip_code', null) != null) {
                $address = new Address();
                $address->streetAddress1 = $this->clean(substr($user_data->Address1, 0, 98));
                $left = substr($user_data->Address1, 99, 130);
                if ($left != '') {
                    $address->streetAddress2 = $this->clean($left);
                }
                $address->postalCode = $request->get('zip_code');
                // print_r($address);
            }
            if ($request->get('card_type') == 'use_existing_card') {
            } else {
                if ($request->get('zip_code', null) != null) {
                    $response = $card->verify()
                        ->withRequestMultiUseToken(true)
                        ->withAddress($address)
                        ->execute();
                } else {
                    $response = $card->verify()
                        ->withRequestMultiUseToken(true)
                        ->execute();
                }

                $user_data->update([
                    'hl_mu_token' => $response->token,
                    'hl_last_card_no' => $request->get('last_card_number')
                ]);
                $request->merge([
                    'api_token' => $response->token
                ]);
                $card = $this->getCard($request);
            }

            if ($request->get('zip_code', null) != null) {
                $response = $card->authorize($amount)
                    ->withCurrency($currency)
                    ->withAddress($address)
                    ->withInvoiceNumber($order->Id);
            } else {
                $response = $card->authorize($amount)
                    ->withCurrency($currency)
                    ->withInvoiceNumber($order->Id);
            }

            //

            // if ($customer instanceof PaymentTransaction) {
            // $customerId = $customer->str_customer_id;
            // } else if ($customer == 45) {
            // $customerId = 45;
            // } else {
            // $customerId = $customer->id;
            // }

            // if ($customer instanceof PaymentTransaction) {
            // $response->withCustomerId($customer->str_customer_id);
            // } else if ($customer == 45) {
            // $response->withCustomerId($customer);
            // } else {
            // // $paymentMethod = $this->createPaymentMethod($customer, $request);
            // // $response->withPaymentMethod($paymentMethod);
            // $response->withCustomerData($customer);
            // }

            $response = $response->execute();

            if ($response->responseCode != '00') {
                throw new \Exception($response->responseMessage);
            }
        } catch (\Exception $e) {
            // handle builder errors
            throw new \Exception($e->getMessage());
        }

        // Update on orderid in payment_transaction table

        $lastCardNumber = $request->get('last_card_number');
        if ($lastCardNumber == null) {
            $lastCardNumber = $user_data->hl_last_card_no;
        }

        $data = [
            'orderid' => $order->Id,
            'user_id' => $user_data->Id,
            // 'str_customer_id' => $customerId,
            'str_payment_method' => null,
            'str_cust_email' => $user_data->email,
            'str_cust_invoice_prefix' => null,
            'str_cust_card_type' => $response->accountType,
            'str_cust_card_no' => $response->cardNumber == null ? $lastCardNumber : $response->cardNumber,
            'str_cust_card_exp_month' => $response->cardExpMonth,
            'str_cust_card_exp_year' => $response->cardExpYear,
            'str_cust_origin' => null,
            'str_cust_card_holder' => null,
            'str_cust_card_finger_print' => $response->fingerprint ?? null,
            'str_payment_id' => $response->referenceNumber,
            'str_payment_object' => null, // (string) ($response),
            'str_total_amount' => $response->authorizedAmount,
            'str_payment_created_at' => $response->timestamp,
            'str_payment_currency' => $currency,
            'str_total_amount_received' => $response->authorizedAmount,
            'str_payment_charge_id' => null,
            'str_payment_balance_transaction' => null,
            'str_payment_accept_at' => null,
            'str_payment_payment_method_id' => null,
            'str_payment_status' => $response->responseCode,
            'hl_transaction_id' => $response->transactionId,
            'hl_token' => $request->get('api_token'),
            'hl_card_holder_name' => $request->get('card_holder_name'),
            'hl_number' => $request->get('number'),
            'hl_exp_month' => $request->get('exp_month'),
            'hl_exp_year' => $request->get('exp_year'),
            'hl_cvn' => $request->get('cvn'),
            'type_id' => PaymentTransaction::PAYMENT_HEARTLAND
        ];
        PaymentTransaction::create($data);
        return true;
    }
}
