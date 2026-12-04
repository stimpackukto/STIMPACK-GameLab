<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/devtest_mail.php';

/**
 * Self-hosted GameLab development tests; independent of Google Play programs.
 * The account key comes ONLY from the server-side, Google-verified OAuth session.
 */
function gamelab_devtest_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $user = $_SESSION['google_user'] ?? null;
    if (!is_array($user)) {
        return null;
    }
    $sub = trim((string)($user['sub'] ?? ''));
    $email = strtolower(trim((string)($user['email'] ?? '')));
    if ($sub === '' || strlen($sub) > 128 || $email === '' || strlen($email) > 254) {
        return null;
    }
    return ['sub' => $sub, 'email' => $email];
}

function gamelab_devtest_number(mixed $value, string $label, int $min, int $max): int
{
    $raw = trim((string)$value);
    if ($raw === '' || !ctype_digit($raw) || strlen($raw) > 8) {
        throw new RuntimeException($label . '은(는) 숫자로 입력해 주세요.');
    }
    $number = (int)$raw;
    if ($number < $min || $number > $max) {
        throw new RuntimeException($label . '은(는) ' . $min . '~' . $max . ' 범위로 입력해 주세요.');
    }
    return $number;
}

function gamelab_devtest_form_values(array $input): array
{
    $title = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $titleLen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
    $descriptionLen = function_exists('mb_strlen')
        ? mb_strlen($description, 'UTF-8') : strlen($description);
    if ($titleLen < 2 || $titleLen > 100) {
        throw new RuntimeException('앱 이름은 2~100자로 입력해 주세요.');
    }
    if ($descriptionLen < 10 || $descriptionLen > 2500) {
        throw new RuntimeException('앱 설명은 10~2500자로 입력해 주세요.');
    }
    $recruited = gamelab_devtest_number($input['recruited_count'] ?? '', '현재 모집 인원', 0, 100000);
    $target = gamelab_devtest_number($input['target_count'] ?? '', '목표 모집 인원', 1, 100000);
    $contactEmail = trim((string)($input['contact_email'] ?? ''));
    if (strlen($contactEmail) > 254 || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('테스터 신청 접수 이메일을 올바르게 입력해 주세요.');
    }
    $videoUrl = trim((string)($input['video_url'] ?? ''));
    if ($videoUrl !== '') {
        $host = parse_url($videoUrl, PHP_URL_HOST);
        $scheme = parse_url($videoUrl, PHP_URL_SCHEME);
        $host = is_string($host) ? strtolower($host) : '';
        $allowed = $host === 'youtu.be'
            || $host === 'youtube.com' || str_ends_with($host, '.youtube.com')
            || $host === 'tiktok.com' || str_ends_with($host, '.tiktok.com');
        if (strlen($videoUrl) > 500 || $scheme !== 'https' || !$allowed
            || !filter_var($videoUrl, FILTER_VALIDATE_URL)
            || parse_url($videoUrl, PHP_URL_USER) !== null
            || parse_url($videoUrl, PHP_URL_PASS) !== null) {
            throw new RuntimeException('영상 링크는 유튜브 또는 틱톡의 HTTPS 주소만 입력할 수 있습니다.');
        }
    }
    $playUrl = trim((string)($input['play_url'] ?? ''));
    if ($playUrl !== '') {
        $parts = parse_url($playUrl);
        $host = is_array($parts) ? strtolower((string)($parts['host'] ?? '')) : '';
        $path = is_array($parts) ? (string)($parts['path'] ?? '') : '';
        $isStorePage = $path === '/store/apps/details';
        $isTesterOptIn = preg_match('~^/apps/testing/[a-zA-Z0-9._-]+/?$~D', $path) === 1;
        if (strlen($playUrl) > 500 || !filter_var($playUrl, FILTER_VALIDATE_URL)
            || !is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
            || $host !== 'play.google.com' || isset($parts['user']) || isset($parts['pass'])
            || (!$isStorePage && !$isTesterOptIn)) {
            throw new RuntimeException('Google Play 앱 주소 또는 공식 테스터 참여 링크(HTTPS)만 입력해 주세요.');
        }
        if ($isStorePage) {
            parse_str((string)($parts['query'] ?? ''), $params);
            if (!isset($params['id']) || !is_string($params['id'])
                || preg_match('/^[a-zA-Z0-9._-]+$/D', $params['id']) !== 1) {
                throw new RuntimeException('Google Play 앱 주소에 올바른 앱 ID(id=...)가 있어야 합니다.');
            }
        }
    }
    $mode = (string)($input['participation_mode'] ?? '');
    if (!in_array($mode, ['group', 'email'], true)) {
        throw new RuntimeException('테스터 참여 방식을 선택해 주세요.');
    }
    $groupUrl = $mode === 'group' ? trim((string)($input['group_url'] ?? '')) : '';
    if ($mode === 'group' && $groupUrl === '') {
        throw new RuntimeException('Google 그룹 가입 주소를 입력해 주세요.');
    }
    if ($groupUrl !== '' && !preg_match('~^https://groups\.google\.com/g/([a-zA-Z0-9][a-zA-Z0-9._-]{0,199})/?$~D', $groupUrl, $groupMatch)) {
        throw new RuntimeException('Google 그룹 주소는 https://groups.google.com/g/그룹이름 형식으로 입력해 주세요.');
    }
    if ($groupUrl !== '') {
        $groupUrl = 'https://groups.google.com/g/' . $groupMatch[1];
        if ($playUrl === '') throw new RuntimeException('그룹 방식은 Google Play 주소 또는 테스트 참여 링크가 필요합니다.');
    }
    return [
        'group_url' => $groupUrl !== '' ? $groupUrl : null,
        'title' => $title,
        'description' => $description,
        'recruited_count' => $recruited,
        'target_count' => $target,
        'contact_email' => $contactEmail,
        'video_url' => $videoUrl !== '' ? $videoUrl : null,
        'play_url' => $playUrl !== '' ? $playUrl : null,
    ];
}

