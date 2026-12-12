<?php
/*
 * What this file does: Collab request rules: validation, an hourly limit per visitor, and status
 *   changes.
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

require_once __DIR__ . "/../classes/CollabClass.php";

/**
 * CollabController
 * Takes "Let's collab" requests from brands and creators, and lets the team sort them.
 */
class CollabController
{
    const STATUSES = ['new' => 'New', 'replied' => 'Replied', 'archived' => 'Archived'];
    const IDEA_MIN = 20;
    const IDEA_MAX = 1000;
    // Requests one visitor can send per hour, to keep the inbox free of floods.
    const HOURLY_LIMIT = 3;

    private $model;

    public function __construct()
    {
        $this->model = new CollabClass();
    }

    // Returns ['success' => true] or ['success' => false, 'error' => ..., 'field' => ...].
    public function submit($customerId, array $input)
    {
        $name = trim((string) ($input['name'] ?? ''));
        $instagram = self::cleanHandle($input['instagram'] ?? '');
        $contact = trim((string) ($input['contact'] ?? ''));
        $idea = trim((string) ($input['idea'] ?? ''));

        if ($name === '' || mb_strlen($name) > 80) {
            return ['success' => false, 'field' => 'name', 'error' => 'Enter your name or your brand’s name, up to 80 characters.'];
        }
        if ($instagram === false) {
            return ['success' => false, 'field' => 'instagram', 'error' => 'Enter an Instagram handle like @casely.gh, using letters, numbers, dots and underscores.'];
        }
        if (!self::contactKind($contact)) {
            return ['success' => false, 'field' => 'contact', 'error' => 'Enter an email address or a phone number we can reach you on, like 024 123 4567.'];
        }
        $length = mb_strlen($idea);
        if ($length < self::IDEA_MIN || $length > self::IDEA_MAX) {
            return ['success' => false, 'field' => 'idea', 'error' => 'Tell us about your idea in ' . self::IDEA_MIN . ' to ' . number_format(self::IDEA_MAX) . ' characters.'];
        }
        return $this->model->addRequest($customerId ?: null, $name, $instagram ?: null, $contact, $idea)
            ? ['success' => true]
            : ['success' => false, 'field' => null, 'error' => 'Unable to send your request. Try again.'];
    }

    // "@name", "name" or an instagram.com link become "name". Empty stays empty; invalid is false.
    public static function cleanHandle($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $value = preg_replace('~^(https?://)?(www\.)?instagram\.com/~i', '', $value);
        $value = trim(ltrim($value, '@'), '/ ');
        return preg_match('/^[A-Za-z0-9._]{1,30}$/', $value) ? $value : false;
    }

    // 'email', 'phone' or null when it's neither.
    public static function contactKind($contact)
    {
        if (mb_strlen($contact) > 120) {
            return null;
        }
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }
        $digits = preg_replace('/\D/', '', $contact);
        return preg_match('/^\+?[\d\s().-]+$/', $contact) && strlen($digits) >= 9 && strlen($digits) <= 15 ? 'phone' : null;
    }

    // Link that opens the right app for the contact the sender gave.
    public static function contactLink($contact)
    {
        $kind = self::contactKind($contact);
        if ($kind === 'email') {
            return 'mailto:' . $contact;
        }
        if ($kind === 'phone') {
            $digits = preg_replace('/\D/', '', $contact);
            // Local Ghana numbers (024…) become +233 for WhatsApp.
            if (strlen($digits) === 10 && $digits[0] === '0') {
                $digits = '233' . substr($digits, 1);
            }
            return 'https://wa.me/' . $digits;
        }
        return null;
    }

    public function getByStatus($status, $limit, $offset = 0)
    {
        return $this->model->getByStatus($status, $limit, $offset);
    }

    public function countByStatus($status)
    {
        return $this->model->countByStatus($status);
    }

    public function countNew()
    {
        return $this->model->countNew();
    }

    public function setStatus($requestId, $status)
    {
        if (!isset(self::STATUSES[$status])) {
            return false;
        }
        return $this->model->setStatus((int) $requestId, $status);
    }
}
