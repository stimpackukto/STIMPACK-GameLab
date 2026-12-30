<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/home_cache.php';
if (gamelab_home_cache_serve()) {
    exit;
}
gamelab_home_cache_begin();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/db.php';


/* =========================================================
 * GAME LAB 로그인 / 관리자 확인
 * ========================================================= */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/includes/google_trusted_device.php';
gamelab_trusted_restore();


const GAMELAB_ADMIN_EMAIL = 'esotarsound@gmail.com';


$loginEmail = '';


if (!empty($_SESSION['google_user']['email'])) {

    $loginEmail =
        (string)$_SESSION['google_user']['email'];

} elseif (!empty($_SESSION['user']['email'])) {

    $loginEmail =
        (string)$_SESSION['user']['email'];

} elseif (!empty($_SESSION['google_email'])) {

    $loginEmail =
        (string)$_SESSION['google_email'];

} elseif (!empty($_SESSION['email'])) {

    $loginEmail =
        (string)$_SESSION['email'];
}


$isGameLabAdmin =
    $loginEmail !== ''
    &&
    strcasecmp(
        trim($loginEmail),
        GAMELAB_ADMIN_EMAIL
    ) === 0;


/* =========================================================
 * HOME - 최신 커뮤니티 글
 * ========================================================= */

$homeCommunityPosts = [];
$homeRecruitingProjects = [];

try {

    $pdo = gamelab_db();

    $stmt = $pdo->query(
        "
        SELECT
            id,
            category,
            title,
            user_name,
            created_at
        FROM gamelab_community_posts
        ORDER BY
            CASE WHEN category = '공지' THEN 0 ELSE 1 END,
            created_at DESC,
            id DESC
        LIMIT 6
        "
    );

    $homeCommunityPosts = $stmt->fetchAll();

} catch (Throwable $e) {

    /*
     * DB가 일시적으로 연결되지 않아도
     * 홈페이지 전체가 깨지지 않도록 한다.
     */
    $homeCommunityPosts = [];
}

/*
 * HOME - 현재 테스터 모집 중인 앱 (등록 최신순 6개)
 * 공개 홈페이지 카드용 필드만 조회하며 소유자 이메일과 신청 내역은 노출하지 않음.
 * DB에 문제가 있으면 홈 전체를 중단하지 않는다.
 */
try {
    $stmt = gamelab_db()->query(
        "SELECT id, title, description, image_path, recruited_count, target_count, created_at
         FROM gamelab_devtest_projects
         WHERE status = 'recruiting'
         ORDER BY created_at DESC, id DESC
         LIMIT 6"
    );
    $homeRecruitingProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('[GAME LAB HOME] failed to load recruiting projects: ' . $error->getMessage());
    $homeRecruitingProjects = [];
}

$pageTitle = SITE_NAME;

require __DIR__ . '/includes/header.php';
?>


<style>

/* =========================================================
 * HOME - GAME / APP GRID
 * ========================================================= */

.home-game-grid,
.image-card-grid.three.app-cards {

    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 20px;

    align-items: stretch;
}


/* =========================================================
 * HOME GAME CARD
 * ========================================================= */

.home-game-card {

    display: flex;

    flex-direction: column;

    min-width: 0;

    height: 100%;

    overflow: hidden;

    border:
        1px solid rgba(44,139,196,.38);

    border-radius: 16px;

    background:
        rgba(4,30,49,.68);
}


/* =========================================================
 * GAME IMAGE
 *
 * 항상 16:9
 * ========================================================= */

.home-game-image {

    display: block;

    width: 100% !important;

    height: auto !important;

    aspect-ratio: 16 / 9;

    object-fit: cover;

    object-position: center;

    flex: 0 0 auto;
}


/* =========================================================
 * GAME BODY
 * ========================================================= */

.home-game-copy {

    display: flex;

    flex-direction: column;

    flex: 1;

    min-width: 0;

    padding: 20px;
}


/* =========================================================
 * GAME BADGES
 * ========================================================= */

.home-game-badges {

    display: flex;

    flex-wrap: wrap;

    align-items: center;

    gap: 7px;

    margin-bottom: 14px;
}


