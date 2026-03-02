<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use GlobalPayments\Api\ServicesContainer;
use GlobalPayments\Api\Entities\Address;
use GlobalPayments\Api\Entities\Customer;
use GlobalPayments\Api\Entities\Exceptions\ApiException;
use GlobalPayments\Api\Entities\Exceptions\BuilderException;
use GlobalPayments\Api\Entities\Exceptions\ConfigurationException;
use GlobalPayments\Api\Entities\Exceptions\GatewayException;
use GlobalPayments\Api\Entities\Exceptions\UnsupportedTransactionException;
use GlobalPayments\Api\PaymentMethods\CreditCardData;
use GlobalPayments\Api\ServiceConfigs\Gateways\PorticoConfig;
use GlobalPayments\Api\Utils\GenerationUtils;
use Illuminate\Http\Request;

/**
 * Class SampleHeartLandController
 *
 * @package App\Http\Controllers
 */
class SampleHeartLandController extends Controller
{

    const SERVICE_URL = 'https://cert.api2.heartlandportico.com';

    const SECRET_KEY = 'skapi_cert_McPfBACXcGwABMLE6TG_rdf3Ig4TA3VpEdpUnkh8Bw';

    const DEVELOPER_ID = '002914';

    const VERSION_NO = '5365';

    /**
     * Current User
     *
     * @authenticated
     */
    function getCard($request)
    {
        // From Token
        $card = new CreditCardData();
        $card->token = $request->get('api_token');
        return $card;
    }

    // Call to undefined function App\Http\Controllers\getIdentifier()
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

    public function actionAuthorize(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = self::SECRET_KEY;
        $config->developerId = self::DEVELOPER_ID;
        $config->versionNumber = self::VERSION_NO;
        $config->serviceUrl = self::SERVICE_URL;
        ServicesContainer::configureService($config);

        $card = $this->getCard($request);

        $customer = new Customer();
        $customer->key = GenerationUtils::getGuid();
        $customer->firstName = "Vishal";
        $customer->lastName = "Sinha";
        $customer->company = getAppConfig('name');
        $customer->email = 'vishal.sinha1@ecommerce.com';

        $customer->address = new Address();
        $customer->address->streetAddress1 = '6860 Dallas';
        $customer->address->streetAddress2 = 'Pkwy';
        $customer->address->city = 'Dallas';
        $customer->address->postalCode = '750241234';
        $customer->address->country = 'USA';
        $customer->id = "123";
        $customer->mobilePhone = '9876543210';

        $customerData = $customer->create();

        $paymentMethod = $this->createPaymentMethod($customerData, $request);
        try {

            $response = $card->authorize(1000.00)
                ->withInvoiceNumber("1")
                ->withRequestMultiUseToken(true)
                ->withPaymentMethod($paymentMethod)
                ->withCustomerData($customerData)
                ->
            // withCustomerId(12)
            withCurrency("USD")
                ->execute();
        } catch (BuilderException $e) {
            // handle builder errors
            dd($e);
            die();
        } catch (ConfigurationException $e) {
            // handle errors related to your services configuration
            dd($e);
            die();
        } catch (GatewayException $e) {
            // handle gateway errors/exceptions
            dd($e);
            die();
        } catch (UnsupportedTransactionException $e) {
            // handle errors when the configured gateway doesn't support
            // desired transaction
            dd($e);
            die();
        } catch (ApiException $e) {
            dd($e);
            die();
        }

        print_r($response);
        die();
    }

    public function refund(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = self::SECRET_KEY;
        $config->developerId = self::DEVELOPER_ID;
        $config->versionNumber = self::VERSION_NO;
        $config->serviceUrl = self::SERVICE_URL;
        ServicesContainer::configureService($config);

        $card = $this->getCard($request);

        $response = $card->refund(1000.00)
            ->withCurrency('USD')
            ->withInvoiceNumber('1')
            ->execute();

        print_r($response);
        die();
    }

    public function charge(Request $request)
    {
        $config = new PorticoConfig();
        $config->secretApiKey = self::SECRET_KEY;
        $config->developerId = self::DEVELOPER_ID;
        $config->versionNumber = self::VERSION_NO;
        $config->serviceUrl = self::SERVICE_URL;
        ServicesContainer::configureService($config);

        $card = $this->getCard($request);

        try {
            $response = $card->charge(1000.00)
                ->withCurrency("USD")
                ->withInvoiceNumber(1);
            $response = $response->execute();
        } catch (\Exception $e) {
            // handle builder errors
            throw new \Exception($e->getMessage());
        }
        print_r($response);
        die();
    }
}