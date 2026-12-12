<?php
/*
 * What this file does: Sends emails (welcome, password reset, orders) through Brevo's email API, and wraps
 *   them in a simple Casely-branded layout.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the Brevo API call and the email layout from my instructions.
 *
 * Independently developed:
 * - Choosing which emails the shop sends and what they say.
 * - Setting up the Brevo account and sender address, and testing the emails.
 */

// Settings live in core/app_config.php:
//   BREVO_API_KEY  - Brevo > SMTP & API > API keys
//   MAIL_FROM      - a sender address verified in Brevo
//   MAIL_FROM_NAME - the name customers see, e.g. "Casely"
// Without a key, emails are not sent; the subject and any link go to the PHP error log
// so the flows can still be tested locally.

function send_mail($toEmail, $toName, $subject, $html, $text)
{
    $key = defined('BREVO_API_KEY') ? BREVO_API_KEY : '';
    if ($key === '' || !defined('MAIL_FROM')) {
        error_log("Casely mail (not sent, no BREVO_API_KEY) to $toEmail: $subject\n$text");
        return false;
    }

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['accept: application/json', 'content-type: application/json', 'api-key: ' . $key],
        CURLOPT_POSTFIELDS => json_encode([
            'sender' => ['email' => MAIL_FROM, 'name' => defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Casely'],
            'to' => [['email' => $toEmail, 'name' => $toName]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ]),
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($status < 200 || $status >= 300) {
        error_log("Casely mail failed ($status) to $toEmail: " . substr((string) $body, 0, 300));
        return false;
    }
    return true;
}

// One layout for every email: heading, paragraphs, optional extra HTML (e.g. an invoice table,
// already escaped by the caller), one red button, small footer.
// $paragraphs are plain text; they are escaped here.
function mail_layout($heading, array $paragraphs, $buttonText = null, $buttonUrl = null, $footnote = '', $bodyHtml = '')
{
    $p = '';
    foreach ($paragraphs as $line) {
        $p .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.5;color:#111111;">' . e($line) . '</p>';
    }
    $button = $buttonText
        ? '<p style="margin:24px 0;"><a href="' . e($buttonUrl) . '" style="display:inline-block;background:#ff0405;color:#ffffff;text-decoration:none;font-weight:600;font-size:16px;padding:12px 24px;border-radius:8px;">' . e($buttonText) . '</a></p>'
        : '';
    $note = $footnote !== '' ? '<p style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#555555;">' . e($footnote) . '</p>' : '';

    return '<!DOCTYPE html><html lang="en"><body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:24px 12px;"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:12px;padding:32px;">'
        . '<tr><td>'
        . '<p style="margin:0 0 24px;font-size:22px;font-weight:700;color:#ff0405;">Casely</p>'
        . '<h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;color:#111111;">' . e($heading) . '</h1>'
        . $p . $bodyHtml . $button . $note
        . '</td></tr></table>'
        . '<p style="margin:16px 0 0;font-size:12px;color:#888888;">Casely · Custom phone cases, made in Ghana</p>'
        . '</td></tr></table></body></html>';
}
