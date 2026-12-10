<?php
declare(strict_types=1);
if (!isset($acarsLoggedIn)) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/includes/db.php';
$boardPage = max(1, (int)($_GET['board_page'] ?? 1));
$boardPosts = [];
$boardTotal = 0;
$boardError = false;
try {
    $boardDb = gamelab_db();
    $boardCount = $boardDb->prepare('SELECT COUNT(*) FROM gamelab_community_posts WHERE category = ?');
    $boardCount->execute(['ACARS']);
    $boardTotal = (int)$boardCount->fetchColumn();
    $boardPage = min($boardPage, max(1, (int)ceil($boardTotal / 15)));
    $boardStmt = $boardDb->prepare('SELECT id,title,user_name,is_admin,view_count,created_at FROM gamelab_community_posts WHERE category = :category ORDER BY id DESC LIMIT :lim OFFSET :off');
    $boardStmt->bindValue(':category', 'ACARS');
    $boardStmt->bindValue(':lim', 15, PDO::PARAM_INT);
    $boardStmt->bindValue(':off', ($boardPage - 1) * 15, PDO::PARAM_INT);
    $boardStmt->execute();
    $boardPosts = $boardStmt->fetchAll();
} catch (Throwable $e) {
    $boardError = true;
    error_log('[acars-board] list failed');
}
?>
<style>
#acars-community{scroll-margin-top:105px}
.acars-board{width:min(1180px,calc(100% - 32px));margin:0 auto 48px;color:#e7f2fc}
.acars-board-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.acars-board-head h2{font-size:25px;margin:0 0 5px}
.acars-board-head p{margin:0;color:#a9c0d2;font-size:14px}
.acars-board .community-board{margin:0}
.acars-board-pages{display:flex;gap:12px;justify-content:center;align-items:center;margin:20px 0}
.acars-board-pages a{color:#70d4fc;padding:8px}
</style>
<section class="acars-board" id="acars-community">
  <div class="acars-board-head">
    <div><h2>ACARS 커뮤니티</h2><p>항공사 운영 팁, 공략, 질문, 한글화 오류 및 개선 의견을 공유하세요. · 전체 <?= number_format($boardTotal) ?>개</p></div>
    <a class="button primary small" href="<?= $acarsLoggedIn ? '/community/write.php?category=ACARS' : '/auth/google_login.php?return=%2Fgames%2Facars%2F' ?>"><?= $acarsLoggedIn ? '새글 +' : 'Google 로그인' ?></a>
  </div>
  <div class="community-board">
    <div class="community-board-head"><span>분류</span><span>제목</span><span>작성자</span><span>조회</span><span>날짜</span></div>
    <?php if ($boardError): ?>
      <div class="community-empty">게시글을 불러오지 못했습니다.</div>
    <?php elseif (!$boardPosts): ?>
      <div class="community-empty">아직 등록된 글이 없습니다. 첫 이야기를 남겨 주세요.</div>
    <?php else: foreach ($boardPosts as $item): ?>
      <article class="community-row">
        <div><span class="community-category">ACARS</span></div>
        <div class="community-main"><h2><a class="community-title-link" href="/community/view.php?id=<?= (int)$item['id'] ?>"><?= e((string)$item['title']) ?></a></h2></div>
        <div class="community-author"><?= !empty($item['is_admin']) ? '개발자' : e((string)$item['user_name']) ?></div>
        <div class="community-views"><?= number_format((int)$item['view_count']) ?></div>
        <time><?= e(date('Y.m.d', strtotime((string)$item['created_at']))) ?></time>
      </article>
    <?php endforeach; endif; ?>
  </div>
  <?php if ($boardTotal > 15): ?>
    <nav class="acars-board-pages" aria-label="ACARS 게시판 페이지">
      <?php if ($boardPage > 1): ?><a href="?board_page=<?= $boardPage - 1 ?>#acars-community">이전</a><?php endif; ?>
      <span><?= $boardPage ?> / <?= (int)ceil($boardTotal / 15) ?></span>
      <?php if ($boardPage * 15 < $boardTotal): ?><a href="?board_page=<?= $boardPage + 1 ?>#acars-community">다음</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
