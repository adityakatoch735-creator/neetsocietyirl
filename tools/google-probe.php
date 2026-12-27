<?php
/** Prints whether Google sign-in may create an account. Used by the smoke suite. */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';
echo google_provisioning_allowed() ? 'true' : 'false', "\n";
