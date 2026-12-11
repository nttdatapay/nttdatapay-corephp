# NTTDATA Pay - CorePHP v2 Implementation

## Overview
This is an updated implementation of the NTTDATA Payment Gateway integration using CorePHP with improved architecture, enhanced error handling.

## Key Improvements Over CorePHP v1

### 1. Better Code Organization
- Separated concerns with dedicated classes for payment processing, response handling, and OAuth utilities
- Improved code readability and maintainability

### 2. Enhanced Error Handling
- Comprehensive error handling for all API interactions
- Detailed error reporting for debugging
- Graceful failure handling

### 3. Updated API Features
- OTSv2.0 protocol support
- Dynamic transaction timestamp generation
- Configurable payment amounts
- OAuth 2.0 authentication flow

### 4. Security Enhancements
- Improved data validation
- Better protection against injection attacks
- Secure handling of sensitive data
- Proper OAuth 2.0 token management

## Prerequisites
- PHP version 7.3 to 8.4.4
- UAT MID and keys provided by NTTDATA Payment Services

## Project Structure
The project contains the following files:
- `index.php` - Payment request initiation with improved UI
- `response.php` - Enhanced response handler with detailed transaction information
- `AtomAES.php` - Encryption/decryption logic
- `OAuthUtil.php` - OAuth 2.0 token management utilities
- `config.php` - Environment configuration loader
- `.env` - Configuration file with API keys and settings
- `cacert.pem` - Certificate required for secure server-to-server calls
- `README.md` - This documentation file

## Installation and Setup

### 1. Environment Configuration
1. Update the `.env` file with your:
   - Merchant ID
   - Client Secret for OAuth
   - API keys and encryption keys
   - Customer details
   - URLs for OAuth, authentication, checkoutjs and response handling

### 2. Web Server Setup
1. Ensure the project is accessible through a web server
2. Verify that PHP is properly configured
3. Check that required PHP extensions are enabled (OpenSSL, cURL)

### 3. Certificate Verification
1. The `cacert.pem` file must be present in the project root
2. Ensure the file path in the code matches your server setup

## Usage

### Initiating a Payment
1. Navigate to `index.php` in your browser
3. Click "Pay Now"
4. The system will first obtain an OAuth access token
5. Then it will initiate the payment request with the access token
6. If successful, you'll see transaction details and a "Proceed to Payment" button
7. Click the button to open the payment gateway

### Handling Responses
1. The payment gateway will POST response data to `response.php`
2. The response handler will decrypt and display transaction details
3. Transaction status and details are shown in a formatted view

## Authentication Flow

The implementation now follows a two-step authentication process:

1. **OAuth Token Retrieval**:
   - Endpoint: `https://paynetzuat.atomtech.in/otsv2/staging/oauth`
   - Method: POST
   - Authentication: Basic Auth (Merchant ID : Client Secret)
   - Response: JSON containing access_token

2. **Order API Call**:
   - Endpoint: `https://paynetzuat.atomtech.in/otsv2/payment/order`
   - Method: POST
   - Authentication: Bearer Token (from step 1)
   - Data: Encrypted payment request as URL parameters

## API Endpoints Configuration

### OAuth Endpoint
- UAT: `https://paynetzuat.atomtech.in/otsv2/staging/oauth`
- Production: (Provided by NTTDATA)

### Order API URL
- UAT: `https://paynetzuat.atomtech.in/otsv2/payment/order`
- Production: (Provided by NTTDATA)

### JavaScript Library
- UAT: `https://pgtest.atomtech.in/staticdata/ots/js/atomcheckout.js`
- Production: (Provided by NTTDATA)

## Troubleshooting

### Common Issues
1. **OAuth Token Errors**: Check Merchant ID and Client Secret
2. **CURL Errors**: Check network connectivity and certificate path
3. **Decryption Failures**: Verify that encryption keys match those in the merchant dashboard
4. **Authentication Errors**: Confirm OAuth flow is working correctly

### Error Codes
- OTS0000: Success
- Other codes: Refer to NTTDATA documentation for specific error meanings

## Security Best Practices

1. **Key Management**:
   - Store keys securely, preferably in a database
   - Implement key rotation mechanisms
   - Never hardcode keys in source files for production

2. **OAuth Security**:
   - Protect Client Secret
   - Use HTTPS for all API calls
   - Implement proper token storage and refresh mechanisms

3. **Environment Separation**:
   - Use separate configurations for UAT and Production
   - Never use UAT endpoints in production

4. **Data Validation**:
   - Always validate and sanitize input data
   - Validate responses from the payment gateway

## Support
For technical issues, contact NTTDATA Payment Services support.