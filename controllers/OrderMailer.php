<?php
/*
 * What this file does: Order emails: the invoice with a tracking link once Paystack confirms payment,
 *   and an update each time the team moves an order to a new status.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the emails and the invoice table from my instructions.
 *
 * Independently developed:
 * - Deciding which updates customers get and what each one says.
 * - Reviewing, testing it, and getting problems fixed.
 */

require_once __DIR__ . "/../core/mailer.php";
require_once __DIR__ . "/OrderController.php";
require_once __DIR__ . "/DeliveryController.php";

/**
 * OrderMailer
 * Builds and sends order emails. Every method swallows its own errors:
 * an email problem must never stop a payment or a status change.
 */
class OrderMailer
{
    private $orders;

    // What each status update says. 'paid' is covered by the invoice email.
    private const UPDATES = [
        'printing' => [
            'subject' => 'We are making your Casely case',
            'heading' => 'Your case is being made',
            'lines' => ["Good news: we've started printing your order {invoice}.", "We'll email you again when it's on its way to you."],
        ],
        'out_for_delivery' => [
            'subject' => 'Your Casely order is on its way',
            'heading' => 'Your order is on its way',
            'lines' => ["Order {invoice} has left our workshop and is on its way to {address}.", "The rider will call {phone} when they're close."],
        ],
        'delivered' => [
            'subject' => 'Your Casely order was delivered',
            'heading' => 'Delivered. Enjoy your new case!',
            'lines' => ["Order {invoice} has been delivered. We hope you love it.", "Tag us on Instagram @casely.gh or share a photo on our Community page. Approved photos earn a discount code."],
        ],
        'cancelled' => [
            'subject' => 'Your Casely order was cancelled',
            'heading' => 'Your order was cancelled',
            'lines' => ["Order {invoice} has been cancelled.", "If you paid for it, message us on WhatsApp at 0509868659 and we'll sort out your refund."],
        ],
    ];

    public function __construct()
    {
        $this->orders = new OrderController();
    }

    // Sent once, right after Paystack confirms the payment.
    public function sendInvoice($orderId)
    {
        try {
            $order = $this->orders->getOrder($orderId);
            if (!$order) {
                return false;
            }
            $items = $this->orders->getOrderItems($orderId);
            $first = strtok($order['customer_name'], ' ');
            $track = $this->orders->trackingUrl($order, site_url());
            $eta = !empty($order['eta_from']) ? DeliveryController::formatWindow($order['eta_from'], $order['eta_to']) : '';

            $lines = ["Thank you for your order! We've received your payment for order {$order['invoice_no']}."];
            if ($eta !== '') {
                $lines[] = "Estimated arrival: $eta.";
            }
            if (array_filter($items, fn($i) => $i['design_id'])) {
                $lines[] = "Our team checks every custom design before printing. If anything needs changing, we'll contact you.";
            }

            $html = mail_layout("Hi $first, your order is in", $lines, 'Track your order', $track,
                "Questions? Reply to this email or message us on WhatsApp at 0509868659.",
                $this->invoiceTable($order, $items));
            $text = "Hi $first,\n\n" . implode("\n", $lines) . "\n\n" . $this->invoiceText($order, $items)
                . "\nTrack your order: $track\n\nQuestions? Reply to this email or message us on WhatsApp at 0509868659.\n";

            return send_mail($order['customer_email'], $order['customer_name'], "Your Casely receipt: order {$order['invoice_no']}", $html, $text);
        } catch (Throwable $e) {
            error_log('Invoice email failed for order ' . $orderId . ': ' . $e->getMessage());
            return false;
        }
    }

    // Sent when the team moves an order to printing, out for delivery, delivered or cancelled.
    public function sendStatusUpdate($orderId, $status)
    {
        if (!isset(self::UPDATES[$status])) {
            return false;
        }
        try {
            $order = $this->orders->getOrder($orderId);
            if (!$order) {
                return false;
            }
            $u = self::UPDATES[$status];
            $fill = [
                '{invoice}' => $order['invoice_no'],
                '{address}' => trim($order['delivery_address'] . ', ' . $order['delivery_city'], ', '),
                '{phone}' => $order['delivery_phone'],
            ];
            $lines = array_map(fn($l) => strtr($l, $fill), $u['lines']);
            if ($status === 'out_for_delivery' && !empty($order['eta_from'])) {
                $lines[] = 'Estimated arrival: ' . DeliveryController::formatWindow($order['eta_from'], $order['eta_to']) . '.';
            }
            $first = strtok($order['customer_name'], ' ');
            $track = $this->orders->trackingUrl($order, site_url());

            $html = mail_layout("Hi $first. " . $u['heading'], $lines, 'Track your order', $track,
                "Questions? Reply to this email or message us on WhatsApp at 0509868659.");
            $text = "Hi $first,\n\n" . implode("\n", $lines) . "\n\nTrack your order: $track\n";

            return send_mail($order['customer_email'], $order['customer_name'], $u['subject'] . " ({$order['invoice_no']})", $html, $text);
        } catch (Throwable $e) {
            error_log('Status email failed for order ' . $orderId . ': ' . $e->getMessage());
            return false;
        }
    }

