<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use GlobalPayments\Api\Entities\Address;
use GlobalPayments\Api\Entities\Enums\AddressType;
use GlobalPayments\Api\ServiceConfigs\Gateways\GpEcomConfig;
use GlobalPayments\Api\HostedPaymentConfig;
use GlobalPayments\Api\Entities\HostedPaymentData;
use GlobalPayments\Api\Entities\Enums\HppVersion;
use GlobalPayments\Api\Entities\Exceptions\ApiException;
use GlobalPayments\Api\Services\HostedService;
use Illuminate\Http\Request;
use GlobalPayments\Api\ServicesContainer;
use GlobalPayments\Api\PaymentMethods\CreditCardData;
use GlobalPayments\Api\Entities\Enums\CheckType;
use GlobalPayments\Api\PaymentMethods\ECheck;
use GlobalPayments\Api\Entities\Enums\EntryMethod;
use GlobalPayments\Api\Entities\Enums\SecCode;
use GlobalPayments\Api\ServiceConfigs\Gateways\PorticoConfig;
use GlobalPayments\Api\Entities\Exceptions\BuilderException;
use GlobalPayments\Api\Entities\Exceptions\ConfigurationException;
use GlobalPayments\Api\Entities\Exceptions\GatewayException;
use GlobalPayments\Api\Entities\Exceptions\UnsupportedTransactionException;
use GlobalPayments\Api\Entities\Customer;
use GlobalPayments\Api\Utils\GenerationUtils;
use App\Models\User;
use GlobalPayments\Api\Entities\Transaction;

/**
 * Class AuthController
 *
 * @group Auth
 * @package App\Http\Controllers
 */
class HeartLandController extends Controller
{

    // Public Key:pkapi_cert_aP2AfBZtLYD8XsRWHf
    // Secret Key:skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw

    // Production https://api.realexpayments.com/epage-remote.cgi
    // Sandbox https://api.sandbox.realexpayments.com/epage-remote.cgi
    // const SERVICE_URL = 'https://api.sandbox.realexpayments.com/epage-remote.cgi';

    // const SECRET_KEY = 'skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw';
    const SERVICE_URL = 'https://cert.api2.heartlandportico.com';

    const SECRET_KEY = 'skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw';

    const DEVELOPER_ID = '002914';

    const VERSION_NO = '5365';

    // 'skapi_cert_MTyMAQBiHVEAewvIzXVFcmUd2UcyBge_eCpaASUp0A';

    /**
     * Current User
     *
     * @authenticated
     */
    function getCard($request)
    {
        // From Token
        // $card = new CreditCardData();
        // $card->token = $request->get('api_token');
        // return $card;

        // From Card Number
        $card = new CreditCardData();
        $card->cardHolderName = "Vishal Sinha Amex";

        $card->expMonth = "12";
        $card->expYear = "2025";
        $card->cvn = "123";

        // $card->number = "5473500000000014"; // MasterCard
        $card->number = "4012002000060016"; // VISA
                                            // $card->number = "372700699251018"; // Amex
                                            // $card->number = "6011000990156527"; // Discover
                                            // $card->number = "3566007770007321";//JCB

        return $card;
    }

    // Call to undefined function App\Http\Controllers\getIdentifier()
    private function getIdentifier($identifier)
    {
        $identifierBase = substr(sprintf('%s-%%s', GenerationUtils::getGuid()), 0, 10);
        $todayDate = date('Ymd');
        return sprintf($identifierBase, $todayDate, $identifier);
    }

    /*
     * "external_delivery_id" => "{Generate_your_own_id}",
     * "pickup_address"=> "901 Market Street 6th Floor San Francisco, CA 94103",
     * "pickup_business_name"=> "Wells Fargo SF Downtown",//VenueName
     * "pickup_phone_number"=> "+16505555555",//VenueAdmin Phone Number
     * "pickup_instructions"=> "Enter gate code 1234 on the callbox.",// Use blank
     * "dropoff_address"=> "901 Market Street 6th Floor San Francisco, CA 94103",// Customer Order Add
     * "dropoff_business_name"=> "Wells Fargo SF Downtown",// Customer Name
     * "dropoff_phone_number"=> "+16505555555", //Customer Phone
     * "dropoff_instructions"=> "Enter gate code 1234 on the callbox.", // Order Comments
     * "order_value"=> 1999 //Order Value **Handle Tip Amount
     */
    function createPaymentMethod($customer, $request)
    {
        $card = $this->getCard($request);

        $paymentMethod = $customer->addPaymentMethod($this->getIdentifier('CreditV'), $card)
            ->create();

        return $paymentMethod;
    }

