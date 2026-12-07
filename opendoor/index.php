<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$openDoorEmail = (string) ($_SESSION['google_user']['email'] ?? $_SESSION['user']['email'] ?? $_SESSION['google_email'] ?? $_SESSION['email'] ?? '');
$isOpenDoorAdmin = ($_SESSION['gamelab_admin'] ?? false) === true
    || strcasecmp(trim($openDoorEmail), 'esotarsound@gmail.com') === 0;
header('Cache-Control: private, no-store');
if (!$isOpenDoorAdmin) {
    http_response_code(403);
    exit('오픈도어는 현재 개발 중입니다. 운영자만 접근할 수 있습니다.');
}

$pageTitle = '오픈도어 · 이어가는 이야기';
require __DIR__ . '/../includes/header.php';
?>
<?php
// 화면 검토용 예시 데이터. 실제 게시물 및 통계가 아닙니다.
$stories = [
 ['판타지','잊혀진 왕국의 문','백 년 전, 하룻밤 사이에 사라진 왕국이 있었다. 사람들은 그곳이 전설에 불과하다고 믿었지만, 어느 날 나는 할아버지가 남긴 낡은 지도에서 왕국으로 향하는 길을 발견했다. 지도에 표시된 숲을 찾아갔을 때, 아무것도 없어야 할 자리에 오래된 돌문이 서 있었다.','문 너머에서 누군가 내 이름을 불렀다.','♜','castle'],
];
$entries = [
 ['푸른바람','푸','#365b80','오래된 지도에 없던 왕국의 문이 다시 모습을 드러냈다.','오전 9:10', [['별바라기','시작부터 궁금해지네요.']]],
 ['별빛연금술사','별','#705681','문에는 희미하게 빛나는 문양이 새겨져 있었다. 가까이 다가가자 낯선 소리가 들려왔다.','오전 9:18', [['달빛여행자','문양이 무슨 뜻일까요?'],['푸른바람','다음 이야기가 기대됩니다.']]],
 ['그림자여행자','그','#405e64','나는 조심스럽게 손을 뻗었다. 문이 저절로 열리기 시작했다.','오전 9:25', []],
 ['달빛여행자','달','#786044','문 너머에서 누군가 내 이름을 불렀다.','오전 9:32', [['별바라기','여기서 반전이 나오나요?']]],
];

