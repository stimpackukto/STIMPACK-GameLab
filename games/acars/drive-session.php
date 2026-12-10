<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$sub = (string)($_SESSION['google_user']['sub'] ?? '');
$token = $_SESSION['acars_drive_token'] ?? [];
$valid = $sub !== '' && is_array($token) && hash_equals($sub, (string)($token['sub'] ?? '')) && (int)($token['expires'] ?? 0) > time() + 30;
echo json_encode(['loggedIn' => $sub !== '', 'account' => $sub !== '' ? hash('sha256', 'acars:' . $sub) : null, 'token' => $valid ? $token['token'] : null], JSON_THROW_ON_ERROR);
