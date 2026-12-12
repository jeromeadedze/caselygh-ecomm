<?php
/*
 * What this file does: Counts shop visits (skipping bots) for the dashboard.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the rules from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../classes/VisitClass.php";

/**
 * VisitController
 * Records shop visits and reports them on the admin dashboard.
 */
class VisitController
{
    // Search engines, link previews and uptime checkers are not visitors.
    const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|monitor|headless|lighthouse/i';

    private $model;

    public function __construct()
    {
        $this->model = new VisitClass();
    }

    // Called on every shop page. Never breaks the page: if the table is missing it just logs.
    public function recordVisit()
    {
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || $agent === '' || preg_match(self::BOT_PATTERN, $agent) || is_admin()) {
            return;
        }
        $day = date('Y-m-d');
        $hash = hash('sha256', $day . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $agent . '|' . DB_NAME);
        try {
            $this->model->record($day, $hash);
        } catch (Exception $e) {
            error_log('Casely visits: ' . $e->getMessage());
        }
    }

    // Visitors and page views from $from to $to (Y-m-d, both included), plus visitors per day.
    public function getVisits($from, $to)
    {
        try {
            $totals = $this->model->getTotals($from, $to);
            $byDay = array_column($this->model->getByDay($from, $to), 'visitors', 'visit_date');
        } catch (Exception $e) {
            error_log('Casely visits: ' . $e->getMessage());
            return ['ready' => false, 'visitors' => 0, 'views' => 0, 'days' => []];
        }
        $days = [];
        $end = new DateTime($to);
        for ($d = new DateTime($from); $d <= $end && count($days) < 400; $d->modify('+1 day')) {
            $key = $d->format('Y-m-d');
            $days[$key] = (int) ($byDay[$key] ?? 0);
        }
        return ['ready' => true, 'visitors' => (int) $totals['visitors'], 'views' => (int) $totals['views'], 'days' => $days];
    }
}
