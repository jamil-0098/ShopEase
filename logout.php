<?php
require_once __DIR__ . '/includes/functions.php';

// Logout only works from our own button (POST + token)
if (isPost()) {
    checkCsrf();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('You have been logged out.');
}
redirect('index.php');
