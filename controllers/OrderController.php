<?php
/*
 * What this file does: Orders: creating from the cart, status changes (only after payment), tracking
 *   links and sales totals.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the rules from my instructions, including the customer email when the status changes.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../classes/OrderClass.php";

/**
 * OrderController
 * Orders, order status changes and the admin sales summary.
 */
class OrderController
{
    private $orderModel;

    // Every status an order can have, in the order it normally moves through them.
    const STATUSES = ['pending_payment', 'paid', 'printing', 'out_for_delivery', 'delivered', 'cancelled'];
    // Orders the team still has to act on: paid, but not yet delivered.
    const TO_DO = ['paid', 'printing', 'out_for_delivery'];
    // The steps a paid order goes through, in order (shown as a progress bar in Admin > Orders).
    const STEPS = ['paid', 'printing', 'out_for_delivery', 'delivered'];
    // The usual next step for each status, and the button that takes it. Awaiting payment waits for Paystack.
    const NEXT_STEP = [
        'paid' => ['printing', 'Start printing'],
        'printing' => ['out_for_delivery', 'Send for delivery'],
        'out_for_delivery' => ['delivered', 'Mark delivered'],
    ];

    public function __construct()
    {
        $this->orderModel = new OrderClass();
    }

    /**
     * Validate delivery details and create a pending order from the cart.
     * Returns ['success' => bool, 'order_id' => int, 'error' => string]
     */
    public function createFromCart($customerId, array $delivery, array $cartItems, array $quote)
    {
        if (!$cartItems) {
            return ['success' => false, 'error' => 'Your cart is empty. Add a case to check out.'];
        }
        foreach (['name', 'phone', 'address', 'city'] as $field) {
            if (trim($delivery[$field] ?? '') === '') {
                return ['success' => false, 'error' => 'Fill in all delivery details.'];
            }
        }
        if (!preg_match('/^\+?\d{9,15}$/', preg_replace('/[\s-]/', '', $delivery['phone']))) {
            return ['success' => false, 'error' => 'Enter a valid phone number for delivery.'];
        }
        // Match the database columns, so a long entry gets a clear message instead of a failed order.
        $limits = ['name' => [100, 'Full name'], 'phone' => [20, 'Phone number'], 'address' => [255, 'Address'], 'city' => [60, 'Town or city']];
        foreach ($limits as $field => [$max, $label]) {
            if (mb_strlen(trim($delivery[$field])) > $max) {
                return ['success' => false, 'error' => "$label is too long. Use $max characters or fewer."];
            }
        }

        $orderId = $this->orderModel->createOrder($customerId, array_map('trim', $delivery), $cartItems, $quote);
        return $orderId ? ['success' => true, 'order_id' => $orderId] : ['success' => false, 'error' => 'We could not create your order. Try again.'];
    }

    public function getOrder($orderId)
    {
        return $this->orderModel->getOrder($orderId);
    }

