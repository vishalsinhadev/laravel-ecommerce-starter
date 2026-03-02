<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper;
/*
 * ProPay provides the following code "AS IS."
 * ProPay makes no warranties and ProPay disclaims all warranties and conditions, express, implied or statutory,
 * including without limitation the implied warranties of title, non-infringement, merchantability, and fitness for a particular purpose.
 * ProPay does not warrant that the code will be uninterrupted or error free,
 * nor does ProPay make any warranty as to the performance or any results that may be obtained by use of the code.
 */
class ProPayApi
{

    /* change this to the production url for going live after testing https://api.propay.com */
    private $_apiBaseUrl = 'https://xmltestapi.propay.com';

    private $_certStr;

    private $_termId;

    /* for signups */
    private $_signupData;

    private $_signupInfo;

    /**
     *
     * @param string $certStr
     * @return $this
     */
    public function setCertStr($certStr)
    {
        $this->_certStr = $certStr;
        return $this;
    }

    /**
     *
     * @param array $signupData
     * @return $this
     */
    public function setSignupData($signupData)
    {
        $this->_signupData = $signupData;
        return $this;
    }

    /**
     *
     * @param string $termId
     * @return $this
     */
    public function setTermId($termId)
    {
        $this->_termId = $termId;
        return $this;
    }

    /**
     *
     * @return string
     */
    private function _getAuth()
    {
        return $this->_certStr . ':' . $this->_termId;
    }

    /**
     * Processes the signup process through the rest api
     *
     * @return $this
     */
    public function processSignup()
    {
        $data_string = json_encode($this->_signupData);

        $ch = curl_init($this->_apiBaseUrl . '/ProPayAPI/signup');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->_getAuth());
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data_string)
        ));

        $this->_signupInfo = curl_exec($ch);
        return $this;
    }

    public function getSignupInfo()
    {
        return $this->_signupInfo;
    }
}

$data = [
    "SourceEmail" => "someemail@somedomain.com",
    "FirstName" => "John",
    "MiddleInitial" => "Q",
    "LastName" => "Test",
    "BusinessLegalName" => "ProPay Partner",
    "DoingBusinessAs" => "PPA",
    "DateOfBirth" => "1/19/1997",
    "DayPhone" => "8601233421",
    "EveningPhone" => "8601233421",
    "SocialSecurityNumber" => "111111111",
    "ExternalId" => "3212157",
    "Tier" => "Merchant",
    "PhonePIN" => "1234",
    "Address" => [
        "ApartmentNumber" => null,
        "Address1" => "100 Main Street",
        "Address2" => null,
        "City" => "Rocky Hill",
        "State" => "CT",
        "Country" => "USA",
        "Zip" => "06067"
    ],
    "BankAccount" => [
        "AccountCountryCode" => "USA",
        "AccountOwnershipType" => "Personal",
        "AccountType" => "C",
        "BankAccountNumber" => "123456789",
        "BankName" => "Wells Fargo",
        "RoutingNumber" => "102000076"
    ],
    "BusinessAddress" => [
        "Address1" => "101 Main Street",
        "Address2" => "Ste. 200",
        "City" => "Rocky Hill",
        "State" => "CT",
        "Country" => "USA",
        "Zip" => "06067"
    ]
];


$proPayAPI = new ProPayApi();
$result = $proPayAPI->setCertStr('thecertstringgoesin here')
    ->setTermId('termid goes here')
    ->setSignupData($data)
    ->processSignup()
    ->getSignupInfo();

// The online Windows XP simulator runs in a web browser and its operation imitates the operating system. You can use it to prank someone.