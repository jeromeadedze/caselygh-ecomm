<?php
/*
 * What this file does: Logs the user out and ends the session securely.
 *
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 * - None. I wrote this file myself.
 *
 * Independently developed:
 * - My lab work: the whole file.
 */
require_once __DIR__ . "/core/core.php";

secure_logout();
$_SESSION['success'] = "You're logged out. See you soon!";
header("Location: index.php");
exit;
