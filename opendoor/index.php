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
 ['판타지','잊혀진 왕국의 문','오래된 지도에 없던 왕국의 문이 다시 모습을 드러냈다.','문 너머에서 누군가 내 이름을 불렀다.','♜','castle'],
 ['미스터리','비가 그친 골목','비가 그친 골목에서 누군가 남긴 쪽지를 발견했다.','오늘 밤, 다시 만나자.','☂','mystery'],
 ['로맨스','그해, 여름 바다에서','우연히 만난 너와의 여름. 그날의 약속은 아직도 유효할까?','멀리서 익숙한 목소리가 들렸다.','♡','romance'],
 ['SF','마지막 항해','지구를 떠난 인류의 마지막 함선.','관측 화면에 알 수 없는 신호가 나타났다.','✦','space'],
 ['일상','고양이가 있는 작은 마을','이 마을의 고양이들은 무언가를 알고 있는 것 같다.','고양이는 나를 따라오라는 듯 뒤돌아봤다.','☾','village'],
];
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
.od-tabs,.od-filters{display:flex;gap:8px;flex-wrap:wrap}
.od button{font:inherit;cursor:pointer}
.od-tab,.od-filter{background:#0b1e2d;color:#c9d8e5;border:1px solid var(--line);border-radius:999px;padding:10px 16px;font-size:14px!important;font-weight:700!important}
.od-tab[aria-selected=true],.od-filter[aria-pressed=true]{background:#159cdb;color:#061522;border-color:#40c1ff}
.od-capacity{color:var(--gold);font-weight:800;font-size:16px}
.od-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:24px;margin-top:22px}
.od-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.od-heading h2{font-size:22px;margin:0}
.od-preview{font-size:12px;color:var(--gold);border:1px solid #7a623e;border-radius:6px;padding:5px 8px}
.od-filters{margin-bottom:15px}
.od-search{display:block;width:100%;background:#091a28;color:#eef5fa;border:1px solid var(--line);border-radius:10px;padding:12px 14px;font:inherit;margin-bottom:16px}
.od-list{display:grid;gap:12px}
.od-card{display:flex;gap:18px;align-items:center;min-width:0;padding:12px;border:1px solid var(--line);border-radius:14px;background:linear-gradient(110deg,#10283b,#0a1c2a)}
.od-art{width:148px;min-height:128px;flex:none;border-radius:10px;display:grid;place-items:center;font-size:54px;color:#ffe4ae;text-shadow:0 0 24px #ffd28f90}
.od-art.castle{background:radial-gradient(ellipse at 70% 20%,#d9a473,#354c7d 55%,#14223c)}
.od-art.mystery{background:radial-gradient(ellipse at 50% 35%,#b68b50,#253849 45%,#101a27)}
.od-art.romance{background:linear-gradient(160deg,#8b6292,#db9474 48%,#31476c)}
.od-art.space{background:radial-gradient(ellipse at 75% 25%,#85b7e4,#23426c 40%,#080e26)}
.od-art.village{background:radial-gradient(ellipse at 70% 20%,#d7cb81,#3d655c 45%,#162f38)}
.od-copy{flex:1;min-width:0}
.od-copy h3{font-size:21px;margin:4px 0 8px}
.od-copy p{font-size:14px;line-height:1.6;margin:0 0 8px;color:#c8d9e6}
.od-genre{font-size:12px;color:#92d8ff;font-weight:700}
.od-latest{font-size:13px;color:var(--muted);background:#071722;border-radius:8px;padding:8px 10px;line-height:1.5}
.od-latest span{color:var(--gold);font-size:11px;margin-right:8px}
.od-side{display:flex;flex-direction:column;gap:16px}
.od-panel{border:1px solid var(--line);border-radius:14px;background:#0c2130;padding:18px}
.od-panel h3{font-size:17px;margin:0 0 14px}
.od-panel p,.od-panel li{color:#bbcfdd;font-size:14px;line-height:1.7}
.od-panel ul{padding-left:19px;margin:0}
.od-slots{display:grid;grid-template-columns:repeat(5,1fr);gap:7px;margin:16px 0}
.od-slots span{height:34px;border:1px solid #bda167;border-radius:7px;background:#392e20;display:grid;place-items:center;color:var(--gold)}
.od-start{width:100%;border:1px solid #806c49;background:#332e26;color:#d2bd92;border-radius:10px;padding:12px;cursor:not-allowed!important;font-weight:700!important}
.od-empty{padding:35px 15px;text-align:center;border:1px dashed var(--line);border-radius:12px;color:var(--muted)}
.od [hidden]{display:none!important}
.od button:focus-visible,.od input:focus-visible{outline:2px solid #f5ca7e;outline-offset:3px}
@media(max-width:900px){.od-layout{grid-template-columns:1fr}.od-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.od-hero{min-height:210px}.od-hero h2{font-size:20px}.od-hero-inner{gap:8px}.od-hero p{font-size:13px}.od-card{gap:12px;align-items:flex-start}.od-art{width:76px;min-height:84px;font-size:32px}.od-copy h3{font-size:17px}.od-copy p{font-size:13px}.od-side{grid-template-columns:1fr}.od-heading h2{font-size:18px}.od-tab,.od-filter{padding:8px 12px}.od-latest{font-size:12px}}
</style>
<div class="od">
<section class="od-hero"><div class="container od-hero-inner">
<div><div class="od-kicker">STIMPACK · COMMUNITY PROJECT</div><h1>OPEN DOOR</h1><h2>이어가는 이야기</h2><p>친구와 톡하듯, 모두가 함께 만드는 이야기.<br>당신의 한마디가 새로운 이야기를 엽니다.</p></div>
<svg class="od-door" viewBox="0 0 180 180" aria-hidden="true"><defs><radialGradient id="od-index-glow"><stop stop-color="#ffd583" stop-opacity=".6"/><stop offset="1" stop-color="#ffd583" stop-opacity="0"/></radialGradient><linearGradient id="od-index-light" x2="0" y2="1"><stop stop-color="#fff9d7"/><stop offset="1" stop-color="#d38a38"/></linearGradient></defs><circle cx="90" cy="88" r="86" fill="url(#od-index-glow)"/><path d="M47 143V62a43 43 0 0 1 86 0v81Z" fill="#201a17" stroke="#d9aa62" stroke-width="7"/><path d="M55 143V62a35 35 0 0 1 70 0v81Z" fill="url(#od-index-light)"/><path d="M59 142V48L30 63v94Z" fill="#523421" stroke="#d9aa62" stroke-width="3"/><path d="M36 69l17-9v34l-17 7Zm0 40 17-9v33l-17 11Z" fill="none" stroke="#d9aa62"/><circle cx="51" cy="99" r="3" fill="#fff0b4"/><path d="M29 157h112M43 162h88" stroke="#ffd88a" stroke-width="2" stroke-linecap="round"/></svg>
</div></section>
<section class="container od-main">
<div class="od-toolbar"><div class="od-tabs" role="tablist" aria-label="이야기 목록"><button type="button" class="od-tab" role="tab" aria-selected="true" data-tab="active">이야기 광장</button><button type="button" class="od-tab" role="tab" aria-selected="false" data-tab="finished">완결 작품</button><button type="button" class="od-tab" role="tab" aria-selected="false" data-tab="mine">나의 이야기</button></div><div class="od-capacity">진행 중 이야기 예시 5 / 5</div></div>
<div class="od-layout"><div>
<div class="od-heading"><h2 id="od-list-title">지금 이어지고 있는 이야기</h2><span class="od-preview">관리자 시안 · 예시 데이터</span></div>
<div class="od-filters" aria-label="장르 필터"><?php foreach (['전체','판타지','미스터리','로맨스','SF','일상'] as $genre): ?><button type="button" class="od-filter" aria-pressed="<?= $genre === '전체' ? 'true' : 'false' ?>" data-genre="<?= e($genre) ?>"><?= e($genre) ?></button><?php endforeach; ?></div>
<input class="od-search" id="od-search" type="search" placeholder="이야기 제목 검색" aria-label="이야기 제목 검색">
<div class="od-list"><?php foreach ($stories as $story): ?><article class="od-card" data-genre="<?= e($story[0]) ?>" data-title="<?= e($story[1]) ?>"><div class="od-art <?= e($story[5]) ?>" aria-hidden="true"><?= e($story[4]) ?></div><div class="od-copy"><span class="od-genre"><?= e($story[0]) ?> · 진행 중 예시</span><h3><?= e($story[1]) ?></h3><p><?= e($story[2]) ?></p><div class="od-latest"><span>마지막 이야기</span><?= e($story[3]) ?></div></div></article><?php endforeach; ?></div>
<div class="od-empty" id="od-empty" hidden>표시할 이야기가 없습니다.</div>
</div><aside class="od-side">
<div class="od-panel"><h3>새 이야기 시작</h3><p>동시에 진행할 수 있는 이야기는 최대 5개입니다.</p><div class="od-slots" aria-label="예시 슬롯 5개 모두 사용 중"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div><button class="od-start" type="button" disabled>새 이야기 시작 · 빈자리 없음</button><p>등록 기능은 준비 중입니다.</p></div>
<div class="od-panel"><h3>오픈도어 이용 안내</h3><ul><li>정식 공개 후 누구나 이야기 열람.</li><li>로그인 계정당 하루 한 번 이어쓰기.</li><li>각 이야기 말풍선에 댓글 참여.</li><li>시간 경과로 강제 종결하지 않습니다.</li></ul></div>
<div class="od-panel"><h3>모두가 공동 작가입니다</h3><p>누군가 남긴 이야기에 당신의 한마디를 더하세요. 다음 이야기는 누구도 예측할 수 없습니다.</p><p>현재 관리자 화면 시안입니다. 등록, 상세 보기, 댓글 및 종결 기능은 아직 연결되지 않았습니다.</p></div>
</aside></div></section></div>
<script>
(function(){
var root=document.querySelector('.od'),tab='active',genre='전체';
var tabs=root.querySelectorAll('.od-tab'),filters=root.querySelectorAll('.od-filter'),cards=root.querySelectorAll('.od-card'),search=root.querySelector('#od-search'),empty=root.querySelector('#od-empty');
function render(){var query=search.value.trim().toLowerCase(),count=0;cards.forEach(function(card){var show=tab==='active'&&(genre==='전체'||card.dataset.genre===genre)&&card.dataset.title.toLowerCase().includes(query);card.hidden=!show;if(show)count++;});empty.hidden=count>0;empty.textContent=tab==='active'?'검색 결과가 없습니다.':'아직 등록된 이야기가 없습니다.';root.querySelector('#od-list-title').textContent=tab==='active'?'지금 이어지고 있는 이야기':tab==='finished'?'완결 작품':'나의 이야기';}
tabs.forEach(function(button){button.addEventListener('click',function(){tab=button.dataset.tab;tabs.forEach(function(b){b.setAttribute('aria-selected',String(b===button));});render();});});
filters.forEach(function(button){button.addEventListener('click',function(){genre=button.dataset.genre;filters.forEach(function(b){b.setAttribute('aria-pressed',String(b===button));});render();});});search.addEventListener('input',render);
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
