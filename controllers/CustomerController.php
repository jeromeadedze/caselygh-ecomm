<?php
/*
 * What this file does: Registration and login rules (validation, bcrypt password check); CustomerClass
 *   does the SQL.
 *
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - The pass-through methods for the admin Customers page.
 * - Guest checkout: guestCheckout(), and letting a past guest register with the same email.
 * - Password reset: signed reset links that expire after an hour and stop working once used.
 * - Account settings: changing name, phone, town, email and password from My account.
 *
 * Independently developed:
 * - My lab work: register, login and the customer lookups.
 * - Reviewing and testing every later change.
 */

require_once __DIR__ . "/../classes/CustomerClass.php";

/**
 * CustomerController
 * Registration and login rules sit here; the model only talks to the database.
 */
class CustomerController
{
    private $customerModel;

    public function __construct()
    {
        $this->customerModel = new CustomerClass();
    }

    /**
     * Validate and register a customer.
     * Returns ['success' => true, 'user' => [...]] or ['success' => false, 'error' => '...'].
     */
    public function register($name, $email, $pass, $confirm, $contact, $city)
    {
        if ($name === '' || $email === '' || $pass === '' || $contact === '' || $city === '') {
            return ['success' => false, 'error' => 'Fill in every field.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Enter a valid email address.'];
        }
        if ($problem = self::passwordProblem($pass, $confirm)) {
            return ['success' => false, 'error' => $problem];
        }
        if (!preg_match('/^\+?\d{9,15}$/', preg_replace('/[\s-]/', '', $contact))) {
            return ['success' => false, 'error' => 'Enter a valid phone number, e.g. 024 123 4567.'];
        }
        $existing = $this->customerModel->getCustomerByEmail($email);
        if ($existing && (int) $existing['user_role'] === 3) {
            // They checked out as a guest before: turn that record into their account.
            $this->customerModel->upgradeGuest($existing['customer_id'], $name, $pass, $contact, $city);
            return ['success' => true, 'user' => $this->customerModel->getCustomerById($existing['customer_id'])];
        }
        if ($existing) {
            return ['success' => false, 'error' => 'An account with this email already exists. Try logging in.'];
        }

        $id = $this->customerModel->addCustomer($name, $email, $pass, $contact, $city);
        if (!$id) {
            return ['success' => false, 'error' => 'We could not create your account. Try again.'];
        }
        return ['success' => true, 'user' => $this->customerModel->getCustomerById($id)];
    }

