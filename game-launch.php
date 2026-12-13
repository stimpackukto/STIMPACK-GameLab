<?php
declare(strict_types=1);
// Internal Nginx rewrite target. The original game URL stays in the address bar.
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$target = !empty($independenceFrontExplicitLaunch) ? '/games/independencefront/play/' : (!empty($acarsExplicitLaunch) ? '/games/acars/play/?cloud=start' : (string)($_SERVER['REQUEST_URI'] ?? ''));
$path = parse_url($target, PHP_URL_PATH);
if (!is_string($path) || !preg_match('~^/games/[a-zA-Z0-9_-]{1,80}(?:/|$)~D', $path) ||
    preg_match('~[\\\\\x00-\x20]~', $target) || strlen($target)>8192 ||
    preg_match('~(?:^|/)(?:\.\.?)(?:/|$)~', rawurldecode($path)) ||
    preg_match('~%2f|%5c~i', $path)) {
    http_response_code(404);
    exit('Game not found');
}
$slug = explode('/', trim($path, '/'))[1];
// The intro is a normal website page, not an active game session.
if (strcasecmp($slug, 'acars') === 0 && preg_match('~^/games/acars/?(?:index\\.php)?$~i', $path)) {
    require __DIR__ . '/games/acars/index.php';
    exit;
}
require_once __DIR__ . '/includes/catalog.php';
$title = $slug;
foreach (catalog_load('game') as $item) {
    $urlPath = parse_url((string)($item['url'] ?? ''), PHP_URL_PATH);
    if (is_string($urlPath) && strcasecmp(explode('/', trim($urlPath,'/'))[1] ?? '', $slug)===0) {
        $title = (string)($item['title'] ?? $item['name'] ?? $slug);
        break;
    }
}
$isIndependenceFront = strcasecmp($slug, 'independencefront') === 0;
if ($isIndependenceFront) {
    $target = '/games/independencefront/play/';
    $title = '독립전선';
}
$settings = json_encode(['url'=>$target,'title'=>$title], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);