/**
 * A single safe image is stored under the web root in a fixed, non-executable
 * extension. Image paths are generated by the server, never supplied by POST.
 * Files are kept out of Git by the repository's uploads/ ignore rule.
 */
function gamelab_devtest_upload_image(?array $file): ?string
{
    if ($file === null) {
        return null;
    }
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('대표 이미지는 한 장만 선택해 주세요.');
    }
    if ((int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('이미지 업로드에 실패했습니다. 서버 업로드 제한을 확인해 주세요.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    $size = (int)($file['size'] ?? 0);
    if ($size < 1 || $size > 5 * 1024 * 1024 || !is_uploaded_file($tmp)) {
        throw new RuntimeException('이미지는 5MB 이하의 JPG, PNG, WEBP 파일만 등록할 수 있습니다.');
    }
    $imageInfo = @getimagesize($tmp);
    $mime = $imageInfo['mime'] ?? '';
    $fileMime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $width = (int)($imageInfo[0] ?? 0);
    $height = (int)($imageInfo[1] ?? 0);
    if (!isset($extensions[$mime]) || $fileMime !== $mime
        || $width < 1 || $height < 1 || $width > 8000 || $height > 8000
        || $width * $height > 25000000) {
        throw new RuntimeException('유효한 JPG, PNG, WEBP 이미지만 등록할 수 있습니다(최대 2,500만 화소).');
    }
    $directory = dirname(__DIR__) . '/uploads/devtest';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('이미지 저장 폴더를 만들 수 없습니다.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $directory . '/' . $name)) {
        throw new RuntimeException('이미지를 저장하지 못했습니다. 업로드 폴더 권한을 확인해 주세요.');
    }
    @chmod($directory . '/' . $name, 0644);
    return '/uploads/devtest/' . $name;
}

function gamelab_devtest_delete_image(?string $path): void
{
    if ($path === null || !preg_match('~^/uploads/devtest/[a-f0-9]{32}\\.(?:jpg|png|webp)$~D', $path)) {
        return;
    }
    $file = dirname(__DIR__) . $path;
    if (is_file($file)) {
        @unlink($file);
    }
}

function gamelab_devtest_active(PDO $db, string $sub): ?array
{
    $stmt = $db->prepare('
        SELECT p.id, p.title, p.status
        FROM gamelab_devtest_active_owners a
        INNER JOIN gamelab_devtest_projects p ON p.id = a.project_id
        WHERE a.owner_google_sub = ?
        LIMIT 1
    ');
    $stmt->execute([$sub]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function gamelab_devtest_counts(PDO $db): array
{
    $counts = ['recruiting' => 0, 'testing' => 0, 'completed' => 0];
    foreach ($db->query('SELECT status, COUNT(*) AS amount FROM gamelab_devtest_projects GROUP BY status') as $row) {
        if (array_key_exists((string)$row['status'], $counts)) {
            $counts[(string)$row['status']] = (int)$row['amount'];
        }
    }
    return $counts;
}

function gamelab_devtest_list(PDO $db, string $status): array
{
    if (!in_array($status, ['recruiting', 'testing', 'completed'], true)) {
        throw new RuntimeException('잘못된 테스트 상태입니다.');
    }
    $stmt = $db->prepare('
        SELECT id, owner_google_sub, title, description, recruited_count, target_count,
               contact_email, image_path, video_url, play_url, group_url, status, created_at, started_at, completed_at
        FROM gamelab_devtest_projects
        WHERE status = ?
        ORDER BY updated_at DESC, id DESC
        LIMIT 200
    ');
    $stmt->execute([$status]);
    return $stmt->fetchAll();
}

function gamelab_devtest_owned_project(PDO $db, int $id, string $sub, bool $lock = false): array
{
    $stmt = $db->prepare('
        SELECT id, owner_google_sub, owner_email, title, description, recruited_count, target_count,
               contact_email, image_path, video_url, play_url, group_url, status
        FROM gamelab_devtest_projects
        WHERE id = ? AND owner_google_sub = ?
        LIMIT 1' . ($lock ? ' FOR UPDATE' : '')
    );
    $stmt->execute([$id, $sub]);
    $project = $stmt->fetch();
    if ($project === false) {
        throw new RuntimeException('본인이 등록한 앱에서만 이 작업을 할 수 있습니다.');
    }
    return $project;
}

function gamelab_devtest_create(PDO $db, array $user, array $values): void
{
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('
            INSERT INTO gamelab_devtest_projects
            (owner_google_sub, owner_email, title, description, recruited_count, target_count,
             contact_email, image_path, video_url, play_url, group_url, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'recruiting\')
        ');
        $stmt->execute([
            $user['sub'], $user['email'], $values['title'], $values['description'],
            $values['recruited_count'], $values['target_count'],
            $values['contact_email'], $values['image_path'] ?? null, $values['video_url'], $values['play_url'], $values['group_url'],
        ]);
        $projectId = (int)$db->lastInsertId();
        // This unique lock is the authoritative one-active-app constraint.
        $lock = $db->prepare('
            INSERT INTO gamelab_devtest_active_owners (owner_google_sub, project_id)
            VALUES (?, ?)
        ');
        $lock->execute([$user['sub'], $projectId]);
        gamelab_devtest_consume_credit($db, $user['sub'], $projectId);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($error instanceof PDOException && (string)$error->getCode() === '23000') {
            throw new RuntimeException('이미 진행 중인 앱이 있습니다. 해당 테스트를 완료한 다음 등록할 수 있습니다.');
        }
        throw $error;
    }
}

function gamelab_devtest_edit(PDO $db, array $user, int $id, array $values): void
{
    $db->beginTransaction();
    try {
        $project = gamelab_devtest_owned_project($db, $id, $user['sub'], true);
        if ($project['status'] === 'completed') {
            throw new RuntimeException('완료된 테스트는 수정할 수 없습니다.');
        }
        $previousImage = $project['image_path'] !== null ? (string)$project['image_path'] : null;
        $imagePath = $values['image_path'] ?? $previousImage;
        if (!empty($values['remove_image'])) {
            $imagePath = null;
        }
        $stmt = $db->prepare('
            UPDATE gamelab_devtest_projects
            SET title = ?, description = ?, recruited_count = ?, target_count = ?,
                contact_email = ?, image_path = ?, video_url = ?, play_url = ?, group_url = ?
            WHERE id = ? AND owner_google_sub = ? AND status IN (\'recruiting\', \'testing\')
        ');
        $stmt->execute([
            $values['title'], $values['description'],
            $values['recruited_count'], $values['target_count'],
            $values['contact_email'], $imagePath, $values['video_url'], $values['play_url'], $values['group_url'], $id, $user['sub'],
        ]);
        $db->commit();
        if ($previousImage !== null && $previousImage !== $imagePath) {
            gamelab_devtest_delete_image($previousImage);
        }
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function gamelab_devtest_transition(PDO $db, array $user, int $id, string $action): void
{
    $expected = $action === 'start' ? 'recruiting' : ($action === 'complete' ? 'testing' : '');
    if ($expected === '') {
        throw new RuntimeException('허용되지 않은 상태 변경입니다.');
    }
    $db->beginTransaction();
    try {
        $project = gamelab_devtest_owned_project($db, $id, $user['sub'], true);
        if ($project['status'] !== $expected) {
            throw new RuntimeException('현재 단계에서는 해당 버튼을 사용할 수 없습니다.');
        }
        if ($action === 'start') {
            $stmt = $db->prepare('
                UPDATE gamelab_devtest_projects
                SET status = \'testing\', started_at = NOW()
                WHERE id = ? AND owner_google_sub = ? AND status = \'recruiting\'
            ');
        } else {
            $stmt = $db->prepare('
                UPDATE gamelab_devtest_projects
                SET status = \'completed\', completed_at = NOW()
                WHERE id = ? AND owner_google_sub = ? AND status = \'testing\'
            ');
        }
        $stmt->execute([$id, $user['sub']]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('상태 변경이 반영되지 않았습니다. 다시 확인해 주세요.');
        }
        if ($action === 'complete') {
            $lock = $db->prepare('
                DELETE FROM gamelab_devtest_active_owners
                WHERE owner_google_sub = ? AND project_id = ?
            ');
            $lock->execute([$user['sub'], $id]);
            if ($lock->rowCount() !== 1) {
                throw new RuntimeException('활성 등록 제한을 해제하지 못했습니다.');
            }
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}


/**
 * Website-only expression of interest. No Play Store enrollment is performed.
 * Mail target comes ONLY from the project owner's verified Google email saved
 * at project creation, never from a client-supplied recipient.
 */
function gamelab_devtest_join(PDO $db, array $viewer, int $projectId, string $applicantEmail): void
{
    $applicantEmail = trim($applicantEmail);
    if (strlen($applicantEmail) > 254 || strpbrk($applicantEmail, "\r\n") !== false
        || !filter_var($applicantEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('테스트에 참여할 이메일을 올바르게 입력해 주세요.');
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('
            SELECT id, title, owner_google_sub, owner_email, status, recruited_count, target_count, group_url
            FROM gamelab_devtest_projects WHERE id = ? LIMIT 1 FOR UPDATE
        ');
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        if ($project === false || !in_array($project['status'], ['recruiting', 'testing'], true)) {
            throw new RuntimeException('현재 진행 중인 앱만 신청할 수 있습니다.');
        }
        if (empty($project['group_url']) && (int)$project['recruited_count'] >= (int)$project['target_count']) {
            throw new RuntimeException('이 앱은 목표 모집 인원에 도달했습니다.');
        }
        if (hash_equals((string)$project['owner_google_sub'], (string)$viewer['sub'])) {
            throw new RuntimeException('본인이 등록한 앱에는 테스트 참여 신청을 할 수 없습니다.');
        }

        $recipient = strtolower(trim((string)$project['owner_email']));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)
            || strpbrk($recipient, "\r\n") !== false) {
            throw new RuntimeException('앱 등록자의 인증 이메일을 확인할 수 없습니다.');
        }

        $ownerConfirmToken = bin2hex(random_bytes(32));
        $ownerConfirmHash = hash('sha256', $ownerConfirmToken);
        $insert = $db->prepare('
            INSERT INTO gamelab_devtest_applications
                (project_id, applicant_google_sub, applicant_email, owner_confirm_token_hash)
            VALUES (?, ?, ?, ?)
        ');
        try {
            $insert->execute([$projectId, $viewer['sub'], $applicantEmail, $ownerConfirmHash]);
        } catch (PDOException $error) {
            if ((string)$error->getCode() === '23000') {
                throw new RuntimeException('이 앱에는 이미 참여 신청한 기록이 있습니다.');
            }
            throw $error;
        }
        $applicationId = (int)$db->lastInsertId();
        $projectTitle = trim((string)$project['title']);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }

    // The emailed secret is the confirmation credential. No Google account
    // session is required. GET only renders a page; an explicit button POST
    // records confirmation so mail link previews cannot grant registration rights.
    $safeTitle = str_replace(["\r", "\n"], ' ', $projectTitle);
    $confirmUrl = 'https://stimpack.pe.kr/test/confirm.php?application_id='
        . $applicationId . '&token=' . $ownerConfirmToken;
    $subjectText = '[STIMPACK GAME LAB] 개발테스트 참여 신청: ' . $safeTitle;
    $body = "STIMPACK GAME LAB 개발테스트 참여 신청\n\n"
        . "앱: " . $safeTitle . "\n"
        . "테스트 참여 희망 이메일: " . $applicantEmail . "\n"
        . "신청일시: " . date('Y-m-d H:i:s') . "\n\n"
        . "이메일 하단의 오너 확인 링크를 열고 확인 버튼을 누르면 로그인 없이 참여 확인이 기록됩니다.\n"
        . $confirmUrl . "\n\n"
        . "이 메일은 STIMPACK 인증 SMTP 계정에서 발송되었습니다.\n"
        . "실제 홈페이지 상호 테스트 참여를 확인한 경우에만 오너 확인을 눌러 주세요. 확인 1회는 홈페이지 앱 등록 권한 1회가 됩니다. Google Play 등록/설치와는 별개입니다.\n"
        . "신청자에게 위 이메일로 참여 방법을 안내해 주세요.\n";
    $escTitle = htmlspecialchars($safeTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escEmail = htmlspecialchars($applicantEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escConfirmUrl = htmlspecialchars($confirmUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $htmlBody = '<!doctype html><html lang="ko"><head><meta charset="UTF-8"></head>'
        . '<body style="font-family:Arial,\'Malgun Gothic\',sans-serif;color:#142c40;line-height:1.65">'
        . '<div style="max-width:560px;margin:auto;padding:24px;border:1px solid #d6e4ee;border-radius:12px">'
        . '<h2 style="margin-top:0">STIMPACK GAME LAB 개발테스트 참여 신청</h2>'
        . '<p><strong>앱:</strong> ' . $escTitle . '<br>'
        . '<strong>테스트 참여 희망 이메일:</strong> ' . $escEmail . '<br>'
        . '<strong>신청일시:</strong> ' . date('Y-m-d H:i:s') . '</p>'
        . '<p>참여자와 테스트 진행 여부를 확인한 뒤 아래 버튼을 눌러 주세요. 확인 시 홈페이지 앱 등록 권한 1회가 부여됩니다.</p>'
        . '<p style="margin:24px 0"><a href="' . $escConfirmUrl
        . '" style="display:inline-block;background:#028be3;color:#fff;padding:12px 24px;border-radius:9px;text-decoration:none;font-weight:bold">오너 확인</a></p>'
        . '<p style="color:#526a7a;font-size:13px">확인 시 홈페이지 참여 실적이 기록됩니다. '
        . 'Google Play 테스터 등록이나 앱 설치는 자동으로 처리되지 않습니다.</p>'
        . '<p style="color:#526a7a;font-size:12px;overflow-wrap:anywhere">버튼이 열리지 않으면 주소를 복사하세요: '
        . '<a href="' . $escConfirmUrl . '">' . $escConfirmUrl . '</a></p>'
        . '</div></body></html>';
    try {
        gamelab_devtest_send_smtp_mail($recipient, $subjectText, $body, $htmlBody);
    } catch (Throwable $error) {
        // SMTP rejected this send; release the unique application lock so
        // the tester can try again after the mail service is repaired.
        try {
            $remove = $db->prepare('
                DELETE FROM gamelab_devtest_applications
                WHERE id = ? AND mail_sent_at IS NULL
            ');
            $remove->execute([$applicationId]);
        } catch (Throwable $cleanupError) {
            error_log('[GAME LAB DEVTEST] failed to clean up SMTP request: ' . $cleanupError->getMessage());
        }
        error_log('[GAME LAB DEVTEST] SMTP delivery request failed, project #' . $projectId);
        if ($error instanceof RuntimeException) {
            throw $error;
        }
        throw new RuntimeException('테스터 신청 이메일 발송 중 오류가 발생했습니다.');
    }
    error_log('[GAME LAB DEVTEST] SMTP accepted project #' . $projectId
        . ' application #' . $applicationId . ' (recipient delivery unconfirmed)');
    try {
        $mark = $db->prepare('
            UPDATE gamelab_devtest_applications
            SET mail_sent_at = NOW() WHERE id = ?
        ');
        $mark->execute([$applicationId]);
    } catch (Throwable $error) {
        // The mail server already accepted the message; do not report
        // submission failure or encourage duplicate notification attempts.
        error_log('[GAME LAB DEVTEST] mail accepted but timestamp update failed: ' . $error->getMessage());
    }
}

/**
 * Confirm one request by possession of the secret sent to the original owner
 * email. The SHA-256 digest is the only part persisted in the database.
 * Replaying a valid confirmation is harmless and does not rewrite the date.
 * @return bool true when newly confirmed, false when already confirmed
 */
function gamelab_devtest_confirm_token(PDO $db, int $applicationId, string $token): bool
{
    if ($applicationId < 1 || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
        throw new RuntimeException('확인 링크가 올바르지 않습니다.');
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('
            SELECT project_id, owner_confirm_token_hash, owner_confirmed_at
            FROM gamelab_devtest_applications
            WHERE id = ? LIMIT 1 FOR UPDATE
        ');
        $stmt->execute([$applicationId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);

        $savedHash = is_array($application) ? (string)($application['owner_confirm_token_hash'] ?? '') : '';
        if ($savedHash === '' || !hash_equals($savedHash, hash('sha256', $token))) {
            throw new RuntimeException('유효하지 않은 확인 링크입니다.');
        }

        $isNew = $application['owner_confirmed_at'] === null;
        if ($isNew) {
            $update = $db->prepare('
                UPDATE gamelab_devtest_applications
                SET owner_confirmed_at = NOW()
                WHERE id = ? AND owner_confirmed_at IS NULL
            ');
            $update->execute([$applicationId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('오너 확인을 기록하지 못했습니다. 다시 시도해 주세요.');
            }
            // Count each newly confirmed email application once, atomically.
            // Completed projects remain immutable; pending confirmations can still be acknowledged.
            $increment = $db->prepare('
                UPDATE gamelab_devtest_projects
                SET recruited_count = recruited_count + 1
                WHERE id = ? AND (group_url IS NULL OR group_url = \'\') AND status IN (\'recruiting\', \'testing\')
            ');
            $increment->execute([(int)$application['project_id']]);
        }
        $db->commit();
        return $isNew;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

/** A confirmed application can fund exactly one registration. */
function gamelab_devtest_available_credits(PDO $db, string $sub): int
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM gamelab_devtest_applications a
        JOIN gamelab_devtest_projects p ON p.id = a.project_id
        LEFT JOIN gamelab_devtest_registration_uses u ON u.application_id = a.id
        WHERE a.applicant_google_sub = ? AND p.owner_google_sub <> a.applicant_google_sub
          AND a.owner_confirmed_at IS NOT NULL AND u.application_id IS NULL');
    $stmt->execute([$sub]);
    return (int)$stmt->fetchColumn();
}

function gamelab_devtest_consume_credit(PDO $db, string $sub, int $projectId): void
{
    // Called inside create() transaction, after the unique active-owner lock.
    $stmt = $db->prepare('SELECT a.id FROM gamelab_devtest_applications a
        JOIN gamelab_devtest_projects p ON p.id = a.project_id
        LEFT JOIN gamelab_devtest_registration_uses u ON u.application_id = a.id
        WHERE a.applicant_google_sub = ? AND p.owner_google_sub <> a.applicant_google_sub
          AND a.owner_confirmed_at IS NOT NULL AND u.application_id IS NULL
        ORDER BY a.id LIMIT 1 FOR UPDATE');
    $stmt->execute([$sub]);
    $id = $stmt->fetchColumn();
    if ($id === false) {
        throw new RuntimeException('등록 권한이 없습니다. 다른 앱 테스트에 참여하고 오너 확인을 받아 주세요.');
    }
    $insert = $db->prepare('INSERT INTO gamelab_devtest_registration_uses (application_id, registered_project_id) VALUES (?, ?)');
    $insert->execute([(int)$id, $projectId]);
}

function gamelab_devtest_review_text(mixed $value, bool $allowEmpty = false): string
{
    if (!is_string($value)) throw new RuntimeException('의견을 올바르게 입력해 주세요.');
    $body = trim($value);
    $length = function_exists('mb_strlen') ? mb_strlen($body, 'UTF-8') : strlen($body);
    if ((!$allowEmpty && $length < 1) || $length > 2000) {
        throw new RuntimeException('의견은 1~2000자로 입력해 주세요.');
    }
    return $body;
}


/**
 * Private feedback only. No public reviews, no registration credit, and no
 * sender email disclosure. The recipient is the app's verified owner.
 */
function gamelab_devtest_send_feedback(PDO $db, array $viewer, int $projectId, mixed $input): void
{
    $body = gamelab_devtest_review_text($input);
    $stmt = $db->prepare('SELECT title, owner_google_sub, owner_email FROM gamelab_devtest_projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$project || hash_equals((string)$project['owner_google_sub'], $viewer['sub'])) {
        throw new RuntimeException('다른 개발자의 앱에만 피드백을 보낼 수 있습니다.');
    }
    $recipient = trim((string)$project['owner_email']);
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || strpbrk($recipient, "\r\n") !== false) {
        throw new RuntimeException('앱 소유자의 인증 이메일을 확인할 수 없습니다.');
    }
    // Serialize reservations per account, even across PHP sessions.
    $lockName = 'devtest_fb_' . substr(hash('sha256', $viewer['sub']), 0, 48);
    $lock = $db->prepare('SELECT GET_LOCK(?, 3)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) {
        throw new RuntimeException('피드백 처리 중입니다. 잠시 후 다시 시도해 주세요.');
    }
    try {
        $stmt = $db->prepare('SELECT COUNT(*) FROM gamelab_devtest_feedback_mail
            WHERE sender_google_sub = ? AND created_at >= NOW() - INTERVAL 24 HOUR');
        $stmt->execute([$viewer['sub']]);
        if ((int)$stmt->fetchColumn() >= 10) {
            throw new RuntimeException('피드백은 24시간에 최대 10회 보낼 수 있습니다.');
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM gamelab_devtest_feedback_mail
            WHERE sender_google_sub = ? AND project_id = ? AND created_at >= NOW() - INTERVAL 10 MINUTE');
        $stmt->execute([$viewer['sub'], $projectId]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException('같은 앱에는 10분에 한 번 피드백을 보낼 수 있습니다.');
        }
        $stmt = $db->prepare('INSERT INTO gamelab_devtest_feedback_mail (project_id, sender_google_sub) VALUES (?, ?)');
        $stmt->execute([$projectId, $viewer['sub']]);
        $mailId = (int)$db->lastInsertId();
    } finally {
        $release = $db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
    $title = str_replace(["\r", "\n"], ' ', (string)$project['title']);
    $subject = '[STIMPACK GAME LAB] 테스트 피드백: ' . $title;
    $plain = "STIMPACK GAME LAB 비공개 테스트 피드백\n\n앱: " . $title
        . "\n\n" . $body . "\n\n이 의견은 홈페이지 로그인 사용자가 보낸 비공개 피드백입니다.";
    $receivedAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul')))->format('Y.m.d H:i') . ' (KST)';
    $projectUrl = 'https://stimpack.pe.kr/test/#devtest-project-' . $projectId;
    $plain .= "\n\n접수 번호: FB-" . $mailId . "\n접수 일시: " . $receivedAt
        . "\n개발테스트 센터: " . $projectUrl . "\n\nSTIMPACK GAME LAB | 개발자와 테스터가 함께 만드는 공간";
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeTitle = $escape($title);
    $safeBody = nl2br($escape($body), false);
    $safeDate = $escape($receivedAt);
    $safeUrl = $escape($projectUrl);
    $reference = 'FB-' . $mailId;
    // Table layout and inline styles keep the template compatible with Gmail
    // and mobile email clients without remote images or external fonts.
    $html = <<<HTML
<!doctype html>
<html lang="ko">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>STIMPACK GAME LAB 테스트 피드백</title></head>
<body style="margin:0;padding:0;background-color:#edf2f7;color:#172b43;font-family:Arial,'Malgun Gothic',sans-serif;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#edf2f7;">등록하신 앱에 새로운 비공개 테스트 피드백이 도착했습니다.</div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#edf2f7" style="background-color:#edf2f7;">
<tr><td align="center" style="padding:32px 12px;">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;border:1px solid #dbe4ed;border-radius:16px;background-color:#ffffff;">
<tr><td bgcolor="#0b2035" style="padding:26px 30px;border-radius:15px 15px 0 0;border-bottom:4px solid #159fe4;color:#ffffff;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="font-size:23px;font-weight:800;letter-spacing:0.5px;color:#ffffff;">STIM<span style="color:#55c7ff;">PACK</span><span style="font-size:15px;font-weight:600;color:#b7d4ea;"> &nbsp;GAME LAB</span></td></tr>
<tr><td style="padding-top:9px;font-size:10px;letter-spacing:2px;color:#90b5d0;">PRIVATE DEVELOPMENT TEST CENTER</td></tr></table>
</td></tr>
<tr><td style="padding:32px 28px 30px;">
<span style="display:inline-block;border-radius:20px;background-color:#e6f4ff;color:#086da7;font-size:11px;font-weight:bold;padding:7px 12px;letter-spacing:0.6px;">DEVELOPER NOTIFICATION</span>
<h1 style="margin:17px 0 12px;font-size:25px;line-height:1.4;letter-spacing:-0.7px;color:#102b45;">새로운 테스트 피드백이 도착했습니다.</h1>
<p style="margin:0 0 24px;font-size:14px;line-height:1.8;color:#52677c;">개발자님, 등록하신 앱에 새로운 개선 의견이 접수되었습니다. 아래 내용을 확인하시고 앱 개선에 참고해 주세요.</p>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #dbe7f0;border-radius:10px;background-color:#f5f9fc;">
<tr><td style="padding:18px 20px 12px;font-size:11px;font-weight:bold;letter-spacing:1.2px;color:#58758f;">APPLICATION / 대상 앱</td></tr>
<tr><td style="padding:0 20px 16px;font-size:17px;line-height:1.6;font-weight:bold;color:#102b45;overflow-wrap:anywhere;">{$safeTitle}</td></tr>
<tr><td style="border-top:1px solid #dbe7f0;padding:13px 20px;font-size:12px;line-height:1.8;color:#52677c;">접수 번호 &nbsp;<strong style="color:#183a58;">{$reference}</strong><br>접수 일시 &nbsp;{$safeDate}</td></tr>
</table>
<p style="margin:26px 0 10px;font-size:12px;font-weight:bold;letter-spacing:1px;color:#315875;">TEST FEEDBACK / 피드백 내용</p>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #dce7f0;border-left:4px solid #159fe4;background-color:#f8fafc;border-radius:8px;table-layout:fixed;"><tr><td style="padding:20px;font-size:15px;line-height:1.9;color:#243d54;overflow-wrap:anywhere;word-break:break-word;">{$safeBody}</td></tr></table>
<p style="margin:20px 0 24px;font-size:12px;line-height:1.8;color:#64788c;">이 피드백은 STIMPACK 로그인 사용자가 전달한 비공개 의견입니다. 홈페이지에는 공개되지 않으며, 발신자의 이메일 주소는 제공되지 않습니다.</p>
<table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td bgcolor="#087ec3" style="border-radius:8px;"><a href="{$safeUrl}" style="display:inline-block;padding:14px 23px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;border-radius:8px;">개발테스트 센터 바로가기 &#8594;</a></td></tr></table>
</td></tr>
<tr><td bgcolor="#f4f7fa" style="padding:23px 28px;border-top:1px solid #e0e8ef;border-radius:0 0 15px 15px;">
<p style="margin:0 0 8px;font-size:13px;font-weight:bold;color:#183a58;">STIMPACK GAME LAB</p>
<p style="margin:0 0 12px;font-size:12px;line-height:1.8;color:#64788c;">개발자와 테스터가 함께 만드는 더 나은 앱.<br>본 메일은 개발테스트 센터에서 자동 발송한 알림입니다.</p>
<a href="https://stimpack.pe.kr/" style="font-size:12px;color:#0874b5;text-decoration:none;">stimpack.pe.kr</a>
</td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
    try {
        gamelab_devtest_send_smtp_mail($recipient, $subject, $plain, $html);
    } catch (Throwable $error) {
        // Keep attempted deliveries in the rate-limit log to prevent SMTP abuse.
        error_log('[GAME LAB DEVTEST] feedback SMTP failure, delivery #' . $mailId);
        throw new RuntimeException('피드백 이메일 발송에 실패했습니다. 잠시 후 다시 시도해 주세요.');
    }
    try {
        $stmt = $db->prepare('UPDATE gamelab_devtest_feedback_mail SET sent_at = NOW() WHERE id = ?');
        $stmt->execute([$mailId]);
    } catch (Throwable $error) {
        // SMTP already accepted the message; do not cause a duplicate retry.
        error_log('[GAME LAB DEVTEST] feedback sent timestamp update failed, delivery #' . $mailId);
    }
}
