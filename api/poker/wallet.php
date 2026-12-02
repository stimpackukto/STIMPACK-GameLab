<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');

function mp_wallet_reply(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

const MP_START_CHIPS = 200;
const MP_REFILL_CHIPS = 200;
const MP_REFILL_LIMIT = 10;
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST');
    mp_wallet_reply(405, ['ok'=>false,'error'=>'method']);
}
if ($method === 'POST' && ($_SERVER['HTTP_ORIGIN'] ?? '') !== 'https://stimpack.pe.kr') {
    mp_wallet_reply(403, ['ok'=>false,'error'=>'origin']);
}
session_start();
$user = $_SESSION['google_user'] ?? null;
$sub = is_array($user) ? (string)($user['sub'] ?? '') : '';
if (!preg_match('/^[0-9]{8,32}$/D', $sub)) {
    session_write_close();
    mp_wallet_reply(401, ['ok'=>false,'error'=>'login_required']);
}
if (!isset($_SESSION['poker_mp_csrf'])) $_SESSION['poker_mp_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['poker_mp_csrf'];
session_write_close();
if ($method === 'POST') {
    if (!hash_equals($csrf, (string)($_SERVER['HTTP_X_POKER_CSRF'] ?? ''))) {
        mp_wallet_reply(403, ['ok'=>false,'error'=>'csrf']);
    }
    if (!str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
        mp_wallet_reply(415, ['ok'=>false,'error'=>'content_type']);
    }
    $raw = file_get_contents('php://input', false, null, 0, 1025);
    if ($raw === false || strlen($raw)>1024) mp_wallet_reply(413,['ok'=>false,'error'=>'size']);
    $input = json_decode($raw,true);
    if (!is_array($input) || ($input['action'] ?? null) !== 'refill') {
        mp_wallet_reply(400,['ok'=>false,'error'=>'invalid_action']);
    }
}
$db = null;
try {
    require_once __DIR__ . '/../../includes/db.php';
    $db = gamelab_db();
    $db->beginTransaction();
    $tz = new DateTimeZone('Asia/Seoul');
    $day = (new DateTimeImmutable('now',$tz))->format('Y-m-d');
    // Acquire the same wallet row lock for initialization, refill and future settlements.
    $stmt = $db->prepare('INSERT INTO poker_mp_wallets (google_sub,chips,refill_day) VALUES (?,?,?) ON DUPLICATE KEY UPDATE google_sub=google_sub');
    $stmt->execute([$sub,MP_START_CHIPS,$day]);
    $stmt = $db->prepare('SELECT chips,refill_day,refill_count FROM poker_mp_wallets WHERE google_sub=? FOR UPDATE');
    $stmt->execute([$sub]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('wallet missing');
    $ledger = $db->prepare('INSERT INTO poker_mp_ledger (google_sub,event_key,event_type,delta,balance_after) VALUES (?,?,?,?,?)');
    // Record initial grant exactly once, including on a retry after a lost response.
    $check = $db->prepare("SELECT id FROM poker_mp_ledger WHERE google_sub=? AND event_key='initial'");
    $check->execute([$sub]);
    if (!$check->fetch()) $ledger->execute([$sub,'initial','initial',MP_START_CHIPS,MP_START_CHIPS]);
    $now = new DateTimeImmutable('now',$tz);
    $day = $now->format('Y-m-d');
    $chips = (int)$row['chips'];
    $used = (string)$row['refill_day'] === $day ? (int)$row['refill_count'] : 0;
    $active = $db->prepare("SELECT p.match_id FROM poker_mp_match_players p JOIN poker_mp_matches m ON m.match_id=p.match_id WHERE p.google_sub=? AND m.status='reserved' LIMIT 1 FOR UPDATE");
    $active->execute([$sub]);
    $reserved = (bool)$active->fetch();
    $status = 200;
    $error = null;
    if ($method === 'POST') {
        if ($reserved) { $status=409; $error='match_in_progress'; }
        elseif ($chips !== 0) { $status=409; $error='balance_not_empty'; }
        elseif ($used >= MP_REFILL_LIMIT) { $status=409; $error='daily_limit'; }
        else {
            $used++;
            $chips = MP_REFILL_CHIPS;
            $ledger->execute([$sub,'refill:'.$day.':'.$used,'refill',MP_REFILL_CHIPS,$chips]);
        }
    }
    $stmt = $db->prepare('UPDATE poker_mp_wallets SET chips=?,refill_day=?,refill_count=? WHERE google_sub=?');
    $stmt->execute([$chips,$day,$used,$sub]);
    $db->commit();
    $result = ['ok'=>$status===200,'chips'=>$chips,'refillUsed'=>$used,'refillRemaining'=>max(0,MP_REFILL_LIMIT-$used),'refillAmount'=>MP_REFILL_CHIPS,'canRefill'=>!$reserved && $chips===0 && $used<MP_REFILL_LIMIT,'matchInProgress'=>$reserved,'resetAt'=>$now->modify('tomorrow')->setTime(0,0)->format(DATE_ATOM),'csrf'=>$csrf];
    if ($error !== null) $result['error']=$error;
    mp_wallet_reply($status,$result);
} catch (Throwable $e) {
    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('Poker multiplayer wallet: '.$e->getMessage());
    mp_wallet_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
}
