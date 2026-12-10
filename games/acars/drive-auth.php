<?php
declare(strict_types=1);
session_start();
header('Cache-Control: no-store');
$sub = (string)($_SESSION['google_user']['sub'] ?? '');
if ($sub === '') { header('Location: /auth/google_login.php?return=%2Fgames%2Facars%2F'); exit; }
$config = require '/etc/stimpack/google_oauth.php';
$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['acars_drive_request'] = ['sub' => $sub, 'mode' => ($_GET['mode'] ?? '') === 'restore' ? 'restore' : 'start'];
unset($_SESSION['acars_drive_token']);
$params = [
 'client_id' => $config['client_id'], 'redirect_uri' => $config['redirect_uri'],
 'response_type' => 'code', 'scope' => 'openid email profile https://www.googleapis.com/auth/drive.appdata',
 'state' => $state, 'access_type' => 'online', 'prompt' => 'consent',
 'login_hint' => (string)($_SESSION['google_user']['email'] ?? ''),
];
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
exit;