    // Tokens are 32 hex characters, so anything else can't be an order.
    public function getOrderByToken($token)
    {
        return is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token) ? $this->orderModel->getOrderByToken($token) : null;
    }

    public function getStatusDates($orderId)
    {
        return $this->orderModel->getStatusDates($orderId);
    }

    // Link to an order's tracking page. $order needs order_id and tracking_token.
    public function trackingUrl(array $order, $root)
    {
        $token = $order['tracking_token'] ?: $this->orderModel->ensureTrackingToken($order['order_id']);
        return $root . '/views/track.php?t=' . $token;
    }

    public function getOrderItems($orderId)
    {
        return $this->orderModel->getOrderItems($orderId);
    }

    public function getOrdersByCustomer($customerId)
    {
        return $this->orderModel->getOrdersByCustomer($customerId);
    }

    // $view is a status, 'todo' (paid but not delivered) or '' for every order.
    private function statusesFor($view)
    {
        if ($view === 'todo') {
            return self::TO_DO;
        }
        return in_array($view, self::STATUSES, true) ? [$view] : [];
    }

    public function getAllOrders($view = '', $limit = 0, $offset = 0, $search = '')
    {
        return $this->orderModel->getAllOrders($this->statusesFor((string) $view), $limit, $offset, trim((string) $search));
    }

    public function countAllOrders($view = '', $search = '')
    {
        return $this->orderModel->countAllOrders($this->statusesFor((string) $view), trim((string) $search));
    }

    public function countByStatus()
    {
        return array_map('intval', $this->orderModel->countByStatus());
    }

    // The step before this one, for "Move back" (e.g. out for delivery goes back to printing).
    public static function previousStep($status)
    {
        $i = array_search($status, self::STEPS, true);
        return $i ? self::STEPS[$i - 1] : null;
    }

    public function updateStatus($orderId, $status)
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        // Printing and delivery steps are only for orders Paystack has confirmed as paid.
        if (in_array($status, self::STEPS, true) && !$this->orderModel->hasSuccessfulPayment($orderId)) {
            return false;
        }
        $order = $this->orderModel->getOrder($orderId);
        $reachedBefore = array_key_exists($status, $this->orderModel->getStatusDates($orderId));
        $ok = $this->orderModel->updateStatus($orderId, $status);
        // Email the customer the first time an order reaches a step. Moving an order back
        // and forward again, or saving the same status, sends nothing.
        if ($ok && $order && $order['order_status'] !== $status && !$reachedBefore) {
            require_once __DIR__ . '/OrderMailer.php';
            (new OrderMailer())->sendStatusUpdate($orderId, $status);
        }
        return $ok;
    }

    public function createPayment($orderId, $reference, $amount)
    {
        return $this->orderModel->createPayment($orderId, $reference, $amount);
    }

    public function getPaymentByReference($reference)
    {
        return $this->orderModel->getPaymentByReference($reference);
    }

    public function getPaymentForOrder($orderId)
    {
        return $this->orderModel->getPaymentForOrder($orderId);
    }

    public function markPaid($reference, $channel)
    {
        return $this->orderModel->markPaid($reference, $channel);
    }

    public function markPaymentFailed($reference)
    {
        return $this->orderModel->markPaymentFailed($reference);
    }

    public function getSalesSummary()
    {
        return $this->orderModel->getSalesSummary();
    }

    const REVENUE_RANGES = [
        'today' => 'Today', 'yesterday' => 'Yesterday', 'this_month' => 'This month',
        'last_month' => 'Last month', 'this_year' => 'This year', 'last_year' => 'Last year',
    ];

    // Revenue for a named range or a custom from/to (Y-m-d). Bad custom dates fall back to today.
    public function getRevenueForRange($range, $from = '', $to = '')
    {
        $today = new DateTime('today');
        $valid = fn($d) => ($x = DateTime::createFromFormat('!Y-m-d', (string) $d)) && $x->format('Y-m-d') === $d ? $x : null;
        switch ($range) {
            case 'yesterday':  $start = (clone $today)->modify('-1 day'); $end = clone $start; break;
            case 'this_month': $start = new DateTime('first day of this month'); $end = $today; break;
            case 'last_month': $start = new DateTime('first day of last month'); $end = new DateTime('last day of last month'); break;
            case 'this_year':  $start = new DateTime(date('Y') . '-01-01'); $end = $today; break;
            case 'last_year':  $y = date('Y') - 1; $start = new DateTime("$y-01-01"); $end = new DateTime("$y-12-31"); break;
            case 'custom':
                $start = $valid($from); $end = $valid($to);
                if ($start && $end) {
                    if ($start > $end) [$start, $end] = [$end, $start];
                    break;
                }
                // fall through
            default: $range = 'today'; $start = $today; $end = $today;
        }
        $row = $this->orderModel->getRevenueBetween($start->format('Y-m-d'), $end->format('Y-m-d'));
        return [
            'range' => $range,
            'from' => $start->format('Y-m-d'),
            'to' => $end->format('Y-m-d'),
            'revenue' => (float) $row['revenue'],
            'orders' => (int) $row['orders'],
        ];
    }

    public function getBestSellers($limit = 5)
    {
        return $this->orderModel->getBestSellers($limit);
    }
}
