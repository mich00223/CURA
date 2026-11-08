<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) { audit('logout', 'user', user()['id']); }
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();
session_start();
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('login.php');