    /**
     * Checkout without an account. The order is stored under a hidden guest record
     * (user_role 3) with a random password, so nobody can log in to it.
     * An email that already belongs to a real account must log in instead.
     * Returns ['success' => true, 'customer_id' => int] or ['success' => false, 'error' => '...'].
     */
    public function guestCheckout($name, $email, $contact, $city)
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            return ['success' => false, 'error' => 'Enter a valid email address so we can send your receipt.'];
        }
        if (trim($name) === '') {
            return ['success' => false, 'error' => 'Enter your full name.'];
        }
        $existing = $this->customerModel->getCustomerByEmail($email);
        if ($existing && (int) $existing['user_role'] !== 3) {
            return ['success' => false, 'error' => 'This email already has a Casely account. Log in to check out with it.'];
        }
        if ($existing) {
            return ['success' => true, 'customer_id' => (int) $existing['customer_id']];
        }
        $id = $this->customerModel->addCustomer(mb_substr(trim($name), 0, 100), $email, bin2hex(random_bytes(16)),
            mb_substr(trim($contact), 0, 20), mb_substr(trim($city), 0, 60), 3);
        return $id ? ['success' => true, 'customer_id' => $id]
                   : ['success' => false, 'error' => 'We could not start your order. Try again.'];
    }

    // Same password rules for sign-up and reset. Returns an error message, or null when fine.
    public static function passwordProblem($pass, $confirm)
    {
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            return 'Your password needs at least 8 characters, including a letter and a number.';
        }
        if (strlen($pass) > 72) {
            return 'Use 72 characters or fewer for your password.';
        }
        if ($pass !== $confirm) {
            return 'The two passwords do not match.';
        }
        return null;
    }

    // ---------- Account settings (My account) ----------
    public function updateDetails($id, $name, $contact, $city)
    {
        $name = trim($name);
        $contact = trim($contact);
        $city = trim($city);
        $fail = function ($field, $error) {
            return ['success' => false, 'field' => $field, 'error' => $error];
        };
        if ($name === '') {
            return $fail('customer_name', 'Enter your full name.');
        }
        if (mb_strlen($name) > 100) {
            return $fail('customer_name', 'Use 100 characters or fewer for your name.');
        }
        if (!preg_match('/\p{L}/u', $name)) {
            return $fail('customer_name', 'Use letters in your name.');
        }
        if ($contact === '') {
            return $fail('customer_contact', 'Enter your phone number.');
        }
        if (strlen($contact) > 20 || !preg_match('/^\+?\d{9,15}$/', preg_replace('/[\s-]/', '', $contact))) {
            return $fail('customer_contact', 'Enter a phone number like 024 123 4567.');
        }
        if ($city === '') {
            return $fail('customer_city', 'Enter your town or city.');
        }
        if (mb_strlen($city) > 60) {
            return $fail('customer_city', 'Use 60 characters or fewer for your town.');
        }
        if (!preg_match('/\p{L}/u', $city)) {
            return $fail('customer_city', 'Use letters in your town or city.');
        }
        $this->customerModel->updateDetails($id, $name, $contact, $city);
        return ['success' => true];
    }

    // Changing the login email needs the current password.
    public function changeEmail($id, $newEmail, $currentPass)
    {
        $newEmail = strtolower(trim($newEmail));
        $fail = function ($field, $error) {
            return ['success' => false, 'field' => $field, 'error' => $error];
        };
        if ($newEmail === '') {
            return $fail('customer_email', 'Enter your new email address.');
        }
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || strlen($newEmail) > 100) {
            return $fail('customer_email', 'Enter an email address like name@example.com.');
        }
        $user = $this->customerModel->getAuthById($id);
        if ($user && $newEmail === strtolower($user['customer_email'])) {
            return $fail('customer_email', 'That is already your email address.');
        }
        if ($currentPass === '') {
            return $fail('current_pass', 'Enter your current password.');
        }
        if (!$user || !password_verify($currentPass, $user['customer_pass'])) {
            return $fail('current_pass', 'Your current password is not right. Check it and try again.');
        }
        if ($this->customerModel->emailExists($newEmail)) {
            return $fail('customer_email', 'Another account already uses that email.');
        }
        $this->customerModel->updateEmail($id, $newEmail);
        return ['success' => true, 'old_email' => $user['customer_email'], 'name' => $user['customer_name']];
    }

    public function changePassword($id, $currentPass, $newPass, $confirm)
    {
        $fail = function ($field, $error) {
            return ['success' => false, 'field' => $field, 'error' => $error];
        };
        if ($currentPass === '') {
            return $fail('current_pass', 'Enter your current password.');
        }
        $user = $this->customerModel->getAuthById($id);
        if (!$user || !password_verify($currentPass, $user['customer_pass'])) {
            return $fail('current_pass', 'Your current password is not right. Check it and try again.');
        }
        if ($newPass === '') {
            return $fail('customer_pass', 'Enter a new password.');
        }
        if ($newPass === $currentPass) {
            return $fail('customer_pass', 'Choose a new password that is different from your current one.');
        }
        if ($problem = self::passwordProblem($newPass, $newPass)) {
            return $fail('customer_pass', $problem);
        }
        if ($confirm === '') {
            return $fail('confirm_pass', 'Type your new password again.');
        }
        if ($newPass !== $confirm) {
            return $fail('confirm_pass', 'The two passwords do not match.');
        }
        $this->customerModel->updatePassword($id, $newPass);
        return ['success' => true, 'user' => $user];
    }

    // ---------- Password reset ----------
    // A reset link is "id.expiry.signature". The signature covers the current password hash,
    // so the link stops working as soon as the password changes (one use), and after an hour.
    // No extra database table is needed.
    private const RESET_SECONDS = 3600;

    private static function resetSignature($id, $expires, $passHash)
    {
        $secret = defined('APP_SECRET') && APP_SECRET !== ''
            ? APP_SECRET
            : hash('sha256', DB_PASS . '|' . DB_NAME . '|' . (defined('PAYSTACK_SECRET_KEY') ? PAYSTACK_SECRET_KEY : ''));
        return hash_hmac('sha256', $id . '|' . $expires . '|' . $passHash, $secret);
    }

    // Returns ['user' => [...], 'token' => '...'] for a known email, or null.
    public function createResetToken($email)
    {
        $user = $this->customerModel->getCustomerByEmail(strtolower(trim($email)));
        if (!$user) {
            return null;
        }
        $expires = time() + self::RESET_SECONDS;
        $token = $user['customer_id'] . '.' . $expires . '.' . self::resetSignature($user['customer_id'], $expires, $user['customer_pass']);
        unset($user['customer_pass']);
        return ['user' => $user, 'token' => $token];
    }

    // Returns the customer for a valid, unexpired, unused link, or null.
    public function checkResetToken($token)
    {
        if (!is_string($token) || !preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m) || (int) $m[2] < time()) {
            return null;
        }
        $user = $this->customerModel->getAuthById((int) $m[1]);
        if (!$user || !hash_equals(self::resetSignature($user['customer_id'], $m[2], $user['customer_pass']), $m[3])) {
            return null;
        }
        unset($user['customer_pass']);
        return $user;
    }

    public function resetPassword($token, $pass, $confirm)
    {
        $user = $this->checkResetToken($token);
        if (!$user) {
            return ['success' => false, 'expired' => true, 'error' => 'This reset link has expired or was already used. Ask for a new one.'];
        }
        if ($problem = self::passwordProblem($pass, $confirm)) {
            return ['success' => false, 'error' => $problem];
        }
        $this->customerModel->updatePassword($user['customer_id'], $pass);
        return ['success' => true, 'user' => $user];
    }

    // Brute-force protection: 5 failed tries locks login for 10 minutes (per session).
    public function login($email, $pass)
    {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'since' => time()];
        if ($attempts['count'] >= 5 && time() - $attempts['since'] < 600) {
            return ['success' => false, 'error' => 'Too many failed attempts. Wait 10 minutes and try again.'];
        }
        if (time() - $attempts['since'] >= 600) {
            $attempts = ['count' => 0, 'since' => time()];
        }

        $user = $this->customerModel->getCustomerByEmail($email);
        if (!$user || !password_verify($pass, $user['customer_pass'])) {
            $attempts['count']++;
            $_SESSION['login_attempts'] = $attempts;
            return ['success' => false, 'error' => 'Incorrect email or password. Check them and try again.'];
        }

        unset($_SESSION['login_attempts']);
        unset($user['customer_pass']);
        return ['success' => true, 'user' => $user];
    }

    public function getCustomerById($id)
    {
        return $this->customerModel->getCustomerById($id);
    }

    public function getAllCustomers()
    {
        return $this->customerModel->getAllCustomers();
    }

    public function countCustomers()
    {
        return $this->customerModel->countCustomers();
    }

    // ---------- Customer analytics (admin) ----------
    public function getCustomerSummary()
    {
        return $this->customerModel->getCustomerSummary();
    }

    // The last $months months, oldest first, including months with no sign-ups.
    public function getSignupsByMonth($months = 6)
    {
        $start = new DateTime('first day of this month');
        $start->modify('-' . ($months - 1) . ' months');
        $counts = array_column($this->customerModel->getSignupsByMonth($start->format('Y-m-01')), 'n', 'ym');
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $key = $start->format('Y-m');
            $out[] = ['label' => $start->format('M'), 'year' => $start->format('Y'), 'n' => (int) ($counts[$key] ?? 0)];
            $start->modify('+1 month');
        }
        return $out;
    }

    public function getTopCities($limit = 5)
    {
        return $this->customerModel->getTopCities($limit);
    }

    public function getCustomersWithStats($search, $sort, $limit, $offset)
    {
        return $this->customerModel->getCustomersWithStats(trim($search), $sort === 'newest' ? 'newest' : 'spent', $limit, $offset);
    }

    public function countCustomersMatching($search)
    {
        return $this->customerModel->countCustomersMatching(trim($search));
    }
}
