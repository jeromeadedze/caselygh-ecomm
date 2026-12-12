<?php
/*
 * What this file does: Discount code rules: valid dates, uses, and the saving (never off delivery).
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

require_once __DIR__ . "/../classes/DiscountClass.php";

/**
 * DiscountController
 * Checks a discount code against a cart and works out the saving. Codes take a
 * percentage or a fixed amount off the cases, never off delivery.
 */
class DiscountController
{
    private $model;

    public function __construct()
    {
        $this->model = new DiscountClass();
    }

    // Codes are stored and compared in capitals without spaces, so "summer 10" and "SUMMER10" match.
    public static function clean($code)
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $code));
    }

    // "10% off" or "GHS 20 off".
    public static function label(array $d)
    {
        return ($d['kind'] === 'percent' ? rtrim(rtrim(number_format($d['value'], 2), '0'), '.') . '%' : ghs($d['value'])) . ' off';
    }

    /**
     * Returns ['success' => true, 'code' => ..., 'discount' => float, 'label' => ...]
     * or ['success' => false, 'error' => ...] with a message the customer can act on.
     */
    public function apply($code, $subtotal)
    {
        $code = self::clean($code);
        if ($code === '') {
            return ['success' => false, 'error' => 'Enter a discount code.'];
        }
        try {
            $d = $this->model->getByCode($code);
        } catch (Exception $e) {
            error_log('Casely discounts: ' . $e->getMessage());
            $d = null;
        }
        $today = date('Y-m-d');
        if (!$d || !$d['is_active'] || ($d['starts_on'] && $today < $d['starts_on'])) {
            return ['success' => false, 'error' => "“{$code}” isn't a working code. Check the spelling, or remove it to pay full price."];
        }
        if ($d['ends_on'] && $today > $d['ends_on']) {
            return ['success' => false, 'error' => "“{$code}” ended on " . date('j M Y', strtotime($d['ends_on'])) . '. Remove it to continue.'];
        }
        if ($d['max_uses'] !== null && (int) $d['used_count'] >= (int) $d['max_uses']) {
            return ['success' => false, 'error' => "“{$code}” has been used up. Remove it to continue."];
        }
        if ($d['min_subtotal'] !== null && $subtotal < (float) $d['min_subtotal']) {
            return ['success' => false, 'error' => "“{$code}” works on orders of " . ghs($d['min_subtotal']) . ' or more. Add ' . ghs($d['min_subtotal'] - $subtotal) . ' more, or remove the code.'];
        }
        $discount = $d['kind'] === 'percent' ? $subtotal * (float) $d['value'] / 100 : (float) $d['value'];
        $discount = round(min($subtotal, $discount), 2);
        return ['success' => true, 'code' => $code, 'discount' => $discount, 'label' => self::label($d)];
    }

    public function getAll()
    {
        return $this->model->getAll();
    }

    public function setActive($id, $active)
    {
        return $this->model->setActive((int) $id, $active);
    }

    // Admin: create a code. Returns ['success' => bool, 'error' => ...].
    public function add(array $in)
    {
        $code = self::clean($in['code'] ?? '');
        $kind = ($in['kind'] ?? '') === 'amount' ? 'amount' : 'percent';
        $value = $in['value'] ?? '';
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            return ['success' => false, 'error' => 'Codes are 3 to 30 letters or numbers, like SUMMER10.'];
        }
        if (!is_numeric($value) || $value <= 0 || ($kind === 'percent' && $value > 100) || $value > 10000) {
            return ['success' => false, 'error' => $kind === 'percent' ? 'Enter a percentage from 1 to 100.' : 'Enter an amount from 1 to 10,000.'];
        }
        $opt = fn($k) => trim($in[$k] ?? '') === '' ? null : trim($in[$k]);
        $min = $opt('min_subtotal');
        $uses = $opt('max_uses');
        $starts = $opt('starts_on');
        $ends = $opt('ends_on');
        $isDate = fn($v) => $v === null || (($x = DateTime::createFromFormat('!Y-m-d', $v)) && $x->format('Y-m-d') === $v);
        if (($min !== null && (!is_numeric($min) || $min < 0)) || ($uses !== null && (!ctype_digit($uses) || (int) $uses < 1))) {
            return ['success' => false, 'error' => 'Minimum order and number of uses must be whole positive numbers, or left empty.'];
        }
        if (!$isDate($starts) || !$isDate($ends) || ($starts && $ends && $ends < $starts)) {
            return ['success' => false, 'error' => 'Check the dates. The end date can’t be before the start date.'];
        }
        try {
            if ($this->model->getByCode($code)) {
                return ['success' => false, 'error' => "$code already exists. Choose another code."];
            }
            $this->model->add([
                'code' => $code, 'kind' => $kind, 'value' => round((float) $value, 2),
                'min_subtotal' => $min === null ? null : round((float) $min, 2),
                'starts_on' => $starts, 'ends_on' => $ends, 'max_uses' => $uses === null ? null : (int) $uses,
            ]);
        } catch (Exception $e) {
            error_log('Casely discounts: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Unable to save the code. Try again.'];
        }
        return ['success' => true, 'code' => $code];
    }
}
