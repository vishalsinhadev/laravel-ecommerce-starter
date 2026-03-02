<?php
use App\Models\Venue;

return [
    'vendorone' => [
        'name' => 'VendorOne',
        'email' => [
            'from' => 'VendorOne Support',
            'from_name' => 'support@vendorone.com',
            'bcc_name' => 'VendorOne Support',
            'bcc_email' => 'support@vendorone.com',
            'support' => 'support@vendorone.com'
        ],
        'aws' => [
            'route53' => [
                'HostedZoneId' => '',
                'DNSName' => ''
            ]
        ],
        'ftp' => [
            'host' => 'prodftp.vendorone.com',
            'username' => 'batch.vendorone.com',
            'password' => 'Batch@VendorOne'
        ],
        'google_api_key' => '',
        'url_domain' => 'vendorone.com',
        's3_directory_name' => '/vendorone/',
        'asset' => [
            'email' => [
                'app_white_logo' => 'vendorone_white_logo.png',
                'app_black_logo' => 'vendorone_black_logo.png',
                'powered_by_logo' => 'ecommerce_logo.png',
                'android_app_logo' => 'android_app_logo.png',
                'ios_app_logo' => 'ios_app_logo.png',
                'footer_android_app_logo' => 'android_app_footer_logo.png',
                'footer_ios_app_logo' => 'ios_app_footer_logo.png',
                'fb' => 'fb.png',
                'twitter' => 'twitter.png',
                'instagram' => 'instagram.png',
                'screen' => 'screen.png'
            ]
        ],
        'payment_type' => Venue::PAYMENT_STRIPE,
        'base_url' => 'https://vendorone.com/',
        'google' => [
            'analytics_id' => '',
            'tag_id' => ''
        ],
        'elavon_url' => 'https://api.demo.convergepay.com/VirtualMerchantDemo/processxml.do',
        'elavon_token_url' => 'https://api.demo.convergepay.com/hosted-payments/transaction_token',
        "commodity_code" => ''
    ],
    'vendortwo' => [
        'name' => 'VendorTwo',
        'email' => [
            'from' => 'VendorTwo Support',
            'from_name' => 'support@vendortwo.com',
            'bcc_name' => 'VendorTwo Support',
            'bcc_email' => 'support@vendortwo.com',
            'support' => 'support@vendortwo.com'
        ],
        'aws' => [
            'route53' => [
                'HostedZoneId' => '',
                'DNSName' => ''
            ]
        ],
        'ftp' => [
            'host' => 'ftp.vendortwo.com',
            'username' => 'batch.vendortwo.com',
            'password' => 'Batch@VendorTwo'
        ],
        'google_api_key' => '',
        'url_domain' => 'vendortwo.com',
        's3_directory_name' => '/vendortwo/',
        'asset' => [
            'email' => [
                'app_white_logo' => 'vendortwo_white_logo.png',
                'app_black_logo' => 'vendortwo_black_logo.png',
                'powered_by_logo' => 'ecommerce_logo.png',
                'android_app_logo' => 'android_app_logo.png',
                'ios_app_logo' => 'ios_app_logo.png',
                'footer_android_app_logo' => 'android_app_footer_logo.png',
                'footer_ios_app_logo' => 'ios_app_footer_logo.png',
                'fb' => 'fb.png',
                'twitter' => 'twitter.png',
                'instagram' => 'instagram.png',
                'screen' => 'screen.png'
            ]
        ],
        'payment_type' => Venue::PAYMENT_STRIPE,
        'base_url' => 'https://vendortwo.com/',
        'google' => [
            'analytics_id' => '',
            'tag_id' => ''
        ],
        'elavon_url' => 'https://api.demo.convergepay.com/VirtualMerchantDemo/processxml.do',
        'elavon_token_url' => 'https://api.demo.convergepay.com/hosted-payments/transaction_token',
        "commodity_code" => ''
    ],
];
?>