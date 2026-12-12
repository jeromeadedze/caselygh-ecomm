<?php
/*
 * What this file does: Customer model: SQL for registering, finding and listing customers.
 *
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The admin Customers queries: search, per-customer totals, sign-ups by month and top cities.
 * - Guest checkout: turning a guest record into a full account, and counting guests as customers.
 * - Password reset: reading a customer's password hash by id and saving a new password.
 * - Account settings: saving a customer's name, phone, town and email.
 *
 * Independently developed:
 * - My lab work: register, email check, find by email or id, list and count.
 * - Reviewing and testing every later change.
 */

require_once __DIR__ . "/../core/db_class.php";

/**
 * CustomerClass (Model)
 * All database work for the `customer` table (shoppers and the Casely team).
 */
class CustomerClass extends Database
{
    public function emailExists($email)
    {
        $row = $this->fetchOne("SELECT customer_id FROM finals_customer WHERE customer_email = ?", [$email]);
        return $row ? true : false;
    }

    // Register a new customer. The password is hashed before it is stored.
    public function addCustomer($name, $email, $pass, $contact, $city, $role = 2)
    {
        $sql = "INSERT INTO finals_customer (customer_name, customer_email, customer_pass, customer_contact, customer_city, user_role)
                VALUES (?, ?, ?, ?, ?, ?)";
        $ok = $this->execute($sql, [$name, $email, password_hash($pass, PASSWORD_BCRYPT), $contact, $city, $role]);
        return $ok ? (int) $this->getLastInsertId() : false;
    }

    // A guest who checked out before (role 3) registers: the same row becomes a full account,
    // so their earlier orders show up under My orders.
    public function upgradeGuest($id, $name, $pass, $contact, $city)
    {
        $sql = "UPDATE finals_customer SET customer_name = ?, customer_pass = ?, customer_contact = ?, customer_city = ?, user_role = 2
                WHERE customer_id = ? AND user_role = 3";
        return $this->execute($sql, [$name, password_hash($pass, PASSWORD_BCRYPT), $contact, $city, $id]);
    }

    // Includes the password hash: only used to check password reset links.
    public function getAuthById($id)
    {
        return $this->fetchOne("SELECT customer_id, customer_name, customer_email, customer_pass, user_role FROM finals_customer WHERE customer_id = ?", [$id]);
    }

    // New password from a reset link. A guest (role 3) who sets a password becomes a full account.
    public function updatePassword($id, $pass)
    {
        $sql = "UPDATE finals_customer SET customer_pass = ?, user_role = IF(user_role = 3, 2, user_role) WHERE customer_id = ?";
        return $this->execute($sql, [password_hash($pass, PASSWORD_BCRYPT), $id]);
    }

    public function updateDetails($id, $name, $contact, $city)
    {
        $sql = "UPDATE finals_customer SET customer_name = ?, customer_contact = ?, customer_city = ? WHERE customer_id = ?";
        return $this->execute($sql, [$name, $contact, $city, $id]);
    }

    public function updateEmail($id, $email)
    {
        return $this->execute("UPDATE finals_customer SET customer_email = ? WHERE customer_id = ?", [$email, $id]);
    }

    // Includes the password hash: only used by login.
    public function getCustomerByEmail($email)
    {
        return $this->fetchOne("SELECT * FROM finals_customer WHERE customer_email = ?", [$email]);
    }

    // Never returns the password hash.
    public function getCustomerById($id)
    {
        $sql = "SELECT customer_id, customer_name, customer_email, customer_contact, customer_city, user_role, created_at
                FROM finals_customer WHERE customer_id = ?";
        return $this->fetchOne($sql, [$id]);
    }

    public function getAllCustomers()
    {
        $sql = "SELECT customer_id, customer_name, customer_email, customer_contact, customer_city, user_role, created_at
                FROM finals_customer ORDER BY customer_id DESC";
        return $this->fetchAll($sql);
    }

    public function countCustomers()
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS n FROM finals_customer WHERE user_role IN (2, 3)");
        return (int) $row['n'];
    }

    // ---------- Customer analytics (admin) ----------
    // Paid orders only: not awaiting payment and not cancelled, the same rule as the dashboard revenue.
    private const PAID_ORDERS = "SELECT customer_id, COUNT(*) AS orders, SUM(total) AS spent, MAX(order_date) AS last_order
                                 FROM finals_orders WHERE order_status NOT IN ('pending_payment', 'cancelled')
                                 GROUP BY customer_id";

    public function getCustomerSummary()
    {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(c.created_at >= NOW() - INTERVAL 30 DAY), 0) AS new_30,
                       COALESCE(SUM(s.orders > 0), 0) AS buyers,
                       COALESCE(SUM(s.orders > 1), 0) AS repeaters,
                       COALESCE(SUM(s.spent), 0) AS spent
                FROM finals_customer c
                LEFT JOIN (" . self::PAID_ORDERS . ") s ON s.customer_id = c.customer_id
                WHERE c.user_role IN (2, 3)";
        return $this->fetchOne($sql);
    }

    // Sign-ups per month since $since (a 'Y-m-01' date).
    public function getSignupsByMonth($since)
    {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n
                FROM finals_customer WHERE user_role IN (2, 3) AND created_at >= ?
                GROUP BY ym ORDER BY ym";
        return $this->fetchAll($sql, [$since]);
    }

    public function getTopCities($limit = 5)
    {
        $sql = "SELECT MIN(TRIM(customer_city)) AS city, COUNT(*) AS n
                FROM finals_customer WHERE user_role IN (2, 3)
                GROUP BY LOWER(TRIM(customer_city)) ORDER BY n DESC, city LIMIT " . (int) $limit;
        return $this->fetchAll($sql);
    }

    // Customers with their paid orders, total spent and last order. $sort: 'spent' or 'newest'.
    public function getCustomersWithStats($search, $sort, $limit, $offset)
    {
        [$where, $params] = $this->customerSearch($search);
        $order = $sort === 'newest' ? 'c.created_at DESC' : 'spent DESC, orders DESC, c.created_at DESC';
        $sql = "SELECT c.customer_id, c.customer_name, c.customer_email, c.customer_contact, c.customer_city, c.user_role, c.created_at,
                       COALESCE(s.orders, 0) AS orders, COALESCE(s.spent, 0) AS spent, s.last_order
                FROM finals_customer c
                LEFT JOIN (" . self::PAID_ORDERS . ") s ON s.customer_id = c.customer_id
                WHERE $where
                ORDER BY $order LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        return $this->fetchAll($sql, $params);
    }

    public function countCustomersMatching($search)
    {
        [$where, $params] = $this->customerSearch($search);
        $row = $this->fetchOne("SELECT COUNT(*) AS n FROM finals_customer c WHERE $where", $params);
        return (int) $row['n'];
    }

    private function customerSearch($search)
    {
        $where = 'c.user_role IN (2, 3)';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (c.customer_name LIKE ? OR c.customer_email LIKE ? OR c.customer_contact LIKE ? OR c.customer_city LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params = [$like, $like, $like, $like];
        }
        return [$where, $params];
    }
}
