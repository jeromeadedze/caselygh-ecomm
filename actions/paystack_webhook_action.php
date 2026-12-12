<?php
/*
 * What this file does: Paystack's background notice of a successful payment; checks the HMAC
 *   signature, then marks the order paid.
 *
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 * - None. I wrote this file myself.
 *
 * Independently developed:
 * - The Paystack integration: starting payments, verifying them with Paystack, and the webhook.
 * - Setting up the Paystack keys and testing payments.
 */

// Paystack calls this URL in the background when a payment succeeds, even
// if the customer closed their browser before returning to the site.
// Set it in Paystack: Settings > API Keys & Webhooks > Webhook URL
//   https://YOUR-DOMAIN/actions/paystack_webhook_action.php
require_once __DIR__ . "/../core/app_config.php";
require_once __DIR__ . "/../controllers/PaymentController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$body = file_get_contents('php://input');
$payments = new PaymentController();

// Reject anything Paystack did not sign with our secret key.
if (!$payments->isValidWebhook($body, $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? null)) {
    http_response_code(401);
    exit;
}

$event = json_decode($body, true);
if (($event['event'] ?? '') === 'charge.success' && !empty($event['data']['reference'])) {
    // verify() re-checks with Paystack and is safe to run twice.
    $payments->verify($event['data']['reference']);
}

http_response_code(200);
echo 'ok';
