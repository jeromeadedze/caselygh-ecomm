<?php
/*
 * What this file does: Collab request model (SQL).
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
 * CollabClass (Model)
 * "Let's collab" requests sent from the Community page, read by the Casely team.
 */
class CollabClass extends Database
{
    public function addRequest($customerId, $name, $instagram, $contact, $idea)
    {
        $sql = "INSERT INTO finals_collab_requests (customer_id, name, instagram, contact, idea) VALUES (?, ?, ?, ?, ?)";
        return $this->execute($sql, [$customerId, $name, $instagram, $contact, $idea]);
    }

    public function getByStatus($status, $limit, $offset = 0)
    {
        $order = $status === 'new' ? 'ASC' : 'DESC';
        $sql = "SELECT * FROM finals_collab_requests WHERE status = ? ORDER BY created_at $order, request_id $order
                LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        return $this->fetchAll($sql, [$status]);
    }

    public function countByStatus($status)
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM finals_collab_requests WHERE status = ?", [$status]);
        return (int) ($row['total'] ?? 0);
    }

    public function countNew()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM finals_collab_requests WHERE status = 'new'");
        return (int) ($row['total'] ?? 0);
    }

    public function setStatus($requestId, $status)
    {
        return $this->executeCount("UPDATE finals_collab_requests SET status = ? WHERE request_id = ?", [$status, $requestId]) > 0;
    }
}
