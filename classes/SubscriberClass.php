<?php
/*
 * What this file does: Email list model (SQL).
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
 * SubscriberClass (Model)
 * People who signed up to Casely's email list.
 */
class SubscriberClass extends Database
{
    // Signing up again re-subscribes someone who had been removed.
    public function subscribe($email, $customerId)
    {
        $sql = "INSERT INTO finals_email_subscribers (email, customer_id) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE status = 'subscribed', customer_id = COALESCE(customer_id, VALUES(customer_id))";
        return $this->execute($sql, [$email, $customerId]);
    }

    public function getSubscribed($limit = null, $offset = 0)
    {
        $sql = "SELECT subscriber_id, email, created_at FROM finals_email_subscribers
                WHERE status = 'subscribed' ORDER BY created_at DESC, subscriber_id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }
        return $this->fetchAll($sql);
    }

    public function isSubscribed($email)
    {
        return (bool) $this->fetchOne("SELECT 1 FROM finals_email_subscribers WHERE email = ? AND status = 'subscribed'", [$email]);
    }

    public function countSubscribed()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM finals_email_subscribers WHERE status = 'subscribed'");
        return (int) ($row['total'] ?? 0);
    }

    // A customer turning off emails from their account page.
    public function unsubscribeEmail($email)
    {
        return $this->execute("UPDATE finals_email_subscribers SET status = 'unsubscribed' WHERE email = ?", [$email]);
    }

    public function unsubscribe($subscriberId)
    {
        return $this->executeCount("UPDATE finals_email_subscribers SET status = 'unsubscribed' WHERE subscriber_id = ? AND status = 'subscribed'", [$subscriberId]) > 0;
    }
}
