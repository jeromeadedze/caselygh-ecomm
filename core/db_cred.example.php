<?php
/*
 * What this file does: Template for core/db_cred.php, the database login. Copy it to
 *   core/db_cred.php and fill in your own values; the real file is git-ignored.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing this template from my own core/db_cred.php, without the passwords.
 *
 * Independently developed:
 * - The database connection settings it is based on, and deciding what to keep out of git.
 */

// Your MySQL or MariaDB server. XAMPP and MAMP use 127.0.0.1 (MAMP's port is 8889:
// use "127.0.0.1;port=8889").
define("DB_HOST", "127.0.0.1");

// The empty database you imported database/finals_casely.sql into.
define("DB_NAME", "casely");

// A MySQL user that can read and write that database.
define("DB_USER", "root");
define("DB_PASS", ""); // XAMPP: empty. MAMP: "root".
