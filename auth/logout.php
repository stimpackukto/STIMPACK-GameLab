<?php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

// Explicit logout revokes trusted-device sign-in on this browser.
require_once __DIR__ . '/../includes/google_trusted_device.php';
gamelab_trusted_forget();

$_SESSION = [];

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// Only the two local WoW sites may select a logout destination.
$destination = match ($_GET['from'] ?? '') {
    'wow' => '/wow/',
    'wow-dev' => '/wow-dev/',
    default => '/',
};
header('Location: ' . $destination, true, 303);
exit;