    // Sent when the team rejects a custom design: says why, and what the customer can do next.
    public function sendDesignRejected($designId)
    {
        try {
            require_once __DIR__ . '/CustomDesignController.php';
            $designs = new CustomDesignController();
            $design = $designs->getDesign($designId);
            $order = $design ? $this->orders->getOrder($designs->getOrderIdForDesign($designId)) : null;
            if (!$design || !$order) {
                return false;
            }
            $first = strtok($order['customer_name'], ' ');
            $case = $design['model_name'] . ' ' . strtolower($design['case_type']) . ' case';
            $lines = [
                "Thank you for your order {$order['invoice_no']}. Our team checks every custom design before printing, and we can't print the one for your $case.",
                'The reason: ' . rtrim($design['review_note'], '. ') . '.',
                "You can send us a new photo or design and we'll print that instead. Message us on WhatsApp at 0509868659 or reply to this email.",
                "If you'd rather not, tell us and we'll refund this case in full.",
            ];
            if (count($this->orders->getOrderItems($order['order_id'])) > 1) {
                $lines[3] .= " The rest of your order isn't affected.";
            }
            $wa = 'https://wa.me/233509868659?text=' . rawurlencode("Hi Casely, about my design for order {$order['invoice_no']}: ");
            $html = mail_layout("Hi $first, we need a new design", $lines, 'Message us on WhatsApp', $wa,
                'We reply within a day. You can also reply to this email.');
            $text = "Hi $first,\n\n" . implode("\n\n", $lines) . "\n\nWhatsApp: $wa\n";

            return send_mail($order['customer_email'], $order['customer_name'], "We need a new design for your Casely order {$order['invoice_no']}", $html, $text);
        } catch (Throwable $e) {
            error_log('Design rejected email failed for design ' . $designId . ': ' . $e->getMessage());
            return false;
        }
    }

    // ---------- Invoice ----------
    private function invoiceRows(array $order, array $items)
    {
        $rows = [];
        $subtotal = 0;
        foreach ($items as $i) {
            $line = $i['unit_price'] * $i['qty'];
            $subtotal += $line;
            $rows[] = [(int) $i['qty'] . ' × ' . $i['item_name'], ghs($line)];
        }
        $rows[] = ['Subtotal', ghs($subtotal)];
        if ((float) ($order['discount'] ?? 0) > 0) {
            $rows[] = ['Discount · ' . $order['discount_code'], '−' . ghs($order['discount'])];
        }
        $zone = $order['delivery_zone'] ? ' · ' . $order['delivery_zone'] . ($order['weekend_delivery'] ? ', weekend' : '') : '';
        $rows[] = ['Delivery' . $zone, ghs($order['delivery_fee'])];
        return $rows;
    }

    private function invoiceTable(array $order, array $items)
    {
        $cell = 'padding:8px 0;border-bottom:1px solid #eeeeee;font-size:15px;color:#111111;';
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 16px;border-collapse:collapse;">'
            . '<tr><td colspan="2" style="padding:0 0 8px;font-size:13px;color:#555555;">Order ' . e($order['invoice_no'])
            . ' · ' . e(date('j M Y', strtotime($order['order_date'] ?? 'now'))) . '</td></tr>';
        foreach ($this->invoiceRows($order, $items) as [$label, $amount]) {
            $html .= '<tr><td style="' . $cell . '">' . e($label) . '</td><td align="right" style="' . $cell . 'white-space:nowrap;">' . e($amount) . '</td></tr>';
        }
        $html .= '<tr><td style="padding:12px 0 0;font-size:17px;font-weight:700;color:#111111;">Total paid</td>'
            . '<td align="right" style="padding:12px 0 0;font-size:17px;font-weight:700;color:#111111;white-space:nowrap;">' . e(ghs($order['total'])) . '</td></tr>'
            . '<tr><td colspan="2" style="padding:16px 0 0;font-size:14px;color:#555555;">Delivering to ' . e($order['delivery_name']) . ', '
            . e($order['delivery_address']) . ', ' . e($order['delivery_city']) . ' · ' . e($order['delivery_phone']) . '</td></tr>'
            . '</table>';
        return $html;
    }

    private function invoiceText(array $order, array $items)
    {
        $text = "Order {$order['invoice_no']}\n";
        foreach ($this->invoiceRows($order, $items) as [$label, $amount]) {
            $text .= "$label: $amount\n";
        }
        return $text . "Total paid: " . ghs($order['total']) . "\nDelivering to {$order['delivery_name']}, {$order['delivery_address']}, {$order['delivery_city']}\n";
    }
}
