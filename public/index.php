<?php
// Home: go to the dashboard if logged in, otherwise to the login page.
require_once __DIR__ . '/../includes/auth.php';

header('Location: ' . (current_user() ? 'dashboard.php' : 'login.php'));
exit;
