<?php
/*
 * What this file does: Delivery areas and prices, weekend fee, and the arrival estimate.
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

require_once __DIR__ . "/../classes/DeliveryClass.php";

/**
 * DeliveryController
 * Delivery areas and prices (edited in Admin > Delivery), and the arrival estimate for an order.
 */
class DeliveryController
{
    private $model;

    public function __construct()
    {
        $this->model = new DeliveryClass();
    }

    // If the delivery table is missing (database update not run yet), pages still load with no areas.
    public function getOptions($activeOnly = true)
    {
        try {
            return $this->model->getOptions($activeOnly);
        } catch (Exception $e) {
            error_log('Casely delivery: ' . $e->getMessage());
            return [];
        }
    }

    // Cheapest active delivery price, for "Delivery from GHS 30" before checkout.
    public function cheapestFee()
    {
        $fees = array_column($this->getOptions(), 'fee');
        return $fees ? (float) min($fees) : (float) DELIVERY_FEE;
    }

    /**
     * Arrival window: $min to $max delivery days, counted from tomorrow.
     * Without weekend delivery, Saturdays and Sundays are not counted.
     * Returns [DateTime from, DateTime to].
     */
    public static function arrivalWindow($min, $max, $weekend, $start = 'today')
    {
        $day = new DateTime($start);
        $count = 0;
        $from = null;
        while ($count < max(1, (int) $max)) {
            $day->modify('+1 day');
            if (!$weekend && (int) $day->format('N') >= 6) {
                continue;
            }
            $count++;
            if ($count === max(1, (int) $min)) {
                $from = clone $day;
            }
        }
        return [$from ?? clone $day, $day];
    }

    // "Thu 4 Dec" or "Thu 4 – Mon 8 Dec".
    public static function formatWindow($from, $to)
    {
        $from = $from instanceof DateTime ? $from : new DateTime($from);
        $to = $to instanceof DateTime ? $to : new DateTime($to);
        if ($from->format('Y-m-d') === $to->format('Y-m-d')) {
            return $from->format('D j M');
        }
        return $from->format($from->format('M') === $to->format('M') ? 'D j' : 'D j M') . ' – ' . $to->format('D j M');
    }

    /**
     * The price and arrival window for a chosen area, checked against the database.
     * Returns ['success' => true, 'quote' => [...]] or ['success' => false, 'error' => ...].
     */
    public function quote($optionId, $weekend)
    {
        try {
            $o = $this->model->getOption((int) $optionId);
        } catch (Exception $e) {
            error_log('Casely delivery: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Checkout is being updated. Try again in a few minutes.'];
        }
        if (!$o || !$o['is_active']) {
            return ['success' => false, 'error' => 'Choose where we should deliver your order.'];
        }
        $weekend = $weekend && $o['weekend_fee'] !== null;
        [$from, $to] = self::arrivalWindow($o['days_min'], $o['days_max'], $weekend);
        return ['success' => true, 'quote' => [
            'zone' => $o['option_name'],
            'fee' => (float) $o['fee'] + ($weekend ? (float) $o['weekend_fee'] : 0),
            'weekend' => $weekend ? 1 : 0,
            'note' => $o['transit_note'] ?: null,
            'eta_from' => $from->format('Y-m-d'),
            'eta_to' => $to->format('Y-m-d'),
        ]];
    }

    // Admin: save (or add, when $id is 0) a delivery area.
    public function saveOption($id, array $input)
    {
        $name = trim($input['option_name'] ?? '');
        $fee = $input['fee'] ?? '';
        $weekendFee = trim($input['weekend_fee'] ?? '');
        $min = (int) ($input['days_min'] ?? 0);
        $max = (int) ($input['days_max'] ?? 0);
        if ($name === '' || mb_strlen($name) > 60) {
            return ['success' => false, 'error' => 'Give the area a name of up to 60 characters.'];
        }
        if (!is_numeric($fee) || $fee < 0 || $fee > 10000 || ($weekendFee !== '' && (!is_numeric($weekendFee) || $weekendFee < 0 || $weekendFee > 10000))) {
            return ['success' => false, 'error' => 'Prices must be numbers from 0 to 10,000.'];
        }
        if ($min < 1 || $max < $min || $max > 30) {
            return ['success' => false, 'error' => 'Delivery days must be from 1 to 30, with the first number no bigger than the second.'];
        }
        $note = trim($input['transit_note'] ?? '');
        $ok = $this->model->saveOption((int) $id, [
            'option_name' => $name,
            'fee' => round((float) $fee, 2),
            'weekend_fee' => $weekendFee === '' ? null : round((float) $weekendFee, 2),
            'days_min' => $min,
            'days_max' => $max,
            'transit_note' => $note === '' ? null : mb_substr($note, 0, 255),
            'is_active' => empty($input['is_active']) ? 0 : 1,
        ]);
        return $ok !== false ? ['success' => true] : ['success' => false, 'error' => 'Unable to save. Try again.'];
    }
}
