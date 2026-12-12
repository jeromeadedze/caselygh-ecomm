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
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            return ['success' => false, 'error' => 'Your password needs at least 8 characters, including a letter and a number.'];
        }
        if ($pass !== $confirm) {
            return ['success' => false, 'error' => 'The two passwords do not match.'];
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