// Local SVG assets only. Store the returned relative path on each future
// persisted story entry, never on the account and never regenerate on read.
function od_avatar_pool(): array {
    $pool = [];
    foreach (['adventurer', 'lorelei', 'notionists', 'bottts'] as $style) {
        foreach (glob(__DIR__ . '/assets/avatars/' . $style . '/*.svg') ?: [] as $file) {
            if (is_file($file) && preg_match('/^[a-zA-Z0-9_-]+\.svg$/D', basename($file))) {
                $pool[] = $style . '/' . basename($file);
            }
        }
    }
    sort($pool, SORT_STRING);
    return $pool;
}
function od_pick_entry_avatar(array $pool): ?string {
    return $pool ? $pool[random_int(0, count($pool) - 1)] : null;
}
$avatarPool = od_avatar_pool();
// Preview entries are not persisted posts; use stable per-entry selection
// so refreshing the preview does not reroll their portraits.
foreach ($entries as $i => &$entry) {
    $entry[6] = $avatarPool ? $avatarPool[hexdec(substr(hash('sha256', 'opendoor-preview-entry-' . $i), 0, 7)) % count($avatarPool)] : null;
}
unset($entry);
?>
<style>
.od{--gold:#f5ca7e;--line:#28475d;--muted:#a8bccd;color:#eef5fa;padding-bottom:48px}
.od *{box-sizing:border-box}
.od-hero{overflow:hidden;min-height:285px;background:radial-gradient(ellipse at 75% 50%,#594124 0%,#122638 36%,#071420 75%);border-bottom:1px solid #34516a;display:flex;align-items:center}
.od-hero-inner{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:32px 0}
.od-kicker{color:var(--gold);font-size:12px;font-weight:800;letter-spacing:.2em}
.od-hero h1{font-family:Georgia,serif;color:var(--gold);font-size:clamp(42px,6vw,82px);line-height:1;margin:12px 0;text-shadow:0 0 30px #b47b3b70}
.od-hero h2{font-size:26px;margin:0 0 16px;color:#ffe2aa}
.od-hero p{color:#d3dfe9;margin:0;line-height:1.7}
.od-door{width:clamp(90px,24vw,280px);height:auto;flex:none;filter:drop-shadow(0 0 22px #ffbd5360)}
.od-main{padding-top:24px}
.od-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:18px}
.od-tabs{display:flex;gap:8px;flex-wrap:wrap}
.od button{font:inherit;cursor:pointer}
.od-tab{background:#0b1e2d;color:#c9d8e5;border:1px solid var(--line);border-radius:999px;padding:10px 16px;font-size:14px!important;font-weight:700!important}
.od-tab[aria-selected=true]{background:#159cdb;color:#061522;border-color:#40c1ff}
.od-capacity{color:var(--gold);font-weight:800;font-size:16px}
.od-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:24px;margin-top:22px}
.od-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.od-heading h2{font-size:22px;margin:0}
.od-preview{font-size:12px;color:var(--gold);border:1px solid #7a623e;border-radius:6px;padding:5px 8px}
.od-list{display:grid;gap:12px}
.od-card{display:flex;gap:24px;align-items:flex-start;min-width:0;padding:20px;border:1px solid var(--line);border-radius:14px;background:linear-gradient(110deg,#10283b,#0a1c2a)}
.od-art{width:36%;min-height:220px;flex:none;border-radius:10px;display:grid;place-items:center;font-size:54px;color:#ffe4ae;text-shadow:0 0 24px #ffd28f90}
.od-art.castle{background:radial-gradient(ellipse at 70% 20%,#d9a473,#354c7d 55%,#14223c)}
.od-copy{flex:1;min-width:0}
.od-copy h3{font-size:clamp(22px,2.5vw,32px);margin:8px 0 14px}
.od-copy p{font-size:16px;line-height:1.7;margin:0 0 16px;color:#c8d9e6}
.od-genre{font-size:12px;color:#92d8ff;font-weight:700}
.od-latest{font-size:15px;color:var(--muted);background:#071722;border-radius:8px;padding:8px 10px;line-height:1.5}
.od-latest span{color:var(--gold);font-size:11px;margin-right:8px}
.od-side{display:flex;flex-direction:column;gap:16px}
.od-panel{border:1px solid var(--line);border-radius:14px;background:#0c2130;padding:18px}
.od-panel h3{font-size:17px;margin:0 0 14px}
.od-panel p,.od-panel li{color:#bbcfdd;font-size:14px;line-height:1.7}
.od-panel ul{padding-left:19px;margin:0}
.od-slots{display:grid;grid-template-columns:1fr;gap:7px;margin:16px 0}
.od-slots span{height:34px;border:1px solid #bda167;border-radius:7px;background:#392e20;display:grid;place-items:center;color:var(--gold)}
.od-start{width:100%;border:1px solid #806c49;background:#332e26;color:#d2bd92;border-radius:10px;padding:12px;cursor:not-allowed!important;font-weight:700!important}
.od-empty{padding:35px 15px;text-align:center;border:1px dashed var(--line);border-radius:12px;color:var(--muted)}
.od [hidden]{display:none!important}
.od button:focus-visible,.od input:focus-visible{outline:2px solid #f5ca7e;outline-offset:3px}
@media(max-width:900px){.od-layout{grid-template-columns:1fr}.od-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.od-hero{min-height:210px}.od-hero h2{font-size:20px}.od-hero-inner{gap:8px}.od-hero p{font-size:13px}.od-card{gap:12px;align-items:flex-start}.od-art{width:76px;min-height:84px;font-size:32px}.od-copy h3{font-size:17px}.od-copy p{font-size:13px}.od-side{grid-template-columns:1fr}.od-heading h2{font-size:18px}.od-tab{padding:8px 12px}.od-latest{font-size:12px}}
 
.od-thread{margin-top:24px;border:1px solid var(--line);border-radius:14px;background:#0a1c2a;padding:20px}
.od-thread-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:16px;border-bottom:1px solid var(--line);margin-bottom:24px}
.od-thread-head h2{font-size:20px;margin:0}
.od-thread-head small,.od-meta{font-size:12px;color:var(--muted)}
.od-message{display:flex;align-items:flex-start;gap:12px;margin:0 0 22px}
.od-avatar{width:44px;height:44px;flex:none;border-radius:50%;display:grid;place-items:center;font-weight:800;color:#fff}
.od-message-content{flex:1;min-width:0}
.od-author{display:flex;align-items:center;gap:8px;margin:0 0 7px;font-size:14px;font-weight:700}
.od-sequence{font-size:11px;color:#8cb4cc;font-weight:400}
.od-bubble{position:relative;width:fit-content;max-width:100%;background:#193447;border:1px solid #34566e;border-radius:4px 14px 14px 14px;padding:13px 17px;font-size:15px;line-height:1.75;white-space:pre-wrap;overflow-wrap:anywhere}
.od-message:nth-child(even) .od-bubble{background:#203b43;border-color:#385a60}
.od-reaction{display:flex;align-items:center;gap:12px;margin-top:5px}
.od-comments{font-size:13px;color:var(--gold)}
.od-comments summary{cursor:pointer;width:fit-content;padding:6px 0}
.od-comments ul{list-style:none;margin:5px 0 0;padding:10px 13px;background:#081722;border:1px solid var(--line);border-radius:10px;color:#c9d8e5}
.od-comments li+li{margin-top:8px}
.od-comments b{color:#9fd0ec;margin-right:8px;font-size:12px}
.od-compose{border-top:1px solid var(--line);padding-top:18px;margin-top:20px}
.od-compose textarea{display:block;width:100%;min-height:82px;resize:vertical;background:#081722;border:1px solid var(--line);border-radius:10px;padding:12px;color:#dce9f2;font:inherit}
.od-compose-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px}
.od-compose-actions button{padding:10px 18px;border-radius:8px;background:#28516a;color:#d1e4ef;border:1px solid #37647e;cursor:not-allowed!important}
@media(max-width:600px){.od-thread{padding:12px}.od-avatar{width:34px;height:34px}.od-message{gap:8px}.od-bubble{padding:10px 12px;font-size:14px}.od-thread-head h2{font-size:17px}}
.od-intro-label{color:var(--gold);font-size:13px;font-weight:700;margin:0 0 8px}
.od-copy .od-intro{line-height:1.85;overflow-wrap:anywhere}
.od-copy .od-join-hint{font-size:13px;color:#a8bccd;line-height:1.65;margin:0 0 14px}
.od-avatar{overflow:hidden}
.od-avatar img{display:block;width:100%;height:100%;object-fit:cover}

.od-serial{border-color:#80643d;background:linear-gradient(150deg,#20272e,#0c2130 52%);min-width:0}
.od-serial-kicker{font-size:10px;font-weight:800;letter-spacing:.13em;color:var(--gold);margin-bottom:8px}
.od-serial h3{font-size:20px;color:var(--gold);margin:0 0 8px}
.od-serial .od-serial-desc{font-size:13px;margin:0 0 15px}
.od-serial-cover{height:144px;border-radius:10px;background:radial-gradient(ellipse at 65% 22%,#ac8851,#354c70 45%,#101b2c 85%);border:1px solid #8b7349;display:grid;place-items:center;color:#ffe3ab;font-size:52px;text-shadow:0 0 25px #ffd28f90}
.od-serial h4{font-size:18px;line-height:1.4;margin:14px 0 7px;color:#fff0d5}
.od-serial-preview{font-size:11px;color:var(--muted)}
.od-episodes{display:grid;gap:8px;margin-top:12px}
.od-episode{display:flex;gap:12px;align-items:center;padding:12px 10px;background:#091a28;border:1px solid #304655;border-radius:8px}
.od-episode-number{color:var(--gold);font-weight:800;font-size:14px;flex:none}
.od-episode strong{font-size:14px;font-weight:600;display:block;overflow-wrap:anywhere}
.od-episode small{font-size:11px;color:var(--muted);display:block;margin-top:3px}
.od-serial .od-serial-note{font-size:12px;margin:14px 0 0;padding-top:12px;border-top:1px solid #304655}
@media(max-width:900px){.od-serial{grid-column:1/-1}}

/* Story-specific stationary backdrop; content remains in the normal page flow. */
.od-thread{position:relative;isolation:isolate;background:#0a1c2a;overflow:clip}
.od-thread::before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background-image:linear-gradient(180deg,rgba(5,15,24,.66),rgba(5,15,24,.38) 48%,rgba(5,15,24,.73)),var(--od-thread-art),var(--od-thread-fallback);background-size:cover;background-position:center;background-attachment:fixed}
.od-thread[data-story-theme="castle"]{--od-thread-art:url('/opendoor/assets/images/thread-lost-kingdom.webp');--od-thread-fallback:url('/opendoor/assets/images/thread-lost-kingdom.svg')}
.od-thread .od-bubble{background:rgba(19,43,61,.86);border-color:rgba(177,207,225,.3);backdrop-filter:blur(5px);color:#f4f8fc}
.od-thread .od-message:nth-child(even) .od-bubble{background:rgba(26,53,57,.86);border-color:rgba(177,207,225,.3)}
.od-thread .od-author,.od-thread h2{color:#fff;text-shadow:0 1px 4px #071019}
.od-thread .od-meta,.od-thread-head small{color:#d7e2ea;text-shadow:0 1px 4px #071019}
.od-thread .od-compose textarea,.od-thread .od-comments ul{background:rgba(8,23,34,.86)}
@media(max-width:900px),(hover:none){.od-thread::before{position:sticky;display:block;top:0;height:min(100svh,850px);margin-bottom:calc(-1 * min(100svh,850px));background-attachment:scroll}.od-thread{overflow:visible}.od-thread::before{border-radius:12px}.od-thread-head,.od-messages,.od-compose{position:relative}}

/* Main OpenDoor banner: local artwork with a readable text overlay. */
.od-hero{background-color:#071420;background-image:linear-gradient(90deg,rgba(5,15,25,.96) 0%,rgba(5,15,25,.83) 32%,rgba(5,15,25,.27) 68%,rgba(5,15,25,.13) 100%),url('/opendoor/assets/images/opendoor-banner.webp');background-size:cover;background-position:center 49%;background-repeat:no-repeat}
.od-hero .od-door{display:none}
.od-hero-inner>div{max-width:650px}
@media(max-width:600px){.od-hero{background-position:60% center;background-image:linear-gradient(90deg,rgba(5,15,25,.88),rgba(5,15,25,.42)),url('/opendoor/assets/images/opendoor-banner.webp')}}
</style>
<div class="od">
<section class="od-hero"><div class="container od-hero-inner">
<div><div class="od-kicker">STIMPACK · COMMUNITY PROJECT</div><h1>OPEN DOOR</h1><h2>이어가는 이야기</h2><p>친구와 톡하듯, 모두가 함께 만드는 이야기.<br>당신의 한마디가 새로운 이야기를 엽니다.</p></div>
<svg class="od-door" viewBox="0 0 180 180" aria-hidden="true"><defs><radialGradient id="od-index-glow"><stop stop-color="#ffd583" stop-opacity=".6"/><stop offset="1" stop-color="#ffd583" stop-opacity="0"/></radialGradient><linearGradient id="od-index-light" x2="0" y2="1"><stop stop-color="#fff9d7"/><stop offset="1" stop-color="#d38a38"/></linearGradient></defs><circle cx="90" cy="88" r="86" fill="url(#od-index-glow)"/><path d="M47 143V62a43 43 0 0 1 86 0v81Z" fill="#201a17" stroke="#d9aa62" stroke-width="7"/><path d="M55 143V62a35 35 0 0 1 70 0v81Z" fill="url(#od-index-light)"/><path d="M59 142V48L30 63v94Z" fill="#523421" stroke="#d9aa62" stroke-width="3"/><path d="M36 69l17-9v34l-17 7Zm0 40 17-9v33l-17 11Z" fill="none" stroke="#d9aa62"/><circle cx="51" cy="99" r="3" fill="#fff0b4"/><path d="M29 157h112M43 162h88" stroke="#ffd88a" stroke-width="2" stroke-linecap="round"/></svg>
</div></section>
<section class="container od-main">
<div class="od-toolbar"><div class="od-tabs" role="tablist" aria-label="이야기 목록"><button type="button" class="od-tab" role="tab" aria-selected="true" data-tab="active">이야기 광장</button><button type="button" class="od-tab" role="tab" aria-selected="false" data-tab="finished">완결 작품</button><button type="button" class="od-tab" role="tab" aria-selected="false" data-tab="mine">나의 이야기</button></div><div class="od-capacity">진행 중 이야기 예시 1 / 1</div></div>
<div class="od-layout"><div>
<div class="od-heading"><h2 id="od-list-title">현재 이어가는 이야기</h2><span class="od-preview">관리자 시안 · 예시 데이터</span></div>
<div class="od-list"><?php foreach ($stories as $story): ?><article class="od-card" data-genre="<?= e($story[0]) ?>" data-title="<?= e($story[1]) ?>"><div class="od-art <?= e($story[5]) ?>" aria-hidden="true"><?= e($story[4]) ?></div><div class="od-copy"><span class="od-genre"><?= e($story[0]) ?> · 진행 중 예시</span><h3><?= e($story[1]) ?></h3><div class="od-intro-label">이야기의 시작</div><p class="od-intro"><?= e($story[2]) ?></p><p class="od-join-hint">당신이라면 이 이야기의 다음 장면을 어떻게 이어가겠습니까? 아래 이야기를 읽고 자유롭게 참여해 보세요.</p><div class="od-latest"><span>마지막 이야기</span><?= e($story[3]) ?></div></div></article><?php endforeach; ?></div>
<section class="od-thread" id="od-thread" data-story-theme="<?= e($stories[0][5]) ?>" aria-label="이어가는 이야기">
    <div class="od-thread-head"><h2>이야기 이어가기</h2><small>이야기 <?= count($entries) ?>개 · 예시</small></div>
    <div class="od-messages">
        <?php foreach ($entries as $i => $entry): ?>
        <article class="od-message">
            <div class="od-avatar" style="background:<?= e($entry[2]) ?>" aria-hidden="true"><?php if ($entry[6] !== null): ?><img src="/opendoor/assets/avatars/<?= e($entry[6]) ?>" alt="" width="44" height="44" loading="lazy" decoding="async"><?php else: ?><?= e($entry[1]) ?><?php endif; ?></div>
            <div class="od-message-content">
                <div class="od-author"><?= e($entry[0]) ?> <span class="od-sequence">#<?= str_pad((string)($i+1),3,'0',STR_PAD_LEFT) ?></span></div>
                <div class="od-bubble"><?= e($entry[3]) ?></div>
                <div class="od-reaction"><span class="od-meta"><?= e($entry[4]) ?></span>
                    <details class="od-comments"><summary>💬 댓글 <?= count($entry[5]) ?></summary>
                        <ul><?php if (!$entry[5]): ?><li>아직 댓글이 없습니다.</li><?php endif; ?>
                        <?php foreach ($entry[5] as $comment): ?><li><b><?= e($comment[0]) ?></b><?= e($comment[1]) ?></li><?php endforeach; ?></ul>
                        <p class="od-meta">댓글 작성 기능 준비 중</p>
                    </details>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="od-compose">
        <textarea disabled aria-label="다음 이야기 작성" placeholder="다음 이야기를 이어주세요…"></textarea>
        <div class="od-compose-actions"><span class="od-meta">계정당 하루 1회 · 작성 기능 준비 중</span><button type="button" disabled>이야기 이어가기</button></div>
    </div>
</section>
<div class="od-empty" id="od-empty" hidden>표시할 이야기가 없습니다.</div>
</div><aside class="od-side">
<section class="od-panel od-serial" aria-labelledby="od-serial-title">
    <div class="od-serial-kicker">OPEN DOOR · SERIAL STORY</div>
    <h3 id="od-serial-title">오픈도어 연재관</h3>
    <p class="od-serial-desc">모두가 이어가는 이야기를 모아 한 편의 소설로 연재합니다.</p>
    <div class="od-serial-cover" aria-hidden="true"><span>♜</span></div>
    <h4><?= e($stories[0][1]) ?></h4>
    <span class="od-serial-preview">연재 구성 예시</span>
    <div class="od-episodes">
        <?php foreach (['사라진 왕국','할아버지의 지도','숲속의 돌문'] as $episodeIndex => $episodeTitle): ?>
        <div class="od-episode">
            <span class="od-episode-number"><?= $episodeIndex + 1 ?>화</span>
            <div><strong><?= e($episodeTitle) ?></strong><small>미공개 · 예시</small></div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="od-serial-note">이어쓰기 내용을 취합하여 운영자가 정리한 작품을 순차적으로 공개합니다. 연재 중에도 원본 이야기는 계속 이어집니다.</p>
</section>

<div class="od-panel"><h3>새 이야기 시작</h3><p>한 번에 하나의 이야기만 진행합니다. 현재 이야기가 종결되면 새로운 이야기를 시작할 수 있습니다.</p><div class="od-slots" aria-label="이야기 한 자리 사용 중"><span>현재 이야기 진행 중</span></div><button class="od-start" type="button" disabled>새 이야기 시작 · 진행 중</button><p>등록 기능은 준비 중입니다.</p></div>
<div class="od-panel"><h3>오픈도어 이용 안내</h3><ul><li>정식 공개 후 누구나 이야기 열람.</li><li>로그인 계정당 하루 한 번 이어쓰기.</li><li>각 이야기 말풍선에 댓글 참여.</li><li>시간 경과로 강제 종결하지 않습니다.</li></ul></div>
<div class="od-panel"><h3>모두가 공동 작가입니다</h3><p>누군가 남긴 이야기에 당신의 한마디를 더하세요. 다음 이야기는 누구도 예측할 수 없습니다.</p><p>현재 관리자 화면 시안입니다. 등록, 이어쓰기, 댓글 및 종결 기능은 아직 연결되지 않았습니다.</p></div>
</aside></div></section></div>
<script>
(function(){
var root=document.querySelector('.od'),tab='active';
var tabs=root.querySelectorAll('.od-tab'),cards=root.querySelectorAll('.od-card'),empty=root.querySelector('#od-empty');
function render(){root.querySelector('#od-thread').hidden=tab!=='active';var count=0;cards.forEach(function(card){var show=tab==='active';card.hidden=!show;if(show)count++;});empty.hidden=count>0;empty.textContent='아직 등록된 이야기가 없습니다.';root.querySelector('#od-list-title').textContent=tab==='active'?'지금 이어지고 있는 이야기':tab==='finished'?'완결 작품':'나의 이야기';}
tabs.forEach(function(button){button.addEventListener('click',function(){tab=button.dataset.tab;tabs.forEach(function(b){b.setAttribute('aria-selected',String(b===button));});render();});});
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
