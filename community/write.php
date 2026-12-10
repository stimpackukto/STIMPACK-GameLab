<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/admin.php';
require_once dirname(__DIR__) . '/includes/db.php';

$categories = ['게임', '앱', '개발', '버그·제안', '자유'];
if (($_GET['category'] ?? '') === 'ACARS') {
    $categories = ['ACARS'];
}

$isAdmin = gamelab_is_admin();
if ($isAdmin && $categories !== ['ACARS']) {
    array_unshift($categories, '공지');
}

$googleUser = $_SESSION['google_user'] ?? [];

$googleSub = trim((string)($googleUser['sub'] ?? ''));
$userEmail = strtolower(trim((string)(
    $googleUser['email']
    ?? $_SESSION['google_email']
    ?? ''
)));
$userName = trim((string)($googleUser['name'] ?? ''));

$isLoggedIn = $userEmail !== '';

if ($userName === '' && $userEmail !== '') {
    $parts = explode('@', $userEmail);
    $userName = (string)($parts[0] ?? '사용자');
}

$identitySub = $googleSub !== ''
    ? $googleSub
    : ($userEmail !== '' ? 'email:' . hash('sha256', $userEmail) : '');

$formCategory = trim((string)($_POST['category'] ?? $_GET['category'] ?? '자유'));
$formTitle = trim((string)($_POST['title'] ?? ''));
$formContent = trim((string)($_POST['content'] ?? ''));
$formLinkUrl = trim((string)($_POST['link_url'] ?? ''));
$error = '';
$uploadedDiskPaths = [];

function community_cleanup_uploaded_images(array $paths): void
{
    foreach ($paths as $path) {
        if (is_string($path) && $path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}

function community_load_image_resource(string $tmp, string $mime)
{
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        return @imagecreatefromjpeg($tmp);
    }

    if ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        return @imagecreatefrompng($tmp);
    }

    if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        return @imagecreatefromwebp($tmp);
    }

    return false;
}

function community_apply_jpeg_orientation($image, string $tmp)
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }

    $exif = @exif_read_data($tmp);
    $orientation = (int)($exif['Orientation'] ?? 1);

    if ($orientation === 3) {
        $rotated = @imagerotate($image, 180, 0);
    } elseif ($orientation === 6) {
        $rotated = @imagerotate($image, -90, 0);
    } elseif ($orientation === 8) {
        $rotated = @imagerotate($image, 90, 0);
    } else {
        return $image;
    }

    if ($rotated !== false) {
        imagedestroy($image);
        return $rotated;
    }

    return $image;
}

