<?php

require_once __DIR__ . '/AtomAES.php';
require_once __DIR__ . '/OAuthUtil.php';

class PaymentProcessor {
    private $atomenc;
    private $config;

    public function __construct() {
        $this->atomenc = new AtomAES();
        $this->loadConfig();
    }

    private function loadConfig() {
        $this->config = [
            'reqEncKey' => $_ENV['REQUEST_ENCRYPTION_KEY'],
            'respEncKey' => $_ENV['RESPONSE_ENCRYPTION_KEY'],
            'merchId' => $_ENV['MERCH_ID'],
            'clientSecret' => $_ENV['CLIENT_SECRET'],
            'product' => $_ENV['PRODUCT'],
            'custAccNo' => $_ENV['CUSTOMER_ACCOUNT_NO'],
            'custEmail' => $_ENV['CUSTOMER_EMAIL'],
            'custMobile' => $_ENV['CUSTOMER_MOBILE'],
            'oauthURL' => $_ENV['OAUTH_URL'],
            'orderURL' => $_ENV['ORDER_URL'],
            'returnURL' => $_ENV['RETURN_URL']
        ];
    }

    public function initiatePayment($amount = 100.00) {
        // Step 1: Get OAuth access token
        $oauthResult = OAuthUtil::getAccessToken(
            $this->config['oauthURL'],
            $this->config['merchId'],
            $this->config['clientSecret']
        );

        if (!$oauthResult['success']) {
            return ['error' => 'Failed to obtain access token: ' . $oauthResult['error']];
        }

        $accessToken = $oauthResult['access_token'];
        $merchTxnId = uniqid(); // Generate unique transaction ID

        // Create payment request data
        $paymentData = [
            'payInstrument' => [
                'headDetails' => [
                    'version' => 'OTSv1.1', // Updated version
                    'api' => 'ORDER_API',
                    'platform' => 'FLASH'
                ],
                'merchDetails' => [
                    'merchId' => $this->config['merchId'],
                    'merchTxnId' => $merchTxnId,
                    'merchTxnDate' => date('Y-m-d H:i:s') // Current timestamp
                ],
                'payDetails' => [
                    'amount' => $amount,
                    'product' => $this->config['product'],
                    'custAccNo' => $this->config['custAccNo'],
                    'txnCurrency' => 'INR',
                    'prodDetails' => [
                        [
                            'prodName' => $this->config['product'],
                            'prodAmount' => $amount
                        ]
                    ]
                ],
                'custDetails' => [
                    'custEmail' => $this->config['custEmail'],
                    'custMobile' => $this->config['custMobile']
                ],
                'extras' => [
                    'udf1' => '',
                    'udf2' => '',
                    'udf3' => '',
                    'udf4' => '',
                    'udf5' => ''
                ]
            ]
        ];

        $jsondata = json_encode($paymentData, JSON_UNESCAPED_SLASHES);

        // Encrypt the request data (using GCM - no salt needed)
        $encData = $this->atomenc->encrypt($jsondata, $this->config['reqEncKey']);

        // Use OAuth access token for authorization
        $authHeader = "Bearer " . $accessToken;

        // Initialize cURL for ORDER API
        $curl = curl_init();

        // Send data in the request body instead of query parameters
        $postData = 'encData=' . urlencode($encData) . '&merchId=' . $this->config['merchId'];

        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->config['orderURL'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => 1,
            CURLOPT_CAINFO => __DIR__ . '/cacert.pem',
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                "Authorization: " . $authHeader,
                "Content-Type: application/x-www-form-urlencoded",
                "Content-Length: " . strlen($postData)
            ),
        ));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError) {
            return ['error' => 'CURL Error: ' . $curlError];
        }

        if ($httpCode !== 200) {
            error_log('AtomPay order request HTTP error ' . $httpCode . ': ' . $response);

            return ['error' => 'HTTP Error: ' . $httpCode];
        }

        // Check if response is URL-encoded format (contains merchId and encData)
        if (strpos($response, 'merchId=') !== false && strpos($response, 'encData=') !== false) {
            // Parse URL-encoded response
            parse_str($response, $parsedResponse);

            // Extract encData for decryption
            if (isset($parsedResponse['encData'])) {
                $decryptedData = $this->atomenc->decrypt($parsedResponse['encData'], $this->config['respEncKey']);

                // Try to parse decrypted data as JSON
                $responseData = json_decode($decryptedData, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    // If JSON parsing fails, use the decrypted data as is
                    $responseData = ['raw_decrypted_data' => $decryptedData];
                }
            } else {
                return ['error' => 'encData not found in response'];
            }
        } else {
            // Parse the response (JSON format for ORDER API)
            $responseData = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['error' => 'Failed to parse JSON response: ' . json_last_error_msg()];
            }
        }

        if (isset($responseData['orderId']) && !empty($responseData['orderId'])) {
            // Handle case where response contains orderId instead of atomTokenId
            return [
                'success' => true,
                'atomTokenId' => $responseData['orderId'], // Use orderId as atomTokenId
                'merchTxnId' => $merchTxnId,
                'amount' => $amount,
                'requestPayload' => $paymentData
            ];
        } else if (isset($responseData['responseDetails']['txnStatusCode']) && $responseData['responseDetails']['txnStatusCode'] == 'OTS0000') {
            // Handle case where response is in the old format
            return [
                'success' => true,
                'atomTokenId' => isset($responseData['atomTokenId']) ? $responseData['atomTokenId'] : (isset($responseData['orderId']) ? $responseData['orderId'] : ''),
                'merchTxnId' => $merchTxnId,
                'amount' => $amount,
                'requestPayload' => $paymentData
            ];
        } else {
            return [
                'error' => isset($responseData['responseDetails']['message']) ? $responseData['responseDetails']['message'] : 'Transaction failed',
                'errorCode' => isset($responseData['responseDetails']['txnStatusCode']) ? $responseData['responseDetails']['txnStatusCode'] : 'UNKNOWN'
            ];
        }
    }
}
