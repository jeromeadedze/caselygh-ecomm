<?php
/*
 * What this file does: Entry point of the site: loads the home page.
 *
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * AI-assisted sections:
 * - None. I wrote this file myself.
 *
 * Independently developed:
 * - My lab work: the whole file (MVC entry point).
 */
define('ROOT_DIR', '.');
require_once "core/core.php";

// Load the home view
require_once "views/home.php";