.home-game-badges span {

    display: inline-flex;

    align-items: center;

    padding: 6px 11px;

    border-radius: 999px;

    background:
        rgba(14,165,233,.15);

    color: #7dd3fc;

    font-size: 13px;

    font-weight: 800;
}


.home-game-badges .status {

    background: #0ea5e9;

    color: #fff;
}


/* =========================================================
 * GAME TITLE
 *
 * 최대 2줄
 * ========================================================= */

.home-game-title {

    margin:
        0 0 12px;

    line-height: 1.4;

    display: -webkit-box;

    -webkit-box-orient: vertical;

    -webkit-line-clamp: 2;

    overflow: hidden;
}


/* =========================================================
 * GAME DESCRIPTION
 *
 * 최대 4줄
 * ========================================================= */

.home-game-description {

    margin:
        0 0 18px;

    color: #c9d8ea;

    line-height: 1.7;

    display: -webkit-box;

    -webkit-box-orient: vertical;

    -webkit-line-clamp: 4;

    overflow: hidden;

    text-overflow: ellipsis;
}


/* =========================================================
 * GAME ACTION
 * ========================================================= */

.home-game-action {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    align-self: flex-start;

    margin-top: auto;

    padding: 11px 16px;

    border-radius: 10px;

    background: #0ea5e9;

    color: #fff;

    font-weight: 800;

    text-decoration: none;
}


.home-game-action:hover {

    filter: brightness(1.08);
}


/* =========================================================
 * APP CARD
 * ========================================================= */

.app-cards .app-card {

    display: flex !important;

    flex-direction: column;

    min-width: 0;

    height: 100%;

    overflow: hidden;

    border:
        1px solid rgba(44,139,196,.38);

    border-radius: 16px;

    background:
        rgba(4,30,49,.68);
}


/* =========================================================
 * APP IMAGE
 *
 * 항상 16:9
 * ========================================================= */

.app-cards .app-card-image {

    display: block;

    width: 100% !important;

    height: auto !important;

    aspect-ratio: 16 / 9;

    object-fit: cover;

    object-position: center;

    flex: 0 0 auto;
}


/* =========================================================
 * APP BODY
 * ========================================================= */

.app-cards .app-copy {

    display: flex;

    flex-direction: column;

    flex: 1;

    min-width: 0;

    padding: 20px;
}


/* =========================================================
 * APP STATUS
 * ========================================================= */

.app-cards .app-status-row {

    display: flex;

    flex-wrap: wrap;

    align-items: center;

    gap: 7px;

    margin-bottom: 14px;
}


.app-cards .app-status-row .mini-status {

    margin: 0;
}


.app-cards .release-status {

    background: #22c55e !important;

    color: #fff !important;
}


/* WEB 버전 링크 뱃지 */
.app-cards .app-status-row .web-status {
    background: #7552d8 !important;
    color: #fff !important;
    text-decoration: none;
    cursor: pointer;
}

.app-cards .app-status-row .web-status:hover,
.app-cards .app-status-row .web-status:focus-visible {
    background: #9468f5 !important;
    outline: 2px solid rgba(255,255,255,.7);
    outline-offset: 2px;
}


/* =========================================================
 * APP TITLE
 *
 * 최대 2줄
 * ========================================================= */

.app-cards .app-card-title {

    margin:
        0 0 12px;

    line-height: 1.4;

    display: -webkit-box;

    -webkit-box-orient: vertical;

    -webkit-line-clamp: 2;

    overflow: hidden;
}


/* =========================================================
 * APP DESCRIPTION
 *
 * 최대 4줄
 * ========================================================= */

.app-cards .app-card-description {

    margin:
        0 0 18px;

    color: #c9d8ea;

    line-height: 1.7;

    display: -webkit-box;

    -webkit-box-orient: vertical;

    -webkit-line-clamp: 4;

    overflow: hidden;

    text-overflow: ellipsis;
}


/* =========================================================
 * APP DETAIL
 * ========================================================= */

.app-cards .app-card-more {

    display: inline-flex;

    align-items: center;

    align-self: flex-start;

    margin-top: auto;

    color: #19b8ff;

    font-weight: 800;

    text-decoration: none;
}


.app-cards .app-card-more:hover {

    text-decoration: underline;
}


