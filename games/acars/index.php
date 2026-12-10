<?php
declare(strict_types=1);
session_start();
header('Cache-Control: private, no-store');
$pageTitle = 'ACARS 항공사 경영';
require __DIR__ . '/../../includes/header.php';
$acarsLoggedIn = !empty($_SESSION['google_user']['sub']);
?>
<style>
.acars-page{width:min(1180px,calc(100% - 32px));margin:32px auto 48px;color:#e7f2fc}
.acars-hero{position:relative;overflow:hidden;border:1px solid #284963;border-radius:20px;background:#0b2033;box-shadow:0 20px 55px #0004}
.acars-hero img{display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover}
.acars-body{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:24px;margin-top:24px;align-items:stretch}
.acars-info,.acars-account{padding:28px;border:1px solid #29465e;border-radius:16px;background:linear-gradient(145deg,#12283b,#0b1c2c)}
.acars-kicker{font-size:12px;font-weight:800;letter-spacing:.13em;color:#5ed7ff}
.acars-info h1{font-size:clamp(25px,3vw,36px);margin:10px 0 14px;line-height:1.2}
.acars-info p,.acars-account p{line-height:1.75;color:#b8cddd;margin:10px 0}
.acars-account h2{margin:12px 0;font-size:22px}
.acars-status{display:inline-flex;align-items:center;gap:8px;color:#86efac;font-size:14px;font-weight:700}
.acars-status.off{color:#facc80}
.acars-actions{display:grid;gap:10px;margin:20px 0 12px}
.acars-actions .button{width:100%;box-sizing:border-box;text-align:center;text-decoration:none;padding:12px 18px}
.acars-note{font-size:13px}
.acars-features{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:24px}
.acars-feature{border:1px solid #24445c;background:#0c2031;border-radius:14px;padding:20px}
.acars-feature .symbol{font-size:25px;display:block;margin-bottom:10px}
.acars-feature h3{font-size:16px;margin:0 0 8px;color:#edf7ff}
.acars-feature p{font-size:13px;color:#a9c0d2;line-height:1.65;margin:0}
.acars-source{font-size:13px;color:#91a8ba;margin-top:24px;line-height:1.7}
.acars-source a{color:#70d4fc;text-decoration:underline;text-underline-offset:3px}
@media(max-width:760px){.acars-page{margin:16px auto 28px}.acars-hero{border-radius:12px}.acars-body{grid-template-columns:1fr;gap:14px;margin-top:14px}.acars-account{order:-1}.acars-info,.acars-account{padding:20px}.acars-features{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}.acars-feature{padding:15px}.acars-feature p{font-size:12px}}
</style>
<section class="acars-page">
  <div class="acars-hero">
    <img src="/games/acars/cover.webp" width="1648" height="928" alt="STIMPACK ACARS — 세계 하늘을 연결하는 항공사 경영 게임" fetchpriority="high">
  </div>
  <div class="acars-body">
    <article class="acars-info">
      <span class="acars-kicker">REAL-TIME AIRLINE MANAGEMENT</span>
      <h1>STIMPACK ACARS</h1>
      <p>세계의 하늘을 연결하는 나만의 항공사를 만들어 보세요. 실제 공항을 거점으로 항공기를 구매하고 노선을 개설하며, 전 세계 플레이어들과 같은 지도에서 경쟁하는 실시간 항공사 경영 게임입니다.</p>
      <p>접속하지 않는 동안에도 항공기는 운항을 이어갑니다. 새로운 도시와 노선을 연결하며 항공사를 성장시켜 보세요.</p>
      <div style="margin-top:22px;padding-top:18px;border-top:1px solid #29465e">
        <h2 style="font-size:17px;color:#70d4fc;margin:0 0 10px">한글화 서비스 및 커뮤니티 안내</h2>
        <p>STIMPACK ACARS는 해외 오픈소스 게임을 한글화하여 국내 이용자에게 제공하는 서비스입니다. 번역이 부정확하거나 아직 한글화되지 않은 부분은 아래 전용 게시판에 제보해 주시면 확인 후 지속적으로 수정하겠습니다.</p>
        <p>항공사 경영에는 다양한 전략과 운영 노하우가 필요합니다. 같은 관심사를 가진 이용자들이 공략, 노선 정보, 운영 경험과 궁금한 점을 자유롭게 나눌 수 있도록 ACARS 전용 커뮤니티를 운영합니다.</p>
        <a href="#acars-community" style="color:#70d4fc;font-weight:700;text-decoration:underline;text-underline-offset:3px">한글화 제보 및 정보 공유하기</a>
      </div>
    </article>
    <section class="acars-account" aria-label="게임 시작 및 개인키 관리">
      <?php if ($acarsLoggedIn): ?>
        <span class="acars-status">● Google 로그인 완료</span>
        <h2>세계로 출발하세요</h2>
        <p>게임을 시작하면 Google Drive의 기존 개인키를 자동으로 불러옵니다. 신규 사용자는 개인키가 자동으로 생성됩니다.</p>
        <div class="acars-actions">
          <a class="button primary" href="/games/acars/play/?cloud=start" target="_top">✈ 게임 시작</a>
          <a class="button secondary" href="#acars-community">ACARS 커뮤니티</a>
        </div>
        <p class="acars-note">최초 이용 또는 권한 만료 시 Google Drive 접근 승인이 필요합니다.</p>
      <?php else: ?>
        <span class="acars-status off">● Google 로그인 필요</span>
        <h2>나만의 항공사 만들기</h2>
        <p>기존 게임렙 Google 계정으로 시작하세요.</p>
        <div class="acars-actions">
          <a class="button primary" href="/auth/google_login.php?return=%2Fgames%2Facars%2F">Google 로그인으로 시작</a>
          <a class="button secondary" href="#acars-community">ACARS 커뮤니티</a>
        </div>
      <?php endif; ?>
      <p class="acars-note">개인키는 본인의 Google Drive 앱 전용 공간에 백업되며 STIMPACK 서버에 저장되지 않습니다. 신규 백업은 별도 복구 암호 없이 이용할 수 있으므로 Google 계정의 2단계 인증을 권장합니다.</p>
    </section>
  </div>
  <div class="acars-features">
    <article class="acars-feature"><span class="symbol" aria-hidden="true">🌐</span><h3>실시간 세계지도</h3><p>전 세계 항공사와 같은 지도에서 운항하세요.</p></article>
    <article class="acars-feature"><span class="symbol" aria-hidden="true">✈️</span><h3>항공기 운영</h3><p>항공기를 도입하고 목적지에 맞춰 배치하세요.</p></article>
    <article class="acars-feature"><span class="symbol" aria-hidden="true">📍</span><h3>노선 개설</h3><p>공항을 연결하고 새로운 시장을 개척하세요.</p></article>
    <article class="acars-feature"><span class="symbol" aria-hidden="true">📈</span><h3>항공사 경영</h3><p>운항 수익과 비용을 관리하며 성장하세요.</p></article>
  </div>
  <p class="acars-source">오픈소스 기반 한국어 서비스 · <a href="https://github.com/anabelle/acars.pub" rel="noopener noreferrer">원본 ACARS 및 라이선스</a></p>
</section>
<?php require __DIR__ . '/guide.php'; ?>
<?php require __DIR__ . '/community-board.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
