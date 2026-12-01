<?php
require_once __DIR__ . '/../includes/auth.php';

// Log out only via the POST form in the navbar, so a link or image on
// another site can't log the user out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}
verify_csrf();

// Clear the session data, delete the session cookie, and end the session.
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $params['path'],
    'domain'   => $params['domain'],
    'secure'   => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);
session_destroy();

header('Location: login.php?logged_out=1');
exit;
