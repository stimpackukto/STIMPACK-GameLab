<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
function poker_session_reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    poker_session_reply(405, ['ok'=>false,'error'=>'method']);
}
if (($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://stimpack.pe.kr') {
    poker_session_reply(403, ['ok'=>false,'error'=>'origin']);
}
session_start();
$user = $_SESSION['google_user'] ?? null;
session_write_close();
$sub = is_array($user) ? (string)($user['sub'] ?? '') : '';
if (!preg_match('/^[0-9]{8,32}$/D', $sub)) {
    poker_session_reply(401, ['ok'=>false,'error'=>'login_required']);
}
$secret = @file_get_contents('/etc/stimpack/poker_auth_secret');
$secret = is_string($secret) ? trim($secret) : '';
if (!preg_match('/^[a-f0-9]{64}$/D', $secret)) {
    poker_session_reply(503, ['ok'=>false,'error'=>'poker_auth_not_configured']);
}
$now = time();
$payload = json_encode(['v'=>1,'aud'=>'stimpack-poker','sub'=>$sub,'iat'=>$now,'exp'=>$now+120], JSON_THROW_ON_ERROR);
$body = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
poker_session_reply(200, ['ok'=>true,'ticket'=>$body.'.'.hash_hmac('sha256',$body,$secret),'expiresAt'=>$now+120]);