$isAcarsPlay = strcasecmp($slug, 'acars') === 0 && preg_match('~^/games/acars/play(?:/|$)~i', $path) === 1;
if (strcasecmp($slug, 'poker') === 0 || $isAcarsPlay || $isIndependenceFront) {
    // The same URL serves a wrapper for document navigation and raw HTML for an iframe.
    header('Vary: Sec-Fetch-Dest', false);
    $pageTitle = $isIndependenceFront ? '독립전선' : ($isAcarsPlay ? 'STIMPACK ACARS 항공사 경영' : 'STIMPACK 포커 아카데미');
    // The current fan-game baseline is for development testing, not monetization.
    if ($isIndependenceFront) $disablePageAds = true;
    // Manual display units use the common AdSense loader. Exclude this URL
    // from Auto ads in the AdSense console to prevent floating overlays.
    require __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/web_ads.php';
    // Release the PHP session before the iframe calls the same-session profile API.
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    ?>
    <style>
    .poker-page{width:min(calc(100% - 24px),1440px);margin:24px auto 32px}
    .poker-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .poker-toolbar h1{font-size:24px;margin:0}
    .poker-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .poker-note{font-size:13px;color:#a5d8f0;margin-bottom:16px}
    #poker-shell{display:grid;grid-template-columns:160px minmax(0,1fr) 160px;gap:20px;align-items:start}
    .poker-rail{width:160px;min-height:600px}
    #poker-stage{position:relative;min-width:0;width:100%;height:clamp(600px,calc(100vh - 180px),1000px);background:#080808;overflow:hidden}
    #game-frame{position:absolute;inset:0;display:block;border:0;width:100%;height:100%;box-sizing:border-box}
    #notice{position:absolute;inset:0;display:grid;place-items:center;padding:20px}
    #notice[hidden],#game-frame[hidden]{display:none}
    #notice .panel{max-width:460px;background:#102338;border:1px solid #38536d;border-radius:16px;padding:24px;text-align:center}
    #notice button,#notice a{color:#e6eef9}
    #poker-fullscreen{display:none}
    <?php if ($isAcarsPlay || $isIndependenceFront): ?>
    #poker-fullscreen{display:inline-flex;align-items:center}
    <?php endif; ?>
    #poker-fullscreen-exit{display:none}
    #poker-stage:fullscreen,#poker-stage.poker-expanded{width:100%;height:100%;min-height:0;max-height:none;background:#080808}
    #poker-stage.poker-expanded{position:fixed;inset:0;z-index:2147483000;height:100dvh}
    html.poker-expanded,html.poker-expanded body{overflow:hidden}
    #poker-stage:fullscreen #game-frame,#poker-stage.poker-expanded #game-frame{top:48px;height:calc(100% - 48px)}
    #poker-stage:fullscreen #poker-fullscreen-exit,#poker-stage.poker-expanded #poker-fullscreen-exit{display:block;position:absolute;top:4px;right:8px;z-index:5;min-height:40px}
    <?php if ($isIndependenceFront): ?>
    #poker-shell{grid-template-columns:minmax(0,1fr)}
    #poker-stage{height:clamp(480px,calc(100dvh - 180px),1200px)}
    <?php endif; ?>
    @media(max-width:768px),(pointer:coarse){#poker-fullscreen{display:inline-flex;align-items:center}}
    @media(max-width:1180px),(pointer:coarse){#poker-shell{grid-template-columns:minmax(0,1fr)}.poker-rail{display:none}#poker-stage{height:calc(100dvh - 120px);min-height:320px}}
    </style>
    <section class="poker-page">
    <div class="poker-toolbar"><h1><?= e($pageTitle) ?></h1><div class="poker-actions"><?php if ($isAcarsPlay): ?><a class="button secondary" href="/games/acars/">게임 소개 · 가이드 · 커뮤니티</a><?php endif; ?><a class="button secondary" href="/games/">게임 목록</a><button class="button secondary" id="poker-fullscreen" type="button" aria-pressed="false">전체화면</button></div></div>
    <p class="poker-note"><?= $isIndependenceFront ? '실시간 전술 잠입 시뮬레이션 · 한글화 개발 버전' : ($isAcarsPlay ? '실시간 항공사 경영 · 글로벌 온라인 시뮬레이션' : '무료 포커 교육 게임 · 가상 칩만 사용 · 로그인 시 개인 플레이 기록 저장') ?></p>
    <div id="poker-shell">
      <?php if (!$isIndependenceFront): ?><aside class="poker-rail" aria-label="왼쪽 광고"><?php stimpack_web_ad('left'); ?></aside><?php endif; ?>
      <section id="poker-stage" aria-label="<?= $isIndependenceFront ? '독립전선 게임' : ($isAcarsPlay ? 'ACARS 게임' : '포커 게임') ?>">
        <button class="button secondary" id="poker-fullscreen-exit" type="button">전체화면 종료</button>
        <div id="notice" role="status"><div class="panel"><h1 id="heading">게임 실행 확인 중</h1><p id="detail">다른 STIMPACK 게임이 실행 중인지 확인합니다.</p><button id="retry" type="button" hidden>다시 확인</button><a href="/games/">게임 목록</a></div></div>
      </section>
      <?php if (!$isIndependenceFront): ?><aside class="poker-rail" aria-label="오른쪽 광고"><?php stimpack_web_ad('right'); ?></aside><?php endif; ?>
    </div>
    </section>
    <?php if (!$isIndependenceFront): stimpack_web_ads_init(); endif; ?>
    <script>window.stimpackGameLaunch=<?= $settings ?>;</script>
    <script src="/assets/js/game-session.js?v=<?= (int)filemtime(__DIR__.'/assets/js/game-session.js') ?>"></script>
    <script>
    (() => {
        const stage = document.getElementById('poker-stage');
        const enter = document.getElementById('poker-fullscreen');
        const exit = document.getElementById('poker-fullscreen-exit');
        const expanded = () => document.fullscreenElement === stage || stage.classList.contains('poker-expanded');
        const sync = () => {
            enter.setAttribute('aria-pressed', String(expanded()));
            enter.textContent = expanded() ? '전체화면 종료' : '전체화면';
        };
        const close = async () => {
            if (document.fullscreenElement === stage && document.exitFullscreen) {
                try { await document.exitFullscreen(); } catch (_) { return; }
            }
            stage.classList.remove('poker-expanded');
            document.documentElement.classList.remove('poker-expanded');
            sync();
        };
        enter.addEventListener('click', async () => {
            if (expanded()) { await close(); return; }
            if (!document.getElementById('game-frame')) return;
            if (stage.requestFullscreen && document.fullscreenEnabled) {
                try { await stage.requestFullscreen(); sync(); return; } catch (_) {}
            }
            // iPhone and other browsers without element fullscreen: expand in place.
            stage.classList.add('poker-expanded');
            document.documentElement.classList.add('poker-expanded');
            sync();
        });
        exit.addEventListener('click', close);
        document.addEventListener('fullscreenchange', sync);
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && expanded()) void close(); });
        window.addEventListener('pagehide', () => {
            stage.classList.remove('poker-expanded');
            document.documentElement.classList.remove('poker-expanded');
            sync();
        });
    })();
    </script>
    <?php require __DIR__ . '/includes/footer.php'; ?>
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
