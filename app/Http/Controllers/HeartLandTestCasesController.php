<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use GlobalPayments\Api\PaymentMethods\CreditCardData;
use GlobalPayments\Api\Entities\Address;
use Illuminate\Http\Request;
use GlobalPayments\Api\ServiceConfigs\Gateways\PorticoConfig;
use GlobalPayments\Api\ServicesContainer;
use GlobalPayments\Api\Entities\Transaction;
use GlobalPayments\Api\Entities\Exceptions\ApiException;
use GlobalPayments\Api\Entities\Customer;
use GlobalPayments\Api\Utils\GenerationUtils;
use App\Models\User;
use GlobalPayments\Api\Entities\Exceptions\BuilderException;
use GlobalPayments\Api\Entities\Exceptions\ConfigurationException;
use GlobalPayments\Api\Entities\Exceptions\GatewayException;
use GlobalPayments\Api\Entities\Exceptions\UnsupportedTransactionException;
use App\Service\Payment\HeartLandService;
use App\Models\VenueSetting;

/**
 * Class AuthController
 *
 * @group Auth
 * @package App\Http\Controllers
 */
class HeartLandTestCasesController extends Controller
{

    public function customer(Request $request)
    {
        $user_data = User::where([
            'Id' => $request->get('customer_id', 1095)
        ])->first();
        $heartLandService = new HeartLandService();
        $venueSetting = VenueSetting::where([
            'venue_id' => $request->get('venue_id', '2271f309-ee7e-11e9-8f17-06b38d350656')
        ])->first();

        $heartLandService->serviceUrl = $venueSetting->hl_service_url;
        $heartLandService->secretApiKey = $venueSetting->hl_secret_api_key;
        $heartLandService->developerId = $venueSetting->hl_developer_id;
        $heartLandService->versionNumber = $venueSetting->hl_version_number;
        $heartLandService->init();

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
        print_r($customer);
        try {
            $response = $customer->create();
            return $this->successWithData($response);
            // TODO: add a card/payment method to the payer, see next step
        } catch (BuilderException $e) {
            // handle error
            throw new \Exception($e->getMessage());
        } catch (ConfigurationException $e) {
            // handle error
            throw new \Exception($e->getMessage());
        } catch (GatewayException $e) {
            // handle error
            throw new \Exception($e->getMessage());
        } catch (UnsupportedTransactionException $e) {
            // handle error
            throw new \Exception($e->getMessage());
        } catch (ApiException $e) {
            throw new \Exception($e->getMessage());
            // TODO: Add your error handling here
        }
    }

    public function getCard($type = "Visa")
    {
        $card = new CreditCardData();
        $card->cardHolderName = "Vishal Sinha {$type}";
        $card->expMonth = "12";
        $card->expYear = "2025";
        if ($type == 'Amex') {
            $card->cvn = "1234";
        } else {
            $card->cvn = "123";
        }
        switch ($type) {
            case 'Visa':
                $card->number = "4012002000060016";
                break;
            case 'MasterCard':
                $card->number = "5473500000000014";
                break;
            case 'Discover':
                $card->number = "6011000990156527";
                break;
            case 'Amex':
                $card->number = "372700699251018";
                break;
            case 'JCB':
                $card->number = "3566007770007321";
                break;
        }

        return $card;
    }

    public function getAddress($zip = '75024')
    {
        $address = new Address();
        $address->streetAddress1 = '6860 Dallas';
        $address->streetAddress2 = 'Pkwy';
        $address->city = 'Dallas';
        $address->postalCode = "{$zip}";
        $address->country = 'USA';
        return $address;
    }

    public function init()
    {
        $config = new PorticoConfig();
        $config->secretApiKey = "skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw";
        $config->developerId = "002914";
        $config->versionNumber = "5429";
        $config->serviceUrl = "https://cert.api2.heartlandportico.com";
        ServicesContainer::configureService($config);
    }

    /*
     *
     *
     * ************************************************* Test case 1 *******
     *
     *
     * CARD VERIFY
     * Credit - Card Not Present
     * Visa
     * Manual Entry
     * $ - $0.00
     * $ -
     * If using to obtain Token, TokenRequest = Y
     *
     *
     *
     */
    public function tc1(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Visa");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response'] = $response;
        return $this->successWithData($data);
    }

