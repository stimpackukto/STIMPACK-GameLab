<?php
declare(strict_types=1);
// Internal Nginx rewrite target. The original game URL stays in the address bar.
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$target = (string)($_SERVER['REQUEST_URI'] ?? '');
$path = parse_url($target, PHP_URL_PATH);
if (!is_string($path) || !preg_match('~^/games/[a-zA-Z0-9_-]{1,80}(?:/|$)~D', $path) ||
    preg_match('~[\\\\\x00-\x20]~', $target) || strlen($target)>8192 ||
    preg_match('~(?:^|/)(?:\.\.?)(?:/|$)~', rawurldecode($path)) ||
    preg_match('~%2f|%5c~i', $path)) {
    http_response_code(404);
    exit('Game not found');
}
$slug = explode('/', trim($path, '/'))[1];
require_once __DIR__ . '/includes/catalog.php';
$title = $slug;
foreach (catalog_load('game') as $item) {
    $urlPath = parse_url((string)($item['url'] ?? ''), PHP_URL_PATH);
    if (is_string($urlPath) && strcasecmp(explode('/', trim($urlPath,'/'))[1] ?? '', $slug)===0) {
        $title = (string)($item['title'] ?? $item['name'] ?? $slug);
        break;
    }
}
$settings = json_encode(['url'=>$target,'title'=>$title], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);

if (strcasecmp($slug, 'poker') === 0) {
    $pageTitle = 'STIMPACK 포커 아카데미';
    // Auto ads can overlay the interactive iframe. Keep this page ad-free
    // until dedicated non-overlapping placements are approved.
    $disablePageAds = true;
    require __DIR__ . '/includes/header.php';
    // Release the PHP session before the iframe calls the same-session profile API.
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    ?>
    <style>
    html,body{width:100%;height:100%;margin:0;overflow:hidden}
    body{display:flex;flex-direction:column;height:100dvh;min-height:0}
    body>.site-header{flex:none}
    body>main{display:flex;flex:1;min-height:0;flex-direction:column;padding:0;margin:0;max-width:none;width:100%}
    .poker-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 16px;background:#102338;border-bottom:1px solid #38536d;flex:none}
    .poker-toolbar a{color:#e6eef9;font-size:14px;text-decoration:none;border:1px solid #38536d;border-radius:8px;padding:6px 12px}
    #poker-shell{display:flex;flex:1;min-height:0;min-width:0;width:100%;gap:0;padding:8px;box-sizing:border-box}
    #poker-stage{position:relative;flex:1;min-width:0;min-height:0;background:#080808;overflow:hidden;border-radius:8px}
    #game-frame{position:absolute;inset:0;display:block;border:0;width:100%;height:100%;box-sizing:border-box}
    #notice{position:absolute;inset:0;display:grid;place-items:center;padding:20px}
    #notice[hidden],#game-frame[hidden]{display:none}
    #notice .panel{max-width:460px;background:#102338;border:1px solid #38536d;border-radius:16px;padding:24px;text-align:center}
    #notice button,#notice a{color:#e6eef9}
    @media(max-width:700px){#poker-shell{padding:0;gap:0}#poker-stage{border-radius:0}.poker-toolbar{padding:6px 10px;font-size:13px}}
    </style>
    <div class="poker-toolbar"><strong>STIMPACK 포커 아카데미</strong><a href="/games/">게임 종료</a></div>
    <div id="poker-shell">
      <section id="poker-stage" aria-label="포커 게임">
        <div id="notice" role="status"><div class="panel"><h1 id="heading">게임 실행 확인 중</h1><p id="detail">다른 STIMPACK 게임이 실행 중인지 확인합니다.</p><button id="retry" type="button" hidden>다시 확인</button><a href="/games/">게임 목록</a></div></div>
      </section>
    </div>
    </main>
    <script>window.stimpackGameLaunch=<?= $settings ?>;</script>
    <script src="/assets/js/game-session.js?v=<?= (int)filemtime(__DIR__.'/assets/js/game-session.js') ?>"></script>
    </body></html>
    <?php
    exit;
}
?>
<!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8') ?> | STIMPACK</title>
<style>
html,body{margin:0;width:100%;height:100%;overflow:hidden;background:#071524;color:#e6eef9;font-family:system-ui,sans-serif}
#game-frame{display:block;border:0;width:100%;height:100%;background:#071524}
#notice{position:absolute;inset:0;display:grid;place-items:center;padding:20px;box-sizing:border-box}
#notice[hidden],#game-frame[hidden]{display:none}
.panel{max-width:460px;width:100%;box-sizing:border-box;background:#102338;border:1px solid #38536d;border-radius:16px;padding:30px;text-align:center}
h1{font-size:22px}p{line-height:1.7;color:#bccde0}button,a{display:inline-block;font:inherit;padding:10px 16px;border-radius:8px;background:#234c70;color:white;border:1px solid #4a6a89;text-decoration:none;cursor:pointer;margin:4px}
</style></head><body>
<div id="notice" role="status"><div class="panel"><h1 id="heading">게임 실행 확인 중</h1><p id="detail">다른 STIMPACK 게임이 실행 중인지 확인합니다.</p><button id="retry" type="button" hidden>다시 확인</button><a href="/games/">게임 목록</a></div></div>
<script>window.stimpackGameLaunch=<?= $settings ?>;</script>
<script src="/assets/js/game-session.js?v=<?= (int)filemtime(__DIR__.'/assets/js/game-session.js') ?>"></script>
<noscript>게임을 실행하려면 JavaScript를 활성화하세요.</noscript></body></html>
