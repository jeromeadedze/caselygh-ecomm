<?php

require_once __DIR__ . "/../core/db_class.php";

/**
 * CollabClass (Model)
 * "Let's collab" requests sent from the Community page, read by the Casely team.
 */
class CollabClass extends Database
{
    public function addRequest($customerId, $name, $instagram, $contact, $idea)
    {
        $sql = "INSERT INTO collab_requests (customer_id, name, instagram, contact, idea) VALUES (?, ?, ?, ?, ?)";
        return $this->execute($sql, [$customerId, $name, $instagram, $contact, $idea]);
    }

    public function getByStatus($status)
    {
        $order = $status === 'new' ? 'ASC' : 'DESC';
        return $this->fetchAll("SELECT * FROM collab_requests WHERE status = ? ORDER BY created_at $order, request_id $order", [$status]);
    }

    public function countNew()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM collab_requests WHERE status = 'new'");
        return (int) ($row['total'] ?? 0);
    }

    public function setStatus($requestId, $status)
    {
        return $this->executeCount("UPDATE collab_requests SET status = ? WHERE request_id = ?", [$status, $requestId]) > 0;
    }
}
