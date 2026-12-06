<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/admin.php';
require_once dirname(__DIR__) . '/includes/devtest.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    exit('잘못된 앱 번호입니다.');
}
$viewer = gamelab_devtest_user();
$error = '';
$title = '';
$content = '';
$logs = [];
$ready = false;
try {
    $db = gamelab_db();
    $stmt = $db->prepare('SELECT id, title, owner_google_sub, status FROM gamelab_devtest_projects WHERE id = ?');
    $stmt->execute([$id]);
    $project = $stmt->fetch();
    if (!$project) {
        http_response_code(404);
        exit('등록된 앱을 찾을 수 없습니다.');
    }
    $isOwner = $viewer !== null && hash_equals((string)$project['owner_google_sub'], $viewer['sub']);
    $canWrite = $isOwner && $project['status'] !== 'completed';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$canWrite || !gamelab_verify_csrf((string)($_POST['csrf'] ?? ''))) {
            http_response_code(403);
            exit('앱 소유자만 개발일지를 작성할 수 있습니다.');
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200 || $content === '' || mb_strlen($content, 'UTF-8') > 10000) {
            $error = '제목은 1~200자, 내용은 1~10,000자로 작성해 주세요.';
        } else {
            $stmt = $db->prepare("INSERT INTO gamelab_devtest_logs (project_id,title,content)
                SELECT id, ?, ? FROM gamelab_devtest_projects
                WHERE id = ? AND owner_google_sub = ? AND status IN ('recruiting','testing')");
            $stmt->execute([$title, $content, $id, $viewer['sub']]);
            if ($stmt->rowCount() !== 1) {
                http_response_code(403);
                exit('작성 권한이 없거나 완료된 테스트입니다.');
            }
            header('Location: /test/devlog.php?id=' . $id . '&saved=1', true, 303);
            exit;
        }
    }
    $page = max(1, min(100000, (int)($_GET['page'] ?? 1)));
    $stmt = $db->prepare('SELECT title, content, created_at FROM gamelab_devtest_logs WHERE project_id = ? ORDER BY id DESC LIMIT 21 OFFSET ?');
    $stmt->bindValue(1, $id, PDO::PARAM_INT);
    $stmt->bindValue(2, ($page - 1) * 20, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();
    $hasNext = count($logs) > 20;
    $logs = array_slice($logs, 0, 20);
    $ready = true;
} catch (Throwable $ex) {
    error_log('[devtest-devlog] ' . $ex->getMessage());
    $error = '개발일지를 불러오거나 저장하지 못했습니다. 관리자에게 문의해 주세요.';
}
$pageTitle = '개발일지' . (isset($project['title']) ? ' · ' . $project['title'] : '');
require dirname(__DIR__) . '/includes/header.php';
?>
<style>
.devtest-log-card{padding:22px;margin:16px 0;border:1px solid #35536d;border-radius:14px;background:#102337;overflow-wrap:anywhere}
.devtest-log-card h2{margin:0 0 12px;font-size:20px}
.devtest-log-card time{color:#a8bfd3;font-size:13px}
.devtest-log-card p{line-height:1.7;white-space:pre-wrap}
.devtest-log-form label{display:block;margin:14px 0 6px;font-weight:700}
.devtest-log-form input,.devtest-log-form textarea{box-sizing:border-box;width:100%;padding:12px;border:1px solid #45627b;border-radius:8px;background:#0b1c2e;color:#fff;font:inherit}
.devtest-log-form textarea{min-height:180px;resize:vertical}
.devtest-log-buttons{display:flex;flex-wrap:wrap;gap:10px;margin:16px 0}
</style>
<section class="subhero">
    <div class="container">
        <p class="section-kicker">DEV LOG</p>
        <h1><?= e((string)($project['title'] ?? '앱')) ?> 개발일지</h1>
        <p>앱 개발 과정, 업데이트 및 버그 수정 내용을 확인할 수 있습니다.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="devtest-log-buttons">
            <a class="button secondary" href="/test/?tab=<?= isset($project['status']) && $project['status'] === 'completed' ? 'completed' : 'progress' ?>#devtest-project-<?= (int)$id ?>">테스트 목록</a>
            <?php if ($ready && $canWrite): ?><a class="button primary" href="#write-log">개발일지 작성</a><?php endif; ?>
        </div>
        <?php if ($error !== ''): ?><div class="notice-box" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($ready): ?>
            <?php if (($_GET['saved'] ?? '') === '1'): ?><div class="notice-box">개발일지가 등록되었습니다.</div><?php endif; ?>
            <?php if ($canWrite): ?>
                <form id="write-log" class="devtest-log-card devtest-log-form" method="post" action="/test/devlog.php?id=<?= (int)$id ?>">
                    <h2>개발일지 작성</h2>
                    <input type="hidden" name="csrf" value="<?= e(gamelab_csrf_token()) ?>">
                    <label for="log-title">제목</label>
                    <input id="log-title" name="title" maxlength="200" required value="<?= e($title) ?>" placeholder="업데이트 제목">
                    <label for="log-content">내용</label>
                    <textarea id="log-content" name="content" maxlength="10000" required placeholder="변경 사항, 버그 수정, 향후 개발 계획 등"><?= e($content) ?></textarea>
                    <div class="devtest-log-buttons"><button class="button primary" type="submit">등록</button></div>
                </form>
            <?php endif; ?>
            <?php if (!$logs): ?><div class="notice-box">아직 등록된 개발일지가 없습니다.</div><?php endif; ?>
            <?php foreach ($logs as $log): ?>
                <article class="devtest-log-card">
                    <h2><?= e((string)$log['title']) ?></h2>
                    <time><?= e((string)$log['created_at']) ?></time>
                    <p><?= e((string)$log['content']) ?></p>
                </article>
            <?php endforeach; ?>
            <nav class="devtest-log-buttons" aria-label="개발일지 페이지">
                <?php if ($page > 1): ?><a class="button secondary" href="?id=<?= (int)$id ?>&amp;page=<?= $page - 1 ?>">이전</a><?php endif; ?>
                <?php if ($hasNext): ?><a class="button secondary" href="?id=<?= (int)$id ?>&amp;page=<?= $page + 1 ?>">다음</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
