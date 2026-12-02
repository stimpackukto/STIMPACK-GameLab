<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');

function poker_reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    poker_reply(405, ['ok'=>false, 'error'=>'method']);
}
if ($method === 'POST' && ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://stimpack.pe.kr') {
    poker_reply(403, ['ok'=>false, 'error'=>'origin']);
}
session_start();
$user = $_SESSION['google_user'] ?? null;
$sub = is_array($user) ? (string)($user['sub'] ?? '') : '';
if (!preg_match('/^[0-9]{8,32}$/D', $sub)) {
    session_write_close();
    poker_reply(401, ['ok'=>false, 'error'=>'login_required']);
}
if (!isset($_SESSION['poker_csrf'])) $_SESSION['poker_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['poker_csrf'];
$name = (string)($user['name'] ?? '');
session_write_close();

try {
    require_once __DIR__ . '/../../includes/db.php';
    $db = gamelab_db();
    if ($method === 'GET') {
        $stmt = $db->prepare('SELECT profile_json, profile_version, revision FROM poker_profiles WHERE google_sub = ?');
        $stmt->execute([$sub]);
        $row = $stmt->fetch();
        poker_reply(200, [
            'ok'=>true, 'user'=>['name'=>$name], 'csrf'=>$csrf,
            'profile'=>$row ? json_decode($row['profile_json'], true, 64, JSON_THROW_ON_ERROR) : null,
            'version'=>$row ? (int)$row['profile_version'] : 0,
            'revision'=>$row ? (int)$row['revision'] : 0,
        ]);
    }
    if (!hash_equals($csrf, (string)($_SERVER['HTTP_X_POKER_CSRF'] ?? ''))) {
        poker_reply(403, ['ok'=>false, 'error'=>'csrf']);
    }
    if (!str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
        poker_reply(415, ['ok'=>false, 'error'=>'content_type']);
    }
    $raw = file_get_contents('php://input', false, null, 0, 2097153);
    if ($raw === false || strlen($raw) > 2097152) poker_reply(413, ['ok'=>false, 'error'=>'size']);
    $input = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    $profile = $input['profile'] ?? null;
    $version = $input['version'] ?? null;
    $revision = $input['revision'] ?? null;
    if (!is_array($profile) || !is_int($version) || $version < 1 || !is_int($revision) || $revision < 0 ||
        !is_bool($profile['created'] ?? null) || !is_string($profile['name'] ?? null) ||
        strlen($profile['name']) > 128 || !is_numeric($profile['roll'] ?? null) ||
        !is_finite((float)$profile['roll']) || $profile['roll'] < 0) {
        poker_reply(400, ['ok'=>false, 'error'=>'invalid_profile']);
    }
    // This is a private single-player save, never an authoritative multiplayer balance.
    $json = json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if ($revision === 0) {
        $stmt = $db->prepare('INSERT IGNORE INTO poker_profiles (google_sub, profile_json, profile_version, revision) VALUES (?, ?, ?, 1)');
        $stmt->execute([$sub, $json, $version]);
    } else {
        $stmt = $db->prepare('UPDATE poker_profiles SET profile_json=?, profile_version=?, revision=revision+1 WHERE google_sub=? AND revision=?');
        $stmt->execute([$json, $version, $sub, $revision]);
    }
    if ($stmt->rowCount() !== 1) poker_reply(409, ['ok'=>false, 'error'=>'save_conflict']);
    poker_reply(200, ['ok'=>true, 'revision'=>$revision+1]);
} catch (JsonException $e) {
    poker_reply(400, ['ok'=>false, 'error'=>'invalid_json']);
} catch (Throwable $e) {
    error_log('Poker profile: ' . $e->getMessage());
    poker_reply(503, ['ok'=>false, 'error'=>'storage_unavailable']);
}
