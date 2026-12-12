<?php
/*
 * What this file does: Template for core/app_config.php (site URL, Paystack keys, prices); the real
 *   file is git-ignored.
 *
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - The two community reward settings (percent off and days valid).
 *
 * Independently developed:
 * - My lab work: the settings layout, prices and Paystack key slots.
 * - Reviewing and testing every later change.
 */
// Copy this file to core/app_config.php and fill in your values.
// core/app_config.php is git-ignored so keys never reach GitHub.

// Full URL of the app's root folder, no trailing slash.
// Paystack sends customers back here after they pay.
define("APP_URL", "http://localhost/casely");

// Paystack keys: Dashboard > Settings > API Keys & Webhooks.
// Use the sk_test_/pk_test_ keys while building, live keys for the demo.
define("PAYSTACK_SECRET_KEY", "sk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx");
define("PAYSTACK_PUBLIC_KEY", "pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx");

// Pricing (GHS). Confirm these with the owner.
define("TOUGH_EXTRA", 25);          // extra cost of a Tough case over Standard
define("CUSTOM_CASE_PRICE", 150);   // custom case, Standard
define("DELIVERY_FEE", 30);         // flat delivery fee

// Log users out after this many seconds of inactivity.
define("SESSION_TIMEOUT", 60 * 60);

// Upload limit for photos (bytes).
define("MAX_UPLOAD_BYTES", 8 * 1024 * 1024);

// Thank-you discount code for an approved community photo (one use).
define("COMMUNITY_REWARD_PERCENT", 10); // % off the cases
define("COMMUNITY_REWARD_DAYS", 90);    // days the code can be used for
