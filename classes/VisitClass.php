<?php
/*
 * What this file does: Site visit model (SQL); stores a one-way hash, not the IP.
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
 * VisitClass (Model)
 * Counts shop visits: one row per visitor per day, with how many pages they opened.
 * A visitor is a one-way hash of their IP address and browser for that day only,
 * so no cookie is set and nobody can be followed from one day to the next.
 */
class VisitClass extends Database
{
    public function record($day, $visitorHash)
    {
        $sql = "INSERT INTO finals_site_visits (visit_date, visitor_hash) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE page_views = page_views + 1";
        return $this->execute($sql, [$day, $visitorHash]);
    }

    public function getTotals($from, $to)
    {
        $sql = "SELECT COUNT(*) AS visitors, COALESCE(SUM(page_views), 0) AS views
                FROM finals_site_visits WHERE visit_date BETWEEN ? AND ?";
        return $this->fetchOne($sql, [$from, $to]);
    }

    public function getByDay($from, $to)
    {
        $sql = "SELECT visit_date, COUNT(*) AS visitors FROM finals_site_visits
                WHERE visit_date BETWEEN ? AND ? GROUP BY visit_date";
        return $this->fetchAll($sql, [$from, $to]);
    }
}