    /*
     *
     *
     * ************************************************* Test case 2 *******
     *
     * CARD VERIFY
     * Credit - Card Not Present
     * MasterCard
     * Manual Entry
     * $ - $0.00
     * $ -
     * If using to obtain Token, TokenRequest = Y
     *
     */
    public function tc2(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("MasterCard");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response'] = $response;
        return $this->successWithData($data);
    }

    /*
     *
     *
     * ************************************************* Test case 3 *******
     *
     * CARD VERIFY
     * Credit - Card Not Present
     * Discover
     * Manual Entry
     * $ - $0.00
     * $ -
     * Send 75024 (zip code) for AVS data.
     * If using to obtain Token, TokenRequest = Y
     *
     */
    public function tc3(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Discover");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response'] = $response;
        return $this->successWithData($data);
    }

    /*
     *
     *
     * ************************************************* Test case 4 *******
     *
     * CARD VERIFY
     * Credit - Card Not Present
     * AmEx
     * Manual Entry
     * $ - $0.00
     * $ -
     * Send 75024 (zip code) for AVS data.
     * If using to obtain Token, TokenRequest = Y
     */
    public function tc4(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Amex");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response'] = $response;
        return $this->successWithData($data);
    }

    /*
     *
     * ************************************************* Test case 5 *******
     * SALE (for Multi-Use Token Only)
     * Credit - Card Not Present
     * Visa
     * Manual Entry
     * $ 13.01
     * $ 13.01
     * $ 13.01
     * Obtain Token, TokenRequest = Y
     * Send 6860 Dallas Pkwy 75024 for AVS data.
     * Send 123 for CVV2 data.
     */
    public function tc5(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Visa");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('13.01')
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     *
     * ************************************************* Test case 6 *******
     * SALE (for Multi-Use Token Only)
     * Credit - Card Not Present
     * MasterCard
     * Manual Entry
     * $ 13.02
     * $ 13.02
     * $ 13.02
     * Obtain Token,
     * TokenRequest = Y
     * Send 6860 (street #) 75024 (zip code) for AVS data.
     * Send 123 for CVC2 data.
     */
    public function tc6(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("MasterCard");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('13.02')
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 7 *******
     * SALE (for Multi-Use Token Only)
     * Credit - Card Not Present
     * Discover
     * Manual Entry
     * $ 13.03
     * $ 13.03
     * $ 13.03
     * Obtain Token, TokenRequest = Y
     * Send 6860 (street #) 750241234 (zip) for AVS data.
     * Send 123 for CID data.
     */
    public function tc7(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Discover");
            $address = $this->getAddress("750241234");
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('13.03')
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     *
     *
     * ************************************************* Test case 8 *******
     * SALE (for Multi-Use Token Only)
     * Credit - Card Not Present
     * AmEx
     * Manual Entry
     * $ 13.04
     * $ 13.04
     * $ 13.04
     * Obtain Token, TokenRequest = Y
     * Send 6860 Dallas Pkwy 75024 for AVS data.
     * Send 1234 for CID data.
     */
    public function tc8(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Amex");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('13.04')
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 9 *******
     * SALE
     *
     * Credit - Card Not Present
     * Visa
     * Manual Entry
     * $ 17.01
     * $ 17.01
     * $ -
     * Send 6860 Dallas Pkwy 75024 for AVS data.
     * Send 123 for CVV2 data.
     * If using token, send Value/Exp obtained from #1 or #5
     * Invoice Number and Ship Date
     * Refer to Online Void / Reversal.
     */
    public function tc9(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Visa");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('17.01')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase9")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * * ************************************************* Test case 10 *******
     * SALE
     *
     * Credit - Card Not Present
     * MasterCard
     * Manual Entry
     * $ 17.02
     * $ 17.02
     * $ 17.02
     * Send 6860 (street #) 75024 (zip code) for AVS data.
     * Send 123 for CVC2 data.
     * If using token, send Value/Exp obtained from #2 or #6
     * Invoice Number and Ship Date
     *
     */
    public function tc10(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("MasterCard");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('17.02')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase10")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 11 *******
     * SALE
     *
     * Credit - Card Not Present
     * Discover
     * Manual Entry
     * $ 17.03
     * $ 17.03
     * $ 17.03
     * Send 6860 (street #) 750241234 (zip) for AVS data.
     * Send 123 for CID data.
     * If using token, send Value/Exp obtained from #3 or #7
     * Invoice Number and Ship Date
     */
    public function tc11(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Discover");
            $address = $this->getAddress("750241234");
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('17.03')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase11")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 12 *******
     * SALE
     *
     *
     * Credit - Card Not Present
     * AmEx
     * Manual Entry
     * $ 17.04
     * $ 17.04
     * $ 17.04
     * Send 6860 Dallas Pkwy 75024 for AVS data.
     * Send 1234 for CID data.
     * If using token, send Value/Exp obtained from #4 or #8
     * Invoice Number and Ship Date
     *
     */
    public function tc12(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Amex");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('17.04')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase12")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 13 *******
     * SALE
     *
     * Credit - Card Not Present
     * JCB
     * Manual Entry
     * $ 17.05
     * $ 17.05
     * $ 17.05
     * Send 6860 Dallas Pkwy 750241234 for AVS data.
     * Send 123 for CID data.
     * Invoice Number and Ship Date
     */
    public function tc13(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("JCB");
            $address = $this->getAddress("750241234");
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('17.05')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase13")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 14a and 14b *******
     * AUTHORIZATION (Delayed Capture) And Capture
     *
     * Credit - Card Not Present
     * Visa
     * Manual Entry
     * $ 17.06
     * $ 17.06
     * Send 6860 Dallas Pkwy 75024 for AVS data.
     * Send 123 for CVV2 data.
     * Invoice Number and Ship Date
     */
    public function tc14(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Visa");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->authorize('17.06')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase14")
                ->execute();

            $trans = Transaction::fromId($response2->transactionId)->capture('17.06')->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        $data['trans'] = $trans;
        return $this->successWithData($data);
    }

    /*
     * ************************************************* Test case 15a and 15b *******
     * AUTHORIZATION (Delayed Capture) and capture
     *
     * Credit - Card Not Present
     * MasterCard
     * Manual Entry
     * $ 17.07
     * $ 17.07
     * Send 6860 Dallas Pkwy 750241234 for AVS data.
     * Send 123 for CVC2 data.
     * Invoice Number and Ship Date
     */
    public function tc15(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("MasterCard");
            $address = $this->getAddress("750241234");
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->authorize('17.07')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase15a")
                ->execute();
            $trans = Transaction::fromId($response2->transactionId)->capture('17.07')->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        $data['trans'] = $trans;
        return $this->successWithData($data);
    }

    /*
     *
     * ************************************************* Test case 16a and 16b *******
     * AUTHORIZATION (Delayed Capture)
     * DO NOT CAPTURE
     *
     * Credit - Card Not Present
     * Discover
     * Manual Entry
     * $ 17.08
     * $ 17.08
     * Send 6860 (street #) 75024 (zip code) for AVS data.
     * Send 123 for CID data.
     * Invoice Number and Ship Date
     */
    public function tc16(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Discover");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->authorize('17.08')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase16")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     *
     * ************************************************ Test case 34 *******
     * RETURN
     *
     * Credit - Card Not Present
     * MasterCard
     * Manual Entry
     * $ (15.15)
     * $ -
     * $ 15.15
     * Invoice Number and Ship Date
     */
    public function tc34(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("MasterCard");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->charge('15.15')
                ->withCurrency("USD")
                ->withAddress($address)
                ->withInvoiceNumber("TestCase34")
                ->execute();

            Transaction::fromId($response2->transactionId)->refund('15.15')
                ->withCurrency("USD")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }

    /*
     *
     * ************************************************ Test case 35 *******
     * ONLINE VOID / REVERSAL
     *
     *
     * Credit - Card Not Present
     * Visa
     * $ (17.01)
     * $17.01 / 0.00
     * $ -
     * Void # 10.
     */
    public function tc35(Request $request)
    {
        $data = [];
        $this->init();
        try {
            $card = $this->getCard("Visa");
            $address = $this->getAddress();
            $response = $card->verify()
                ->withAddress($address)
                ->withRequestMultiUseToken(true)
                ->execute();
            $card2 = new CreditCardData();
            $card2->token = $response->token;

            $response2 = $card2->authorize('17.01')
                ->withCurrency("USD")
                ->withAddress($address)
                ->execute();

            Transaction::fromId($response2->transactionId)->reverse('17.01')
                ->withCurrency("USD")
                ->execute();
        } catch (\Exception $e) {
            print_r($e->getMessage());
            die();
        }
        $data['response1'] = $response;
        $data['response2'] = $response2;
        return $this->successWithData($data);
    }
}