<?php

class OAuthUtil {

    /**
     * Get OAuth access token
     *
     * @param string $oauthUrl
     * @param string $merchId
     * @param string $clientSecret
     * @return array
     */
    public static function getAccessToken($oauthUrl, $merchId, $clientSecret) {
        $curl = curl_init();

        // Create basic auth header
        $credentials = base64_encode($merchId . ':' . $clientSecret);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $oauthUrl . '?merchId=' . $merchId,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => array(
                'Authorization: Basic ' . $credentials
            ),
        ));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError) {
            return [
                'success' => false,
                'error' => 'CURL Error: ' . $curlError
            ];
        }

        if ($httpCode !== 200) {
            return [
                'success' => false,
                'error' => 'HTTP Error: ' . $httpCode,
                'response' => $response
            ];
        }

        $responseData = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'Failed to parse JSON response: ' . json_last_error_msg(),
                'response' => $response
            ];
        }

        if (!isset($responseData['access_token'])) {
            return [
                'success' => false,
                'error' => 'Access token not found in response',
                'response' => $response
            ];
        }

        return [
            'success' => true,
            'access_token' => $responseData['access_token'],
            'token_type' => isset($responseData['token_type']) ? $responseData['token_type'] : 'Bearer',
            'expires_in' => isset($responseData['expires_in']) ? $responseData['expires_in'] : null
        ];
    }
}

?>