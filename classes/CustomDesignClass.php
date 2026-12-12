<?php
/*
 * What this file does: Custom design model (SQL).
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
 * CustomDesignClass (Model)
 * Designs made in the custom case studio. Every design waits for the
 * Casely team's approval before it is printed.
 */
class CustomDesignClass extends Database
{
    public function createDesign($cartKey, $customerId, $modelId, $caseType, $designImage, $sourceImage, $text, $settingsJson, $price)
    {
        $sql = "INSERT INTO finals_custom_designs
                (cart_key, customer_id, model_id, case_type, design_image, source_image, design_text, settings, price, consent_given)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
        $ok = $this->execute($sql, [$cartKey, $customerId, $modelId, $caseType, $designImage, $sourceImage, $text, $settingsJson, $price]);
        return $ok ? (int) $this->getLastInsertId() : false;
    }

    // A customer's past designs, newest first. "ordered" means it reached a paid order.
    public function getDesignsByCustomer($customerId, $limit = 50)
    {
        $sql = "SELECT d.design_id, d.case_type, d.design_text, d.price, d.status, d.created_at, m.model_name,
                       EXISTS (SELECT 1 FROM finals_orderdetails od JOIN finals_orders o ON o.order_id = od.order_id
                               WHERE od.design_id = d.design_id AND o.order_status NOT IN ('pending_payment', 'cancelled')) AS ordered
                FROM finals_custom_designs d
                JOIN finals_phone_models m ON m.model_id = d.model_id
                WHERE d.customer_id = ?
                ORDER BY d.created_at DESC, d.design_id DESC LIMIT " . (int) $limit;
        return $this->fetchAll($sql, [$customerId]);
    }

    // Adds one more original photo to a design (collages have several).
    public function addSourceImage($designId, $filename)
    {
        return $this->execute("UPDATE finals_custom_designs SET source_image = CONCAT_WS(',', NULLIF(source_image, ''), ?) WHERE design_id = ?", [$filename, $designId]);
    }

    // Seconds since the design was saved, measured by the database's own clock.
    public function secondsSinceCreated($designId)
    {
        $row = $this->fetchOne("SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM finals_custom_designs WHERE design_id = ?", [$designId]);
        return $row ? (int) $row['age'] : PHP_INT_MAX;
    }

    public function getDesign($designId)
    {
        $sql = "SELECT d.*, m.model_name, b.brand_name, c.customer_name, c.customer_email
                FROM finals_custom_designs d
                JOIN finals_phone_models m ON m.model_id = d.model_id
                JOIN finals_phone_brands b ON b.brand_id = m.brand_id
                LEFT JOIN finals_customer c ON c.customer_id = d.customer_id
                WHERE d.design_id = ?";
        return $this->fetchOne($sql, [$designId]);
    }

    /**
     * Designs for the admin approval queue. Only designs that are part of a
     * paid order are worth reviewing, so those come with their invoice number.
     */
    public function getDesignsForReview($status = 'pending')
    {
        $sql = "SELECT d.*, m.model_name, c.customer_name, c.customer_email, c.customer_contact,
                       o.invoice_no, o.order_id, o.order_status, o.delivery_phone
                FROM finals_custom_designs d
                JOIN finals_phone_models m ON m.model_id = d.model_id
                LEFT JOIN finals_customer c ON c.customer_id = d.customer_id
                JOIN finals_orderdetails od ON od.design_id = d.design_id
                JOIN finals_orders o ON o.order_id = od.order_id AND o.order_status <> 'pending_payment'
                WHERE d.status = ?
                ORDER BY d.created_at ASC";
        return $this->fetchAll($sql, [$status]);
    }

    public function countPendingPaid()
    {
        $sql = "SELECT COUNT(DISTINCT d.design_id) AS n FROM finals_custom_designs d
                JOIN finals_orderdetails od ON od.design_id = d.design_id
                JOIN finals_orders o ON o.order_id = od.order_id AND o.order_status <> 'pending_payment'
                WHERE d.status = 'pending'";
        $row = $this->fetchOne($sql);
        return (int) $row['n'];
    }

    public function setStatus($designId, $status, $note = null)
    {
        return $this->execute("UPDATE finals_custom_designs SET status = ?, review_note = ? WHERE design_id = ?", [$status, $note, $designId]);
    }

    // The paid order a design belongs to (for emails about it).
    public function getOrderIdForDesign($designId)
    {
        $row = $this->fetchOne("SELECT o.order_id FROM finals_orderdetails od
                                JOIN finals_orders o ON o.order_id = od.order_id AND o.order_status <> 'pending_payment'
                                WHERE od.design_id = ? ORDER BY o.order_id DESC LIMIT 1", [$designId]);
        return $row ? (int) $row['order_id'] : 0;
    }

    // After a rejection: waiting (for the customer), refund_due, refunded or replaced.
    public function setFollowUp($designId, $state)
    {
        return $this->execute("UPDATE finals_custom_designs SET follow_up = ? WHERE design_id = ? AND status = 'rejected'", [$state, $designId]);
    }

    // The customer's new design, uploaded by the team: it replaces the print file and is approved.
    public function replaceImage($designId, $filename)
    {
        return $this->execute("UPDATE finals_custom_designs SET design_image = ?, status = 'approved', follow_up = 'replaced'
                               WHERE design_id = ? AND status = 'rejected'", [$filename, $designId]);
    }

    // Rejected designs from paid orders that still need the team to do something.
    public function countFollowUps()
    {
        $sql = "SELECT COUNT(DISTINCT d.design_id) AS n FROM finals_custom_designs d
                JOIN finals_orderdetails od ON od.design_id = d.design_id
                JOIN finals_orders o ON o.order_id = od.order_id AND o.order_status <> 'pending_payment'
                WHERE d.status = 'rejected' AND (d.follow_up IS NULL OR d.follow_up IN ('waiting', 'refund_due'))";
        $row = $this->fetchOne($sql);
        return (int) $row['n'];
    }
}
