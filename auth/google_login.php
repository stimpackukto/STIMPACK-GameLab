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

// A previously Google-verified smartphone can restore its own session.
require_once __DIR__ . '/../includes/google_trusted_device.php';
$config = require '/etc/stimpack/google_oauth.php';

// Do not redirect a valid trusted session back to Google's consent screen.
if (gamelab_trusted_restore()) {
    $afterLogin = (string)($_GET['return'] ?? '/');
    $allowed = ['/housingstudy/', '/games/Baduk/', '/test/', '/wow/', '/games/poker/', '/games/acars/'];
    header('Location: ' . (in_array($afterLogin, $allowed, true) ? $afterLogin : '/'));
    exit;
}

$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;
unset($_SESSION['acars_drive_request']);

// Optional *local only* return path for the HousingStudy community.
// Never accept arbitrary domains or paths supplied by a login URL.
$afterLogin = (string) ($_GET['return'] ?? '');
$_SESSION['google_login_return'] =
    in_array($afterLogin, ['/housingstudy/', '/games/Baduk/', '/test/', '/wow/', '/games/poker/', '/games/acars/'], true) ? $afterLogin : '/';


$params = [
    'client_id'     => $config['client_id'],
    'redirect_uri'  => $config['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'access_type'   => 'online',
];

$url = 'https://accounts.google.com/o/oauth2/v2/auth?' .
       http_build_query($params, '', '&', PHP_QUERY_RFC3986);

header('Location: ' . $url);
exit;