function community_store_uploaded_images(array $files): array
{
    if (
        !isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])
        || !is_array($files['name'])
    ) {
        return [[], []];
    }

    if (!function_exists('imagewebp')) {
        throw new RuntimeException(
            '서버의 PHP GD WebP 지원이 필요합니다. 관리자에게 문의해주세요.'
        );
    }

    $indexes = [];
    foreach ($files['name'] as $index => $name) {
        $error = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_NO_FILE && trim((string)$name) !== '') {
            $indexes[] = $index;
        }
    }

    if (count($indexes) > 5) {
        throw new RuntimeException('이미지는 한 글에 최대 5장까지 첨부할 수 있습니다.');
    }

    if ($indexes === []) {
        return [[], []];
    }

    $root = dirname(__DIR__);
    $relativeDir = '/uploads/community/' . date('Y/m');
    $diskDir = $root . $relativeDir;

    if (!is_dir($diskDir) && !mkdir($diskDir, 0755, true) && !is_dir($diskDir)) {
        throw new RuntimeException('이미지 저장 폴더를 만들 수 없습니다.');
    }

    $allowed = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    $publicPaths = [];
    $diskPaths = [];

    try {
        foreach ($indexes as $index) {
            $error = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            $tmp = (string)($files['tmp_name'][$index] ?? '');
            $size = (int)($files['size'][$index] ?? 0);

            if ($error !== UPLOAD_ERR_OK) {
                throw new RuntimeException('이미지 업로드 중 오류가 발생했습니다.');
            }

            /*
             * 이 제한은 임시 업로드 원본에 대한 안전 제한이다.
             * 서버에 최종 저장되는 파일은 아래에서 WebP로 리사이즈/변환된다.
             */
            if ($size <= 0 || $size > 8 * 1024 * 1024) {
                throw new RuntimeException('업로드 원본 이미지는 장당 8MB 이하만 가능합니다.');
            }

            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new RuntimeException('올바른 업로드 파일이 아닙니다.');
            }

            $imageInfo = @getimagesize($tmp);
            if ($imageInfo === false) {
                throw new RuntimeException('이미지 파일만 첨부할 수 있습니다.');
            }

            $sourceWidth = (int)($imageInfo[0] ?? 0);
            $sourceHeight = (int)($imageInfo[1] ?? 0);

            if ($sourceWidth <= 0 || $sourceHeight <= 0) {
                throw new RuntimeException('이미지 크기를 확인할 수 없습니다.');
            }

            if (($sourceWidth * $sourceHeight) > 50000000) {
                throw new RuntimeException('이미지 해상도가 너무 큽니다.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($tmp);

            if (!in_array($mime, $allowed, true)) {
                throw new RuntimeException('JPG, PNG, WEBP 이미지만 첨부할 수 있습니다.');
            }

            $source = community_load_image_resource($tmp, $mime);
            if ($source === false) {
                throw new RuntimeException('이미지를 변환할 수 없습니다. PHP GD 설정을 확인해주세요.');
            }

            if ($mime === 'image/jpeg') {
                $source = community_apply_jpeg_orientation($source, $tmp);
                $sourceWidth = imagesx($source);
                $sourceHeight = imagesy($source);
            }

            /*
             * 1920 x 1080 안에 들어오도록 비율을 유지한다.
             * 작은 이미지는 불필요하게 확대하지 않는다.
             */
            $scale = min(
                1.0,
                1920 / $sourceWidth,
                1080 / $sourceHeight
            );

            $targetWidth = max(1, (int)round($sourceWidth * $scale));
            $targetHeight = max(1, (int)round($sourceHeight * $scale));

            $target = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($target === false) {
                imagedestroy($source);
                throw new RuntimeException('이미지 리사이즈 메모리를 확보하지 못했습니다.');
            }

            /*
             * PNG/WebP 투명 배경을 WebP에서도 유지한다.
             */
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefilledrectangle(
                $target,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $transparent
            );

            $resized = imagecopyresampled(
                $target,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $sourceWidth,
                $sourceHeight
            );

            imagedestroy($source);

            if (!$resized) {
                imagedestroy($target);
                throw new RuntimeException('이미지 리사이즈에 실패했습니다.');
            }

            $filename = bin2hex(random_bytes(16)) . '.webp';
            $diskPath = $diskDir . '/' . $filename;
            $publicPath = $relativeDir . '/' . $filename;

            /*
             * WebP 품질 82: 게시판용 화질과 용량의 균형.
             * 원본 JPEG/PNG/WebP 파일 자체는 서버에 저장하지 않는다.
             */
            if (!imagewebp($target, $diskPath, 82)) {
                imagedestroy($target);
                throw new RuntimeException('WebP 이미지 저장에 실패했습니다.');
            }

            imagedestroy($target);
            @chmod($diskPath, 0644);

            $diskPaths[] = $diskPath;
            $publicPaths[] = $publicPath;
        }
    } catch (Throwable $e) {
        community_cleanup_uploaded_images($diskPaths);
        throw $e;
    }

    return [$publicPaths, $diskPaths];
}

