<?php
/*
 * What this file does: Delivery area model (SQL).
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
 * DeliveryClass (Model)
 * Delivery areas (Accra, Kumasi…) with their price, weekend price and delivery days.
 */
class DeliveryClass extends Database
{
    public function getOptions($activeOnly = true)
    {
        $where = $activeOnly ? 'WHERE is_active = 1' : '';
        return $this->fetchAll("SELECT * FROM finals_delivery_options $where ORDER BY sort_order, option_id");
    }

    public function getOption($id)
    {
        return $this->fetchOne("SELECT * FROM finals_delivery_options WHERE option_id = ?", [$id]);
    }

    public function saveOption($id, array $o)
    {
        $params = [$o['option_name'], $o['fee'], $o['weekend_fee'], $o['days_min'], $o['days_max'], $o['transit_note'], $o['is_active']];
        if ($id) {
            $sql = "UPDATE finals_delivery_options SET option_name = ?, fee = ?, weekend_fee = ?, days_min = ?, days_max = ?,
                    transit_note = ?, is_active = ? WHERE option_id = ?";
            return $this->execute($sql, array_merge($params, [$id]));
        }
        $sql = "INSERT INTO finals_delivery_options (option_name, fee, weekend_fee, days_min, days_max, transit_note, is_active, sort_order)
                SELECT ?, ?, ?, ?, ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM finals_delivery_options";
        return $this->execute($sql, $params);
    }
}
