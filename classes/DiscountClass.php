<?php
/*
 * What this file does: Discount code model (SQL).
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the queries from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/db_class.php";

/**
 * DiscountClass (Model)
 * Discount codes customers enter at checkout.
 */
class DiscountClass extends Database
{
    public function getByCode($code)
    {
        return $this->fetchOne("SELECT * FROM finals_discount_codes WHERE code = ?", [$code]);
    }

    public function getAll()
    {
        $sql = "SELECT d.*,
                       (SELECT COALESCE(SUM(o.discount), 0) FROM finals_orders o
                        WHERE o.discount_code = d.code AND o.order_status NOT IN ('pending_payment','cancelled')) AS given
                FROM finals_discount_codes d ORDER BY d.is_active DESC, d.created_at DESC";
        return $this->fetchAll($sql);
    }

    public function add(array $d)
    {
        $sql = "INSERT INTO finals_discount_codes (code, kind, value, min_subtotal, starts_on, ends_on, max_uses)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        return $this->execute($sql, [$d['code'], $d['kind'], $d['value'], $d['min_subtotal'], $d['starts_on'], $d['ends_on'], $d['max_uses']]);
    }

    public function setActive($id, $active)
    {
        return $this->execute("UPDATE finals_discount_codes SET is_active = ? WHERE code_id = ?", [$active ? 1 : 0, $id]);
    }
}