if (!in_array($formCategory, $categories, true)) {
    $formCategory = $categories === ['ACARS'] ? 'ACARS' : '자유';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$isLoggedIn || $identitySub === '') {
            throw new RuntimeException(
                'Google 로그인 후 글을 작성할 수 있습니다.'
            );
        }

        if (!gamelab_verify_csrf((string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException(
                '잘못된 요청입니다. 페이지를 새로고침한 뒤 다시 시도해주세요.'
            );
        }

        if (!in_array($formCategory, $categories, true)) {
            throw new RuntimeException('잘못된 카테고리입니다.');
        }

        if ($formCategory === '공지' && !$isAdmin) {
            throw new RuntimeException('공지 글은 관리자만 작성할 수 있습니다.');
        }

        if ($formTitle === '') {
            throw new RuntimeException('제목을 입력해주세요.');
        }

        if (mb_strlen($formTitle, 'UTF-8') > 200) {
            throw new RuntimeException('제목은 200자 이하로 작성해주세요.');
        }

        if ($formContent === '') {
            throw new RuntimeException('내용을 입력해주세요.');
        }

        if (mb_strlen($formContent, 'UTF-8') > 20000) {
            throw new RuntimeException('내용은 20,000자 이하로 작성해주세요.');
        }

        if ($formLinkUrl !== '') {
            if (strlen($formLinkUrl) > 2048 || !filter_var($formLinkUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('올바른 링크 주소를 입력해 주세요.');
            }
            $scheme = strtolower((string)parse_url($formLinkUrl, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true)) {
                throw new RuntimeException('링크 주소는 http 또는 https만 사용할 수 있습니다.');
            }
        }

        // Reject recruitment before writing attachments or inserting the post.
        if (!$isAdmin) {
            $text = html_entity_decode($formTitle . "\n" . $formContent . "\n" . $formLinkUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = rawurldecode($text);
            $normalized = preg_replace('~[\\p{Z}\\p{P}\\p{Cf}\\s]+~u', '', mb_strtolower($text, 'UTF-8')) ?? $text;
            $testingUrl = preg_match('~(?:^|[^a-z0-9.-])(?:www\\.)?play\\.google\\.com/apps/testing(?:/|[?\\s]|$)~i', $text);
            $groupUrl = preg_match('~(?:^|[^a-z0-9.-])groups\\.google\\.com/(?:g/|forum/)~i', $text);
            $testTopic = preg_match('~비공개테스트|비공개테스터|클로즈드테스트|테스터|closedtesting|closedtest~u', $normalized);
            $recruit = preg_match('~모집|구합니다|구해요|참여부탁|참여해주세요|참여해주실|설치부탁|설치해주세요|설치해주실|이메일남겨|이메일등록|메일남겨|메일등록|테스트해주실|테스트부탁|참여하실|참여요청~u', $normalized);
            $exchange = preg_match('~맞테스트|맞품앗이|테스트품앗이|테스터품앗이|상호테스트|상호설치~u', $normalized);
            if ($testingUrl || $exchange || ($testTopic && $recruit) || ($groupUrl && $recruit)) {
                throw new RuntimeException('비공개 테스터 모집 글은 커뮤니티에 등록할 수 없습니다. 개발테스트 전용 페이지를 이용해 주세요.');
            }
        }

        [$uploadedPublicPaths, $uploadedDiskPaths] = community_store_uploaded_images(
            $_FILES['images'] ?? []
        );

        $contentForDb = $formContent;
        if ($uploadedPublicPaths !== []) {
            $imageTokens = array_map(
                static fn(string $path): string => '[[community-image:' . $path . ']]',
                $uploadedPublicPaths
            );
            $contentForDb .= "\n\n" . implode("\n", $imageTokens);
        }

        // 기존 테이블 변경 없이 링크를 본문 끝의 메타데이터로 보존한다.
        if ($formLinkUrl !== '') {
            $contentForDb .= "\n\n[[community-link-url:"
                . rtrim(strtr(base64_encode($formLinkUrl), '+/', '-_'), '=')
                . ']]';
        }

        $pdo = gamelab_db();

        $stmt = $pdo->prepare(
            'INSERT INTO gamelab_community_posts
            (
                category,
                title,
                content,
                google_sub,
                user_name,
                user_email,
                is_admin,
                view_count,
                created_at,
                updated_at
            )
            VALUES
            (
                :category,
                :title,
                :content,
                :google_sub,
                :user_name,
                :user_email,
                :is_admin,
                0,
                NOW(),
                NOW()
            )'
        );

        $stmt->execute([
            ':category' => $formCategory,
            ':title' => $formTitle,
            ':content' => $contentForDb,
            ':google_sub' => $identitySub,
            ':user_name' => $userName,
            ':user_email' => $userEmail,
            ':is_admin' => $isAdmin ? 1 : 0,
        ]);

        $postId = (int)$pdo->lastInsertId();

        header(
            'Location: /community/view.php?id=' . $postId
        );
        exit;

    } catch (RuntimeException $e) {
        community_cleanup_uploaded_images($uploadedDiskPaths);
        $error = $e->getMessage();

    } catch (Throwable $e) {
        community_cleanup_uploaded_images($uploadedDiskPaths);
        $error = '게시글을 저장하는 중 오류가 발생했습니다.';
    }
}

$pageTitle = '커뮤니티 새글 쓰기';

require dirname(__DIR__) . '/includes/header.php';
?>

<section class="subhero community-hero">
    <div class="container">
        <p class="section-kicker">COMMUNITY WRITE</p>
        <h1>새글 쓰기</h1>
        <p>STIMPACK LAB 커뮤니티에 새로운 글을 작성합니다.</p>
    </div>
</section>

<section class="section community-write-section">
    <div class="container">
        <div class="community-write-wrap">

            <?php if (!$isLoggedIn): ?>

                <div class="community-write-card community-login-card">
                    <h2>Google 로그인이 필요합니다.</h2>
                    <p>
                        커뮤니티 글 작성은 Google 로그인 사용자만 이용할 수 있습니다.
                    </p>
                    <a
                        class="button primary"
                        href="/auth/google_login.php"
                    >
                        Google 로그인
                    </a>
                    <a
                        class="button secondary"
                        href="<?= $formCategory === 'ACARS' ? '/games/acars/#acars-community' : '/community/' ?>"
                    >
                        목록으로
                    </a>
                </div>

            <?php else: ?>

                <div class="community-write-card">
                    <p class="notice-box">비공개 테스터 모집은 <a href="/test/">개발테스트 전용 페이지</a>를 이용해 주세요.</p>

                    <?php if ($error !== ''): ?>
                        <div class="community-form-error">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form
                        method="post"
                        enctype="multipart/form-data"
                        class="community-form"
                        autocomplete="off"
                    >
                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e(gamelab_csrf_token()) ?>"
                        >

                        <div class="community-writer-line">
                            <span>작성자</span>
                            <strong>
                                <?= $isAdmin ? '개발자' : e($userName) ?>
                            </strong>
                        </div>

                        <label for="community-category">
                            분류
                        </label>

                        <select
                            id="community-category"
                            name="category"
                            required
                        >
                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= e($category) ?>"
                                    <?= $formCategory === $category ? 'selected' : '' ?>
                                >
                                    <?= e($category) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="community-title">
                            제목
                        </label>

                        <input
                            id="community-title"
                            type="text"
                            name="title"
                            value="<?= e($formTitle) ?>"
                            maxlength="200"
                            required
                            placeholder="제목을 입력하세요"
                        >

                        <label for="community-content">
                            내용
                        </label>

                        <textarea
                            id="community-content"
                            name="content"
                            maxlength="20000"
                            required
                            placeholder="내용을 입력하세요"
                        ><?= e($formContent) ?></textarea>

                        <label for="community-images">
                            이미지 첨부
                        </label>

                        <div class="community-image-upload">
                            <input
                                id="community-images"
                                type="file"
                                name="images[]"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                            >
                            <p>
                                JPG · PNG · WEBP / 최대 5장 / 최대 1920×1080으로 리사이즈 후 WebP 저장
                            </p>
                            <div
                                id="community-image-preview"
                                class="community-image-preview"
                                aria-live="polite"
                            ></div>
                        </div>

                        <label for="community-link-url">
                            링크 주소 (선택)
                        </label>
                        <div class="community-link-upload">
                            <input
                                id="community-link-url"
                                type="url"
                                name="link_url"
                                value="<?= e($formLinkUrl) ?>"
                                maxlength="2048"
                                placeholder="https://example.com"
                                inputmode="url"
                            >
                            <p>연결할 웹페이지 주소를 입력하세요. 링크는 글 상단에 표시됩니다.</p>
                        </div>

                        <div class="community-form-buttons">
                            <button
                                type="submit"
                                class="button primary"
                            >
                                등록
                            </button>

                            <a
                                class="button secondary"
                                href="<?= $formCategory === 'ACARS' ? '/games/acars/#acars-community' : '/community/' ?>"
                            >
                                취소
                            </a>
                        </div>
                    </form>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<script>
(() => {
    const input = document.getElementById('community-images');
    const preview = document.getElementById('community-image-preview');

    if (!input || !preview) {
        return;
    }

    input.addEventListener('change', () => {
        preview.innerHTML = '';

        const files = Array.from(input.files || []);

        if (files.length > 5) {
            preview.textContent = '이미지는 최대 5장까지 선택할 수 있습니다.';
            return;
        }

        files.forEach((file) => {
            if (!file.type.startsWith('image/')) {
                return;
            }

            const item = document.createElement('div');
            item.className = 'community-image-preview-item';

            const image = document.createElement('img');
            image.alt = file.name;
            image.loading = 'lazy';

            const reader = new FileReader();
            reader.addEventListener('load', () => {
                image.src = String(reader.result || '');
            });
            reader.readAsDataURL(file);

            const name = document.createElement('span');
            name.textContent = file.name;

            item.appendChild(image);
            item.appendChild(name);
            preview.appendChild(item);
        });
    });
})();
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