/* =========================================================
 * HOME - DEVELOPMENT TEST RECRUITING CARDS
 * ========================================================= */
.home-devtest-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:20px;
    align-items:stretch;
}
.home-devtest-card{
    display:flex;
    flex-direction:column;
    height:100%;
    min-width:0;
    overflow:hidden;
    border:1px solid rgba(44,139,196,.38);
    border-radius:14px;
    background:rgba(4,30,49,.68);
    color:inherit;
    text-decoration:none;
    transition:border-color .15s,transform .15s;
}
.home-devtest-card:hover,.home-devtest-card:focus-visible{
    border-color:#13adf4;
    transform:translateY(-2px);
}
.home-devtest-image{
    width:100%;
    aspect-ratio:16/9;
    object-fit:cover;
    display:block;
    background:#0b293f;
}
.home-devtest-image-placeholder{
    width:100%;
    aspect-ratio:16/9;
    display:flex;
    justify-content:center;
    align-items:center;
    background:linear-gradient(135deg,#123c57,#071b2d);
    font-size:52px;
}
.home-devtest-copy{
    display:flex;
    flex:1;
    min-width:0;
    flex-direction:column;
    padding:20px;
}
.home-devtest-status{
    align-self:flex-start;
    padding:5px 10px;
    color:#8cdbff;
    background:rgba(14,165,233,.14);
    border-radius:999px;
    font-size:12px;
    font-weight:800;
}
.home-devtest-title{
    font-size:19px;
    line-height:1.4;
    margin:12px 0 8px;
    overflow:hidden;
    display:-webkit-box;
    -webkit-box-orient:vertical;
    -webkit-line-clamp:2;
}
.home-devtest-description{
    color:#b9d0e1;
    font-size:14px;
    line-height:1.6;
    margin:0 0 16px;
    white-space:pre-line;
    overflow:hidden;
    overflow-wrap:anywhere;
    display:-webkit-box;
    -webkit-box-orient:vertical;
    -webkit-line-clamp:3;
}
.home-devtest-bottom{
    margin-top:auto;
    display:flex;
    align-items:center;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:8px;
    color:#a5c5dd;
    font-size:13px;
}
.home-devtest-bottom strong{color:#4cc4ff}
.home-devtest-empty{
    padding:28px;
    text-align:center;
    border:1px dashed #285978;
    border-radius:13px;
    color:#b9d0e1;
}

/* =========================================================
 * TABLET
 * ========================================================= */

@media (max-width: 1050px) {

    .home-game-grid,
    .image-card-grid.three.app-cards {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .home-devtest-grid{grid-template-columns:repeat(2,minmax(0,1fr));}

}


/* =========================================================
 * MOBILE
 * ========================================================= */

@media (max-width: 700px) {

    .home-game-grid,
    .image-card-grid.three.app-cards {

        grid-template-columns: 1fr;
    }

    .home-devtest-grid{grid-template-columns:1fr;}


    .home-game-copy,
    .app-cards .app-copy {

        padding: 18px;
    }

}

/* OpenDoor: standalone illuminated portal emblem. */
.wow-feature-hero .opendoor-entry {
    position:absolute;z-index:3;top:18px;right:clamp(12px,2vw,38px);
    display:flex;flex-direction:column;align-items:center;gap:0;
    width:88px;padding:0;
    border:0;background:none;color:#ffe3a6;text-decoration:none;
    transition:transform .25s ease;
}
.opendoor-entry .opendoor-icon {
    display:block;width:87px;height:87px;
    filter:drop-shadow(0 0 12px rgba(255,188,76,.55));
    transition:filter .25s ease;
}
.wow-feature-hero .opendoor-entry:hover,.wow-feature-hero .opendoor-entry:focus-visible {transform:translateY(-4px) scale(1.04);}
.opendoor-entry:hover .opendoor-icon,.opendoor-entry:focus-visible .opendoor-icon {filter:drop-shadow(0 0 22px rgba(255,204,110,.9));}
.wow-feature-hero .opendoor-entry[aria-disabled="true"]:hover {transform:none;}
.opendoor-entry[aria-disabled="true"]:hover .opendoor-icon {filter:inherit;}
.wow-feature-hero .opendoor-entry:focus-visible {outline:2px solid #ffe3a6;outline-offset:4px;border-radius:12px;}
@media(max-width:1100px){
    .wow-feature-hero .opendoor-entry {position:relative;top:auto;right:auto;align-self:flex-end;margin:0 0 12px;width:88px;padding:0;}
    .wow-feature-hero .hero-content {display:flex;flex-direction:column;}
    .opendoor-entry .opendoor-icon {width:56px;height:56px;}
}
@media(prefers-reduced-motion:reduce){.wow-feature-hero .opendoor-entry,.opendoor-entry .opendoor-icon{transition:none;}}
/* GameLAB-wide voluntary support, separate from WoW point purchases. */
.wow-feature-hero .gamelab-support-entry {
    position:absolute;z-index:3;top:113px;right:clamp(12px,2vw,38px);
    display:flex;align-items:center;justify-content:center;width:88px;
    padding:0;border:0;background:none;text-decoration:none;
    transition:transform .25s ease;
}
.gamelab-support-icon {display:block;width:87px;height:87px;filter:drop-shadow(0 0 12px rgba(48,235,184,.5));transition:filter .25s ease;}
.gamelab-support-entry:hover,.gamelab-support-entry:focus-visible {transform:translateY(-4px) scale(1.04);}
.gamelab-support-entry:hover .gamelab-support-icon,.gamelab-support-entry:focus-visible .gamelab-support-icon {filter:drop-shadow(0 0 22px rgba(48,235,184,.85));}
.gamelab-support-entry:focus-visible {outline:2px solid #aaffdf;outline-offset:4px;border-radius:12px;}
@media(max-width:1100px){
    .wow-feature-hero .gamelab-support-entry {position:relative;top:auto;right:auto;align-self:flex-end;margin:0 0 12px;}
    .gamelab-support-icon {width:56px;height:56px;}
}
@media(prefers-reduced-motion:reduce){.gamelab-support-entry,.gamelab-support-icon{transition:none;}}


</style>


<!-- =========================================================
     WOW HERO

     로그인 여부와 관계없이 모두 공개
     ========================================================= -->

<section class="hero wow-feature-hero">

    <div
        class="hero-bg"
        aria-hidden="true">
    </div>


    <div
        class="hero-overlay"
        aria-hidden="true">
    </div>


    <div class="container hero-content">

        <a class="opendoor-entry" <?php if ($isGameLabAdmin): ?>href="/opendoor/" aria-label="오픈도어 이어가는 이야기 입장" title="오픈도어 · 이어가는 이야기"<?php else: ?>role="link" aria-disabled="true" aria-label="오픈도어 개발 중" title="오픈도어 · 개발 중" style="cursor:not-allowed"<?php endif; ?>>
            <svg class="opendoor-icon" aria-hidden="true" viewBox="0 0 180 180" fill="none">
                <defs>
                    <radialGradient id="od-aura"><stop stop-color="#ffe5a0" stop-opacity=".65"/><stop offset="1" stop-color="#ffb744" stop-opacity="0"/></radialGradient>
                    <linearGradient id="od-light" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#fff9d7"/><stop offset=".55" stop-color="#ffda80"/><stop offset="1" stop-color="#c77b28"/></linearGradient>
                    <linearGradient id="od-bronze"><stop stop-color="#ffe0a0"/><stop offset=".3" stop-color="#805025"/><stop offset=".65" stop-color="#e7b568"/><stop offset="1" stop-color="#573419"/></linearGradient>
                    <linearGradient id="od-wood"><stop stop-color="#754a2c"/><stop offset="1" stop-color="#211c23"/></linearGradient>
                </defs>
                <circle cx="90" cy="88" r="85" fill="url(#od-aura)"/>
                <path d="M47 143V62a43 43 0 0 1 86 0v81Z" fill="#191b23" stroke="url(#od-bronze)" stroke-width="8"/>
                <path d="M55 143V62a35 35 0 0 1 70 0v81Z" fill="url(#od-light)" stroke="#ffe4a2" stroke-width="2"/>
                <path d="M59 142V48l-29 15v94Z" fill="url(#od-wood)" stroke="url(#od-bronze)" stroke-width="3" stroke-linejoin="round"/>
                <path d="M36 69l17-9v34l-17 7ZM36 109l17-9v33l-17 11Z" stroke="#d9a763" stroke-opacity=".8" stroke-width="1.5"/>
                <circle cx="51" cy="99" r="3" fill="#fff0b4"/>
                <path d="M29 157h112M43 162h88" stroke="#ffd88a" stroke-width="2" stroke-linecap="round" opacity=".8"/>
                <path d="M68 144l-14 22h85l-16-22Z" fill="#ffda80" opacity=".18"/>
                <path d="M100 43v14m-7-7h14M145 74v10m-5-5h10M76 21v8m-4-4h8" stroke="#fff3bf" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            
        </a>
        <a class="gamelab-support-entry" href="https://www.alldonation.co.kr/@XMJ552H0/support" target="_blank" rel="noopener noreferrer" aria-label="STIMPACK GameLAB 후원하기 (새 탭)" title="STIMPACK GameLAB 후원하기">
            <svg class="gamelab-support-icon" aria-hidden="true" viewBox="0 0 180 180" fill="none">
                <defs>
                    <radialGradient id="support-aura"><stop stop-color="#45ffd0" stop-opacity=".6"/><stop offset="1" stop-color="#12cda5" stop-opacity="0"/></radialGradient>
                    <linearGradient id="support-heart" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#d2fff0"/><stop offset=".48" stop-color="#4ce9be"/><stop offset="1" stop-color="#087b70"/></linearGradient>
                </defs>
                <circle cx="90" cy="78" r="78" fill="url(#support-aura)"/>
                <path d="M90 135 39 85C8 53 50 17 78 43L90 56 102 43C130 17 172 53 141 85Z" fill="url(#support-heart)" stroke="#baffea" stroke-width="4" stroke-linejoin="round"/>
                <path d="M42 65Q48 43 68 49" stroke="#e0fff6" stroke-width="5" stroke-linecap="round"/>
                <text x="90" y="162" text-anchor="middle" fill="#c4fff0" font-size="24" font-weight="700">후원하기</text>
            </svg>
        </a>




        <div class="hero-copy">


            <div class="hero-badges">


                <span class="hero-badge live">

                    ● LIVE DEVELOPMENT

                </span>


                <span class="hero-badge">

                    WOTLK 3.3.5a

                </span>


            </div>


            <p class="eyebrow">

                STIMPACK GAME LAB · FEATURED PROJECT

            </p>


            <h1 class="wow-main-title">

                WOW

                <span>

                    DEV SERVER

                </span>

            </h1>


            <h2 class="wow-project-name">

                빛의수호자

            </h2>


            <p class="hero-description">

                리치왕의 분노 3.3.5a 기반으로 직접 개발하고 운영하는
                STIMPACK GAME LAB의 대표 MMORPG 개발 서버입니다.
                유저의 참여와 피드백을 바탕으로 지속적으로 콘텐츠를 개발합니다.

            </p>


            <div class="wow-meta">


                <span>

                    ⚡ 현재 운영중

                </span>


                <span>

                    🛠 직접 개발 · 운영

                </span>


                <span>

                    👥 유저 참여형 개발

                </span>


            </div>


            <div class="hero-actions">


                <a
                    class="button primary wow-enter"
                    href="<?= e(WOW_URL) ?>"
                >

                    ▶ WOW 바로가기

                </a>


                <a
                    class="button secondary"
                    href="/wow/auth/register"
                >

                    계정 생성

                </a>


                <a
                    class="button secondary"
                    href="/wow/home/news"
                >

                    새소식

                </a>


            </div>


        </div>


    </div>

</section>


<!-- =========================================================
     GAME LAB 바로가기

     관리자 / 로그인 / 미로그인 모두 공개
     ========================================================= -->

<section class="portal-strip">

    <div class="container portal-grid">


        <a href="/games/">

            <span>
                🎮
            </span>

            <b>
                웹게임
            </b>

            <small>
                바로 즐기는 게임
            </small>

        </a>


        <a href="/tools/"><span>🛠</span><b>도구</b><small>직접 만든 유틸리티</small></a>

        <a href="/apps/">

            <span>
                📱
            </span>

            <b>
                앱
            </b>

            <small>
                직접 만든 모바일 앱
            </small>

        </a>


        <a href="/test/">

            <span>
                🧪
            </span>

            <b>
                개발테스트
            </b>

            <small>
                비공개 테스트 참여
            </small>

        </a>


        <a href="<?= e(WOW_URL) ?>">

            <span>
                W
            </span>

            <b>
                WOW 개발 서버
            </b>

            <small>
                현재 운영 중
            </small>

        </a>


        <a href="/community/">

            <span>
                💬
            </span>

            <b>
                개발자 공간
            </b>

            <small>
                개발 이야기와 토론
            </small>

        </a>


    </div>

</section>


<!-- =========================================================
     지금 플레이

     모두 공개
     ========================================================= -->

<section
    id="play"
    class="section"
>

    <div class="container">


        <div class="section-heading">


            <div>


                <p class="section-kicker">

                    PLAY NOW

                </p>


                <h2>

                    지금 플레이

                </h2>


                <p>

                    GAME LAB에서 현재 만나볼 수 있는 게임과 서버입니다.

                </p>


            </div>


            <a href="/games/">

                전체보기 →

            </a>


        </div>


        <div class="home-game-grid">


            <?php foreach ($games as $game): ?>


                <?php

                /* =============================================
                 * 대표 이미지 캐시 갱신
                 * ============================================= */

                $gameImageUrl = trim(
                    (string)(
                        $game['image']
                        ?? ''
                    )
                );


                $gameImageSrc =
                    $gameImageUrl;


                if (
                    $gameImageUrl !== ''
                    &&
                    str_starts_with(
                        $gameImageUrl,
                        '/'
                    )
                ) {

                    $gameImageFile =
                        __DIR__
                        . $gameImageUrl;


                    if (
                        is_file(
                            $gameImageFile
                        )
                    ) {

                        $gameImageSrc =
                            $gameImageUrl
                            . '?v='
                            . filemtime(
                                $gameImageFile
                            );
                    }
                }

                $gameUrl = trim(
                    (string)(
                        $game['url']
                        ?? ''
                    )
                );

                $gameSlug = '';

                $gamePath = (string)parse_url(
                    $gameUrl,
                    PHP_URL_PATH
                );

                if (
                    preg_match(
                        '~^/games/([a-zA-Z0-9_-]+)/?$~',
                        $gamePath,
                        $gameMatch
                    )
                ) {
                    $gameSlug = strtolower(
                        (string)$gameMatch[1]
                    );
                }

                ?>


                <article class="home-game-card">


                    <img
                        class="home-game-image"
                        src="<?= e($gameImageSrc) ?>"
                        alt="<?= e(
                            (string)(
                                $game['title']
                                ?? ''
                            )
                        ) ?>"
                        loading="lazy"
                    >


                    <div class="home-game-copy">


                        <div class="home-game-badges">


                            <?php if (
                                !empty(
                                    $game['badge']
                                )
                            ): ?>


                                <span>

                                    <?= e(
                                        (string)$game[
                                            'badge'
                                        ]
                                    ) ?>

                                </span>


                            <?php endif; ?>


                            <span class="status">

                                <?= e(
                                    (string)(
                                        $game['status']
                                        ?? '개발중'
                                    )
                                ) ?>

                            </span>


                            <?php if ($gameSlug !== ''): ?>
                                <span
                                    class="game-play-count-badge"
                                    data-game-count="<?= e($gameSlug) ?>"
                                >
                                    집계 확인 중
                                </span>
                            <?php endif; ?>


                        </div>


                        <h3 class="home-game-title">

                            <?= e(
                                (string)(
                                    $game['title']
                                    ?? ''
                                )
                            ) ?>

                        </h3>


                        <p class="home-game-description">

                            <?= e(
                                (string)(
                                    $game['description']
                                    ?? ''
                                )
                            ) ?>

                        </p>


                        <?php if (
                            !empty(
                                $game['url']
                            )
                        ): ?>


                            <a
                                class="home-game-action"
                                href="<?= e($gameUrl) ?>"
                            >

                                <?= e(
                                    (string)(
                                        $game['action']
                                        ?? '게임하기'
                                    )
                                ) ?> →

                            </a>


                        <?php endif; ?>


                    </div>


                </article>


            <?php endforeach; ?>


        </div>


    </div>

</section>


<!-- TOOLS -->
<section id="tools" class="section">
<div class="container">
  <div class="section-heading"><div>
    <p class="section-kicker">STIMPACK UTILITIES</p>
    <h2>도구</h2>
    <p>직접 개발한 브라우저 확장 기능과 유틸리티를 소개합니다.</p>
  </div><a href="/tools/">전체보기 →</a></div>
  <?php if (empty($tools)): ?>
    <p>새로운 도구를 준비 중입니다.</p>
  <?php else: ?>
  <div class="home-game-grid">
  <?php foreach ($tools as $tool): ?>
    <article class="home-game-card" id="tool-<?= e((string)$tool['id']) ?>">
      <?php if (!empty($tool['image'])): ?>
        <img class="home-game-image" loading="lazy" src="<?= e((string)$tool['image']) ?>" alt="<?= e((string)$tool['title']) ?>">
      <?php endif; ?>
      <div class="home-game-copy">
        <div class="home-game-badges"><span><?= e((string)($tool['platform'] ?? 'UTILITY')) ?></span><span class="status"><?= e((string)($tool['status'] ?? '개발중')) ?></span></div>
        <h3 class="home-game-title"><?= e((string)$tool['title']) ?></h3>
        <p class="home-game-description"><?= e((string)$tool['description']) ?></p>
        <a class="home-game-action" href="/tools/#<?= rawurlencode((string)$tool['id']) ?>">도구 이용하기 →</a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
</section>

<!-- =========================================================
     GAME LAB APPS

     모두 공개
     ========================================================= -->

<section class="section section-muted">

    <div class="container">


        <div class="section-heading">


            <div>


                <p class="section-kicker">

                    STIMPACK GAME LAB APPS

                </p>


                <h2>

                    STIMPACK GAME LAB 앱

                </h2>


                <p>

                    직접 만들고 테스트하는 생활·도구 앱을 소개합니다.

                </p>


            </div>


            <a href="/apps/">

                전체보기 →

            </a>


        </div>


        <div class="image-card-grid three app-cards">


            <?php foreach ($apps as $app): ?>


                <?php

                /* =============================================
                 * APP 대표 이미지
                 * ============================================= */

                $appImageUrl = trim(
                    (string)(
                        $app['image']
                        ?? ''
                    )
                );


                $appImageSrc =
                    $appImageUrl;


                if (
                    $appImageUrl !== ''
                    &&
                    str_starts_with(
                        $appImageUrl,
                        '/'
                    )
                ) {

                    $appImageFile =
                        __DIR__
                        . $appImageUrl;


                    if (
                        is_file(
                            $appImageFile
                        )
                    ) {

                        $appImageSrc =
                            $appImageUrl
                            . '?v='
                            . filemtime(
                                $appImageFile
                            );
                    }
                }


                $appId = trim(
                    (string)(
                        $app['id']
                        ?? ''
                    )
                );

                $appWebUrl = trim((string)($app['web_url'] ?? ''));
                $hasAppWebUrl = $appWebUrl !== '' && catalog_valid_url($appWebUrl);

                ?>


                <article class="app-card">


                    <img
                        class="app-card-image"
                        src="<?= e($appImageSrc) ?>"
                        alt="<?= e(
                            (string)(
                                $app['title']
                                ?? ''
                            )
                        ) ?>"
                        loading="lazy"
                    >


                    <div class="app-copy">


                        <div class="app-status-row">


                            <span class="mini-status">

                                <?= e(
                                    (string)(
                                        $app['status']
                                        ?? '개발중'
                                    )
                                ) ?>

                            </span>


                            <?php if (
                                !empty(
                                    $app['released']
                                )
                            ): ?>


                                <span
                                    class="
                                        mini-status
                                        release-status
                                    "
                                >

                                    출시

                                </span>


                            <?php endif; ?>

                            <?php if ($hasAppWebUrl): ?>
                                <a
                                    class="mini-status web-status"
                                    href="<?= e($appWebUrl) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="<?= e((string)($app['title'] ?? '앱')) ?> 웹 버전 열기"
                                    title="웹 버전 열기"
                                >WEB</a>
                            <?php endif; ?>

                        </div>


                        <h3 class="app-card-title">

                            <?= e(
                                (string)(
                                    $app['title']
                                    ?? ''
                                )
                            ) ?>

                        </h3>


                        <p class="app-card-description">

                            <?= e(
                                (string)(
                                    $app['description']
                                    ?? ''
                                )
                            ) ?>

                        </p>


                        <a
                            class="app-card-more"
                            href="/apps/#<?= e($appId) ?>"
                        >

                            자세히 보기 →

                        </a>


                    </div>


                </article>


            <?php endforeach; ?>


        </div>


    </div>

</section>


<!-- =========================================================
     비공개 개발테스트

     모두 공개
     ========================================================= -->

<section class="section">

    <div class="container">


        <div class="section-heading">


            <div>


                <p class="section-kicker">

                    PRIVATE TEST

                </p>


                <h2>

                    구글플레이 비공개 테스트

                </h2>


                <p>

                    새로운 앱과 게임을 정식 공개 전에
                    먼저 경험해보세요.

                </p>


            </div>


            <a href="/test/">

                비공개 테스트 페이지 →

            </a>


        </div>


        <?php if ($homeRecruitingProjects): ?>
            <div class="home-devtest-grid">
                <?php foreach ($homeRecruitingProjects as $project): ?>
                    <a class="home-devtest-card"
                       href="/test/?tab=recruiting#devtest-project-<?= (int)$project['id'] ?>">
                        <?php
                        $cover = (string)($project['image_path'] ?? '');
                        $validCover = preg_match('~^/uploads/devtest/[a-f0-9]{32}\\.(?:jpg|png|webp)$~D', $cover) === 1;
                        ?>
                        <?php if ($validCover): ?>
                            <img class="home-devtest-image" src="<?= e($cover) ?>"
                                 alt="<?= e((string)$project['title']) ?> 대표 이미지" loading="lazy">
                        <?php else: ?>
                            <div class="home-devtest-image-placeholder" aria-hidden="true">🧪</div>
                        <?php endif; ?>
                        <div class="home-devtest-copy">
                            <span class="home-devtest-status">테스터 모집 중</span>
                            <h3 class="home-devtest-title"><?= e((string)$project['title']) ?></h3>
                            <p class="home-devtest-description"><?= e((string)$project['description']) ?></p>
                            <div class="home-devtest-bottom">
                                <span>모집 <?= number_format((int)$project['recruited_count']) ?> / <?= number_format((int)$project['target_count']) ?>명</span>
                                <strong>자세히 보기 →</strong>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="home-devtest-empty">현재 테스터를 모집 중인 앱이 없습니다.</div>
        <?php endif; ?>

    </div>

</section>


<!-- =========================================================
     STIMPACK LAB COMMUNITY

     모두 공개
     ========================================================= -->

<section class="section section-muted">

    <div class="container">


        <div class="section-heading compact">


            <div>


                <p class="section-kicker">

                    COMMUNITY

                </p>


                <h2>

                    STIMPACK LAB 커뮤니티

                </h2>


                <p>

                    게임 · 앱 · 개발 · 테스트 이야기를 한곳에서 나눕니다.

                </p>


            </div>


            <a href="/community/">

                전체보기 →

            </a>


        </div>


        <div class="text-list home-community-list">


            <?php if ($homeCommunityPosts): ?>


                <?php foreach ($homeCommunityPosts as $post): ?>


                    <a href="/community/view.php?id=<?= (int)$post['id'] ?>">


                        <span class="list-tag">

                            <?= e((string)$post['category']) ?>

                        </span>


                        <b>

                            <?= e((string)$post['title']) ?>

                        </b>


                        <small>

                            <?= e(
                                date(
                                    'Y.m.d',
                                    strtotime((string)$post['created_at'])
                                )
                            ) ?>

                        </small>


                    </a>


                <?php endforeach; ?>


            <?php else: ?>


                <a href="/community/">

                    <span class="list-tag">

                        커뮤니티

                    </span>


                    <b>

                        아직 등록된 게시글이 없습니다.

                    </b>


                    <small>

                        첫 글을 작성해보세요.

                    </small>


                </a>


            <?php endif; ?>


        </div>


    </div>

</section>


<?php

require __DIR__ . '/includes/footer.php';

?>