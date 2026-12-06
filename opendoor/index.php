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
<section class="container" style="padding:64px 0;text-align:center">
    <div style="max-width:720px;margin:auto;padding:48px 20px;border:1px solid #b88c48;border-radius:20px;background:radial-gradient(ellipse at top,#30271c,#091723 75%);">
        <svg aria-hidden="true" width="80" height="96" viewBox="0 0 40 48" fill="none" style="color:#ffd38b"><path d="M7 44V4h26v40M7 4l20 7v33L7 44Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="22" cy="26" r="1.5" fill="currentColor"/></svg>
        <p style="color:#ffd38b;letter-spacing:.2em;font-weight:800">STIMPACK OPEN DOOR</p>
        <h1>이어가는 이야기</h1>
        <p>친구와 톡하듯, 모두가 함께 만드는 이야기.</p>
        <p>오픈도어를 준비하고 있습니다.</p>
        <a class="button secondary" href="/">GameLab 홈으로</a>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