    public function verify(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);
        try {
            $card = $this->getCard($request);

            $address = new Address();
            $address->streetAddress1 = '6860 Dallas';
            $address->streetAddress2 = 'Pkwy';
            $address->city = 'Dallas';
            $address->postalCode = '75024';
            $address->country = 'USA';

            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();

            // ->withCurrency("USD")
            // ->
            // ->withRequestMultiUseToken(true)
            // withAddress($address)

            // $request->merge([
            // 'api_token' => $response->token
            // ]);
            // $card = $this->getCard($request);

            // $response = $card->charge(10)
            // ->withCurrency("USD")
            // ->withAddress($address)
            // ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }

        print_r($response);
        die();
    }

    public function authorizeP(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);

        $card = $this->getCard($request);

        $customer = new Customer();
        $customer->key = GenerationUtils::getGuid();
        $customer->firstName = "Vishal";
        $customer->lastName = "Sinha";
        $customer->company = getAppConfig('name');
        $customer->email = 'vishal.sinha@ecommerce.com';

        $customer->address = new Address();
        $customer->address->streetAddress1 = '6860 Dallas';
        $customer->address->streetAddress2 = 'Pkwy';
        $customer->address->city = 'Dallas';
        $customer->address->postalCode = '750241234';
        $customer->address->country = 'USA';
        $customer->id = GenerationUtils::getGuid();
        $customer->mobilePhone = '9876543210';

        $customerData = $customer->create();

        $address = new Address();
        $address->streetAddress1 = '6860 Dallas';
        $address->streetAddress2 = 'Pkwy';
        $address->city = 'Dallas';
        $address->postalCode = '750241234';
        $address->country = 'USA';

        // $paymentMethod = $this->createPaymentMethod($customerData, $request);
        // try {
        // $response = $card->verify()
        // ->withAddress($address)
        // ->withRequestMultiUseToken(true)
        // ->execute();

        // // print_r($response);
        // // die();

        // $request->merge([
        // 'api_token' => $response->token
        // ]);
        // $card = $this->getCard($request);

        $response = $card->authorize($request->get('amount'))
            ->
        // ->withInvoiceNumber($request->get('invoice_no'))
        // ->withPaymentMethod($paymentMethod)
        withAddress($address)
            ->
        // ->withCustomerData($customerData)
        // ->withCustomerId(12)
        withCustomerData($customerData)
            ->withCurrency("USD")
            ->execute();

        Transaction::fromId($response->transactionId)->capture($request->get('amount'))
            ->execute();

        print_r($response);
        die();
        // } catch (BuilderException $e) {
        // // handle builder errors
        // echo "1";
        // dd($e);
        // die();
        // } catch (ConfigurationException $e) {
        // // handle errors related to your services configuration
        // echo "2";
        // dd($e);
        // die();
        // } catch (GatewayException $e) {
        // // handle gateway errors/exceptions
        // echo "3";
        // dd($e);
        // die();
        // } catch (UnsupportedTransactionException $e) {
        // // handle errors when the configured gateway doesn't support
        // // desired transaction
        // echo "4";
        // dd($e);
        // die();
        // } catch (ApiException $e) {
        // echo "5";
        // dd($e);
        // die();
        // }

