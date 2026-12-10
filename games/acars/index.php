<?php
declare(strict_types=1);
session_start();
header('Cache-Control: private, no-store');
$pageTitle = 'ACARS 항공사 경영';
require __DIR__ . '/../../includes/header.php';
$acarsLoggedIn = !empty($_SESSION['google_user']['sub']);
?>
<section class="container" style="max-width:980px;padding:40px 20px">
  <h1>✈ STIMPACK ACARS</h1>
  <p>실시간 세계지도에서 항공사를 설립하고 항공기를 구매하여 세계 노선을 운영하세요.</p>
  <p>개인키는 본인의 Google Drive 앱 전용 공간에 백업합니다. STIMPACK 서버에는 개인키를 저장하지 않습니다.</p>
  <?php if ($acarsLoggedIn): ?>
    <p>Google 로그인 완료</p>
    <div style="display:flex;flex-wrap:wrap;gap:12px;margin:20px 0;align-items:center">
      <a class="button primary" href="/games/acars/play/?cloud=start">✈ 게임 시작 · Google Drive 연결</a>
      <a class="button secondary" href="/games/acars/play/?cloud=restore">개인키 가져오기</a>
    </div>
    <p>별도 복구 암호 없이 동일한 Google 계정으로 개인키를 복구할 수 있습니다. Google 계정의 2단계 인증을 권장합니다.</p>
  <?php else: ?>
    <a class="button primary" href="/auth/google_login.php?return=%2Fgames%2Facars%2F">Google 로그인으로 시작</a>
  <?php endif; ?>
  <p><a href="https://github.com/anabelle/acars.pub" rel="noopener noreferrer">원본 ACARS · 오픈소스 라이선스</a></p>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
