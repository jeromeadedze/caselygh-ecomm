<?php
/*
 * What this file does: Server helper: sends visitors of the parent folder to the shop.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the redirect from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - I uploaded it to the server.
 */
// Upload this file to the e-commerce-class folder on the server (next to the casely folder).
// Anyone who opens e-commerce-class/ is sent straight to the shop.
header('Location: casely/', true, 302);
exit;
