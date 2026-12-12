<?php
/*
 * What this file does: Order model: SQL for orders, order items, payments, status history and tracking
 *   tokens.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the queries, following my lab's order and payment tables from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/db_class.php";

/**
 * OrderClass (Model)
 * Orders, their line items (orderdetails) and Paystack payments.
 */
class OrderClass extends Database
{
    /**
     * Create an order and its items in one transaction, so a failure
     * never leaves half an order behind. Returns the new order_id.
     */
    // $quote: zone, fee, weekend, note, eta_from, eta_to (from DeliveryController::quote).
    public function createOrder($customerId, array $delivery, array $items, array $quote)
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['unit_price'] * (int) $item['qty'];
        }
        $deliveryFee = (float) $quote['fee'];
        // A discount comes off the cases only, never below zero.
        $discount = min($subtotal, max(0, (float) ($quote['discount'] ?? 0)));
        $total = $subtotal - $discount + $deliveryFee;

        try {
            $this->beginTransaction();

            $invoice = $this->newInvoiceNo();
            $sql = "INSERT INTO finals_orders (customer_id, invoice_no, tracking_token, order_status, delivery_name, delivery_phone,
                                        delivery_address, delivery_city, delivery_zone, weekend_delivery, delivery_note, eta_from, eta_to,
                                        subtotal, discount_code, discount, delivery_fee, total)
                    VALUES (?, ?, ?, 'pending_payment', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $this->execute($sql, [
                $customerId, $invoice, self::newTrackingToken(), $delivery['name'], $delivery['phone'],
                $delivery['address'], $delivery['city'], $quote['zone'], $quote['weekend'], $quote['note'],
                $quote['eta_from'], $quote['eta_to'], $subtotal, $discount ? $quote['discount_code'] : null, $discount, $deliveryFee, $total,
            ]);
            $orderId = (int) $this->getLastInsertId();

            $itemSql = "INSERT INTO finals_orderdetails (order_id, variant_id, design_id, item_name, qty, unit_price)
                        VALUES (?, ?, ?, ?, ?, ?)";
            foreach ($items as $item) {
                $name = $item['item_name'] . ' · ' . $item['model_name'] . ' · ' . $item['case_type'];
                $this->execute($itemSql, [
                    $orderId, $item['variant_id'] ?: null, $item['design_id'] ?: null,
                    $name, (int) $item['qty'], $item['unit_price'],
                ]);
            }

            $this->commit();
            return $orderId;
        } catch (Exception $e) {
            $this->rollBack();
            error_log("createOrder failed: " . $e->getMessage());
            return false;
        }
    }

    // Short, readable, unique invoice number, e.g. CSL-48213907
    private function newInvoiceNo()
    {
        do {
            $invoice = 'CSL-' . random_int(10000000, 99999999);
        } while ($this->fetchOne("SELECT order_id FROM finals_orders WHERE invoice_no = ?", [$invoice]));
        return $invoice;
    }

    // The secret part of a tracking link. Long and random, so links can't be guessed.
    private static function newTrackingToken()
    {
        return bin2hex(random_bytes(16));
    }

    public function getOrderByToken($token)
    {
        return $this->fetchOne("SELECT * FROM finals_orders WHERE tracking_token = ?", [$token]);
    }

    // Orders from before tracking have no token yet. Returns the order's token, making one if needed.
    public function ensureTrackingToken($orderId)
    {
        $this->execute("UPDATE finals_orders SET tracking_token = ? WHERE order_id = ? AND tracking_token IS NULL", [self::newTrackingToken(), $orderId]);
        $row = $this->fetchOne("SELECT tracking_token FROM finals_orders WHERE order_id = ?", [$orderId]);
        return $row['tracking_token'] ?? null;
    }

    // The latest date the order reached each status, as ['printing' => '2026-11-06 10:00:00', ...]
    public function getStatusDates($orderId)
    {
        $rows = $this->fetchAll("SELECT status, MAX(changed_at) AS changed_at FROM finals_order_status_history WHERE order_id = ? GROUP BY status", [$orderId]);
        return array_column($rows, 'changed_at', 'status');
    }

    public function getOrder($orderId)
    {
        $sql = "SELECT o.*, c.customer_name, c.customer_email
                FROM finals_orders o JOIN finals_customer c ON c.customer_id = o.customer_id
                WHERE o.order_id = ?";
        return $this->fetchOne($sql, [$orderId]);
    }

    public function getOrderItems($orderId)
    {
        $sql = "SELECT od.*, v.product_id, p.product_image, d.design_image, d.source_image, d.status AS design_status
                FROM finals_orderdetails od
                LEFT JOIN finals_product_variants v ON v.variant_id = od.variant_id
                LEFT JOIN finals_products p ON p.product_id = v.product_id
                LEFT JOIN finals_custom_designs d ON d.design_id = od.design_id
                WHERE od.order_id = ?";
        return $this->fetchAll($sql, [$orderId]);
    }

    public function getOrdersByCustomer($customerId)
    {
        $sql = "SELECT o.*, (SELECT COALESCE(SUM(qty), 0) FROM finals_orderdetails WHERE order_id = o.order_id) AS item_count
                FROM finals_orders o WHERE o.customer_id = ? ORDER BY o.order_date DESC";
        return $this->fetchAll($sql, [$customerId]);
    }

    // WHERE clause for the admin order list: a set of statuses and/or a search
    // on order number, customer name or phone.
    private function orderFilter(array $statuses, $search)
    {
        $where = [];
        $params = [];
        if ($statuses) {
            $where[] = 'o.order_status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
            $params = $statuses;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(o.invoice_no LIKE ? OR c.customer_name LIKE ? OR o.delivery_phone LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function countAllOrders(array $statuses = [], $search = '')
    {
        [$where, $params] = $this->orderFilter($statuses, $search);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM finals_orders o JOIN finals_customer c ON c.customer_id = o.customer_id" . $where, $params);
        return (int) ($row['total'] ?? 0);
    }

    // How many orders have each status, e.g. ['paid' => 3, 'printing' => 1].
    public function countByStatus()
    {
        return array_column($this->fetchAll("SELECT order_status, COUNT(*) AS n FROM finals_orders GROUP BY order_status"), 'n', 'order_status');
    }

    public function getAllOrders(array $statuses = [], $limit = 0, $offset = 0, $search = '')
    {
        [$where, $params] = $this->orderFilter($statuses, $search);
        $sql = "SELECT o.*, c.customer_name, c.customer_email,
                       (SELECT COALESCE(SUM(qty), 0) FROM finals_orderdetails WHERE order_id = o.order_id) AS item_count,
                       (SELECT p.status FROM finals_payments p WHERE p.order_id = o.order_id ORDER BY p.pay_id DESC LIMIT 1) AS payment_status
                FROM finals_orders o JOIN finals_customer c ON c.customer_id = o.customer_id" . $where . "
                ORDER BY o.order_date DESC, o.order_id DESC";
        if ($limit) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }
        return $this->fetchAll($sql, $params);
    }

    public function updateStatus($orderId, $status)
    {
        try {
            $this->beginTransaction();
            // Saving the status an order already has isn't a change, so it adds no history.
            $changed = $this->executeCount("UPDATE finals_orders SET order_status = ? WHERE order_id = ? AND order_status <> ?", [$status, $orderId, $status]);
            if ($changed === 1) {
                $this->execute("INSERT INTO finals_order_status_history (order_id, status) VALUES (?, ?)", [$orderId, $status]);
            }
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollBack();
            error_log("updateStatus failed: " . $e->getMessage());
            return false;
        }
    }

    // ---------- Payments ----------
    public function createPayment($orderId, $reference, $amount)
    {
        return $this->execute("INSERT INTO finals_payments (order_id, reference, amount) VALUES (?, ?, ?)", [$orderId, $reference, $amount]);
    }

    public function getPaymentByReference($reference)
    {
        return $this->fetchOne("SELECT * FROM finals_payments WHERE reference = ?", [$reference]);
    }

    public function hasSuccessfulPayment($orderId)
    {
        return (bool) $this->fetchOne("SELECT 1 FROM finals_payments WHERE order_id = ? AND status = 'success' LIMIT 1", [$orderId]);
    }

    public function getPaymentForOrder($orderId)
    {
        return $this->fetchOne("SELECT * FROM finals_payments WHERE order_id = ? ORDER BY pay_id DESC LIMIT 1", [$orderId]);
    }

    /**
     * Mark a payment successful and its order paid. Returns true only the
     * first time, so the callback and the webhook can both call this without
     * double-processing an order.
     */
    public function markPaid($reference, $channel)
    {
        try {
            $this->beginTransaction();
            $changed = $this->executeCount(
                "UPDATE finals_payments SET status = 'success', channel = ?, paid_at = NOW() WHERE reference = ? AND status <> 'success'",
                [$channel, $reference]
            );
            if ($changed === 1) {
                $moved = $this->executeCount(
                    "UPDATE finals_orders o JOIN finals_payments p ON p.order_id = o.order_id
                     SET o.order_status = 'paid' WHERE p.reference = ? AND o.order_status = 'pending_payment'",
                    [$reference]
                );
                if ($moved === 1) {
                    $this->execute(
                        "INSERT INTO finals_order_status_history (order_id, status) SELECT order_id, 'paid' FROM finals_payments WHERE reference = ?",
                        [$reference]
                    );
                    // A discount code counts as used once its order is paid. Never let this block a payment.
                    try {
                        $this->execute(
                            "UPDATE finals_discount_codes d
                             JOIN finals_orders o ON o.discount_code = d.code
                             JOIN finals_payments p ON p.order_id = o.order_id
                             SET d.used_count = d.used_count + 1 WHERE p.reference = ?",
                            [$reference]
                        );
                    } catch (Exception $e) {
                        error_log("Discount use count failed: " . $e->getMessage());
                    }
                }
            }
            $this->commit();
            return $changed === 1;
        } catch (Exception $e) {
            $this->rollBack();
            error_log("markPaid failed: " . $e->getMessage());
            return false;
        }
    }

    public function markPaymentFailed($reference)
    {
        return $this->execute("UPDATE finals_payments SET status = 'failed' WHERE reference = ? AND status = 'pending'", [$reference]);
    }

    // ---------- Admin dashboard numbers ----------
    public function getSalesSummary()
    {
        $sql = "SELECT
                  COALESCE(SUM(CASE WHEN order_status NOT IN ('pending_payment','cancelled') THEN total END), 0) AS revenue,
                  COALESCE(SUM(CASE WHEN order_status NOT IN ('pending_payment','cancelled') AND DATE(order_date) = CURDATE() THEN total END), 0) AS revenue_today,
                  SUM(order_status NOT IN ('pending_payment','cancelled')) AS paid_orders,
                  SUM(order_status IN ('paid','printing')) AS to_fulfil
                FROM finals_orders";
        return $this->fetchOne($sql);
    }

    // Paid revenue between two dates, both days included.
    public function getRevenueBetween($from, $to)
    {
        $sql = "SELECT COALESCE(SUM(total), 0) AS revenue, COUNT(*) AS orders
                FROM finals_orders
                WHERE order_status NOT IN ('pending_payment','cancelled')
                  AND order_date >= ? AND order_date < DATE_ADD(?, INTERVAL 1 DAY)";
        return $this->fetchOne($sql, [$from, $to]);
    }

    public function getBestSellers($limit = 5)
    {
        $sql = "SELECT p.product_title, SUM(od.qty) AS sold
                FROM finals_orderdetails od
                JOIN finals_orders o ON o.order_id = od.order_id AND o.order_status NOT IN ('pending_payment','cancelled')
                JOIN finals_product_variants v ON v.variant_id = od.variant_id
                JOIN finals_products p ON p.product_id = v.product_id
                GROUP BY p.product_id ORDER BY sold DESC LIMIT " . (int) $limit;
        return $this->fetchAll($sql);
    }
}