        print_r($response);
        die();
    }

    public function charge(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);
        try {
            $card = $this->getCard($request);

            $address = new Address();
            $address->streetAddress1 = '6860 Dallas';
            $address->streetAddress2 = 'Pkwy';
            $address->city = 'Dallas';
            $address->postalCode = '75024';
            $address->country = 'USA';

            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();

            echo "------------------FIRST RESPONSE----------------------";
            print_r($response);
            echo "------------------END-------------------------";

            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge($request->get('amount'))
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }

        print_r($response2);
        die();
    }

    public function capture(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);

        $card = $this->getCard($request);

        $response = $card->authorize($request->get('amount'))
            ->withRequestMultiUseToken(true)
            ->withCurrency("USD")
            ->execute();

        Transaction::fromId($response->transactionId)->capture($request->get('amount'))
            ->execute();

        print_r($response);
        die();
    }

    public function refund(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);

        // $card = $this->getCard($request);

        // $response = $card->charge($request->get('amount'))
        // ->withCurrency("USD")
        // ->execute();

        // Transaction::fromId($response->transactionId)->refund($request->get('amount'))
        // ->execute();

        $response = Transaction::fromId($request->get('transaction_id'))->refund($request->get('amount'))
            ->withCurrency("USD")
            ->execute();

        print_r($response);
        die();
    }

    public function reverse(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);

        // $card = $this->getCard($request);

        // $response = $card->authorize($request->get('amount'))
        // ->withCurrency("USD")
        // ->execute();

        // Transaction::fromId($response->transactionId)->reverse($request->get('amount'))
        // ->execute();
        $response = Transaction::fromId($request->get('transaction_id'))->reverse($request->get('amount'))
            ->withCurrency("USD")
            ->execute();

        print_r($response);
        die();
    }

    public function void(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5365";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);

        // $card = $this->getCard($request);

        // $response = $card->authorize($request->get('amount'))
        // ->withCurrency("USD")
        // ->execute();

        $response = Transaction::fromId($request->get('transaction_id'))->void()->execute();

        print_r($response);
        die();
    }

    public function testOld(Request $request)
    {
        $config = new \GlobalPayments\Api\ServiceConfigs\ServicesConfig();
        $config->secretApiKey = 'skapi_cert_MTyMAQBiHVEAewvIzXVFcmUd2UcyBge_eCpaASUp0A';
        $config->serviceUrl = 'https://cert.api2.heartlandportico.com';
        $config->versionNumber = '5065';
        $config->developerId = '002914';

        ServicesContainer::configure($config);

        $address = new Address();
        // $address->address = '142 littleton road';
        $address->city = 'MS';
        $address->state = 'MS';
        // $address->zip = '958565555';

        $eCheck = new ECheck();
        $eCheck->accountNumber = '4111111111111111';
        $eCheck->routingNumber = '88';
        $eCheck->checkType = 1;
        $eCheck->secCode = SecCode::WEB;
        $eCheck->accountType = 'saving';
        $eCheck->entryMode = EntryMethod::MANUAL;
        $eCheck->checkHolderName = 'John Doe';

        try {
            $response = $eCheck->charge(8)
                ->withCurrency('USD')
                ->withAddress($address)
                ->execute();

            printf('<b>Success! Transaction ID: %s</b>', $response->transactionId);
        } catch (\Exception $e) {
            printf('Error running check sale: %s', $e->getMessage());
            printf('<pre><code>%s</code></pre>', print_r($e, true));
        }

        // $config = new GpEcomConfig();
        // $config->merchantId = "MER_7e3e2c7df34f42819b3edee31022ee3f";
        // $config->accountId = "TRA_c9967ad7d8ec4b46b6dd44a61cde9a91";
        // $config->sharedSecret = self::SECRET_KEY;
        // $config->serviceUrl = self::SERVICE_URL;
        // ServicesContainer::configureService($config);

        // // create the card object
        // $card = new CreditCardData();
        // $card->number = "4263970000005262";
        // $card->expMonth = 12;
        // $card->expYear = 2025;
        // $card->cvn = "131";
        // $card->cardHolderName = "James Mason";

        // try {
        // // process an auto-capture authorization
        // $response = $card->charge(19.99)
        // ->withCurrency("EUR")
        // ->execute();
        // } catch (ApiException $e) {
        // print_r($e->getMessage());
        // die();
        // // TODO: Add your error handling here
        // }

        // if (isset($response)) {
        // $result = $response->responseCode; // 00 == Success
        // $message = $response->responseMessage; // [ test system ] AUTHORISED

        // // get the details to save to the DB for future requests
        // $orderId = $response->orderId; // N6qsk4kYRZihmPrTXWYS6g
        // $authCode = $response->authorizationCode; // 12345
        // $paymentsReference = $response->transactionId; // pasref: 14610544313177922
        // $schemeReferenceData = $response->schemeId; // MMC0F00YE4000000715
        // }
    }
}