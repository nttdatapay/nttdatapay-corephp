<?php

class AtomAES {

    private const TRANSFORMATION = 'aes-256-gcm';
    private const GCM_TAG_LENGTH = 16;  // 16-byte tag
    private const IV_LENGTH = 12;       // standard GCM nonce

    /**
     * Encrypt plainText with req_enc_key (Base64 AES-256 key from the Merchant Console).
     */
    public function encrypt($plainText, $base64Key) {
        if (empty($plainText) || empty($base64Key)) {
            return "String to encrypt and Key is required.";
        }

        try {
            // Decode the base64 key
            $key = base64_decode($base64Key);

            // Check if key is 32 bytes (256 bits)
            if (strlen($key) !== 32) {
                return "Invalid key length: expected 32 bytes, got " . strlen($key) . " bytes";
            }

            // Generate a random IV
            $iv = openssl_random_pseudo_bytes(self::IV_LENGTH);

            // Encrypt the data - older PHP versions might not support the $tag parameter properly
            $tag = null;
            $cipherText = openssl_encrypt(
                $plainText,
                self::TRANSFORMATION,
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag // This will be filled by the function
            );

            if ($cipherText === false) {
                return "Encryption failed: " . openssl_error_string();
            }

            // Check if tag was generated (some PHP versions return it, some don't)
            if ($tag === null || strlen($tag) !== self::GCM_TAG_LENGTH) {
                // Try to get tag from return value or last 16 bytes
                // In some implementations, tag might be appended or handled differently
                return "Tag generation issue: " . ($tag === null ? "null tag" : "wrong length (" . strlen($tag) . ")");
            }

            // Concatenate IV + ciphertext + tag
            $out = $iv . $cipherText . $tag;

            // Return as base64 encoded string
            return base64_encode($out);

        } catch (Exception $e) {
            return "Encryption error: " . $e->getMessage();
        }
    }

    /**
     * Decrypt encrypted data with the key
     */
    public function decrypt($encData, $base64Key) {
        if (empty($encData) || empty($base64Key)) {
            return "Encrypted String to decrypt and Key is required.";
        }

        try {
            // Decode the base64 key and data
            $key = base64_decode($base64Key);
            $in = base64_decode(str_replace(' ', '+', trim($encData)));

            // Check if key is 32 bytes (256 bits)
            if (strlen($key) !== 32) {
                return "Invalid key length: expected 32 bytes, got " . strlen($key) . " bytes";
            }

            // Check minimum length (IV + tag)
            if (strlen($in) < self::IV_LENGTH + self::GCM_TAG_LENGTH) {
                return "Invalid encrypted data length";
            }

            // Extract IV, ciphertext, and tag
            $iv = substr($in, 0, self::IV_LENGTH);
            $tag = substr($in, -self::GCM_TAG_LENGTH); // Last 16 bytes is the tag
            $cipherText = substr($in, self::IV_LENGTH, strlen($in) - self::IV_LENGTH - self::GCM_TAG_LENGTH);

            // Check if we have ciphertext
            if (strlen($cipherText) === 0) {
                return "No ciphertext found in encrypted data";
            }

            // Decrypt the data
            $plainText = openssl_decrypt(
                $cipherText,
                self::TRANSFORMATION,
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag
            );

            if ($plainText === false) {
                $error = openssl_error_string();
                return "Decryption failed: " . ($error ?: "unknown error");
            }

            return $plainText;

        } catch (Exception $e) {
            return "Decryption error: " . $e->getMessage();
        }
    }
}

?>