<?php
/*
 * What this file does: Admin: downloads the email list as a CSV file.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the export from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/SubscriberController.php";

// Downloads the email list as a spreadsheet, for importing into Brevo, Mailchimp or Gmail.
require_admin();

$rows = (new SubscriberController())->getSubscribed();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="casely-email-list-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fputcsv($out, ['email', 'signed_up'], ',', '"', '');
foreach ($rows as $r) {
    // A leading = + - @ would run as a formula in Excel or Sheets.
    $email = preg_match('/^[=+\-@\t\r]/', $r['email']) ? "'" . $r['email'] : $r['email'];
    fputcsv($out, [$email, date('Y-m-d', strtotime($r['created_at']))], ',', '"', '');
}
fclose($out);
exit;
