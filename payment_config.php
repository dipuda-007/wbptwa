<?php
// Razorpay API configuration — set these values with your API credentials.
// Provide your API Key and Secret here; do NOT commit the real secrets to public repos.

// Razorpay API key and secret (required)
$RAZORPAY_KEY = 'rzp_test_SUhukg2VcKcZPt';
$RAZORPAY_SECRET = '2RT6KP2dItoSQjnX8GQWDh1T';

// Default payment amount in paise (e.g., 10000 = 100.00 INR). Override as needed.
$PAYMENT_AMOUNT = 100; // default ₹100
$PAYMENT_CURRENCY = 'INR';
$PAYMENT_DESCRIPTION = 'Application fee';

// Optional: set a webhook secret string. If you configure your gateway to
// include this secret in the header 'X-PAYMENT-SECRET' for webhook requests,
// the webhook endpoint will verify it.
$PAYMENT_WEBHOOK_SECRET = '';

// NOTE: This file defines variables only. Other endpoints will include it and
// use the variables to call the Razorpay API and validate webhooks.

?>
