<?php
declare(strict_types=1);

/**
 * Trusted Google login for a previously OAuth-verified browser.
 * Only opaque, random tokens are sent to the browser; SHA-256 hashes live in DB.
 * Requires sql/google_trusted_devices.sql to be applied once.
 */
require_once __DIR__ . '/db.php';

const GAMELAB_TRUSTED_COOKIE = '__Host-gamelab_google_device';
const GAMELAB_TRUSTED_DAYS = 30;

function gamelab_trusted_cookie_options(int $expiry): array
{
    return [
        'expires' => $expiry,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function gamelab_trusted_cookie_token(): string
{
    $token = (string)($_COOKIE[GAMELAB_TRUSTED_COOKIE] ?? '');
    return preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
}

function gamelab_trusted_forget(): void
{
    $token = gamelab_trusted_cookie_token();
    if ($token !== '') {
        try {
            $stmt = gamelab_db()->prepare('DELETE FROM google_trusted_devices WHERE token_hash = ?');
            $stmt->execute([hash('sha256', $token)]);
        } catch (Throwable $e) {
            error_log('gamelab_trusted_forget: unable to revoke stored token');
        }
    }
    if (!headers_sent()) {
        setcookie(GAMELAB_TRUSTED_COOKIE, '', gamelab_trusted_cookie_options(time() - 3600));
    }
    unset($_COOKIE[GAMELAB_TRUSTED_COOKIE]);
}

function gamelab_trusted_issue(array $user): void
{
    $sub = trim((string)($user['sub'] ?? ''));
    $email = strtolower(trim((string)($user['email'] ?? '')));
    if ($sub === '' || $email === '' || headers_sent()) {
        return;
    }

    // Revoke the prior browser token before issuing a replacement.
    gamelab_trusted_forget();
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expires = time() + GAMELAB_TRUSTED_DAYS * 86400;
    $name = substr((string)($user['name'] ?? ''), 0, 255);
    $picture = substr((string)($user['picture'] ?? ''), 0, 2048);

    try {
        $stmt = gamelab_db()->prepare(
            'INSERT INTO google_trusted_devices (token_hash, google_sub, email, display_name, picture_url, expires_at)
             VALUES (?, ?, ?, ?, ?, FROM_UNIXTIME(?))'
        );
        $stmt->execute([$hash, $sub, $email, $name, $picture, $expires]);
        if (setcookie(GAMELAB_TRUSTED_COOKIE, $token, gamelab_trusted_cookie_options($expires))) {
            $_COOKIE[GAMELAB_TRUSTED_COOKIE] = $token;
        }
    } catch (Throwable $e) {
        // Missing migration or database outage must not prevent standard Google login.
        error_log('gamelab_trusted_issue: trusted device could not be stored');
    }
}

function gamelab_trusted_restore(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }
    if (!empty($_SESSION['google_user']['sub'])) {
        return true;
    }

    $token = gamelab_trusted_cookie_token();
    if ($token === '') {
        return false;
    }

    try {
        $stmt = gamelab_db()->prepare(
            'SELECT google_sub, email, display_name, picture_url
             FROM google_trusted_devices
             WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || trim((string)$row['google_sub']) === '' || trim((string)$row['email']) === '') {
            gamelab_trusted_forget();
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['google_user'] = [
            'sub' => (string)$row['google_sub'],
            'email' => (string)$row['email'],
            'name' => (string)$row['display_name'],
            'picture' => (string)$row['picture_url'],
        ];
        $_SESSION['google_email'] = (string)$row['email'];
        $_SESSION['google_login_at'] = time();
        // Admin status is never trusted from a client token or stored boolean.
        $config = require '/etc/stimpack/google_oauth.php';
        $adminEmail = strtolower(trim((string)($config['admin_email'] ?? '')));
        $_SESSION['gamelab_admin'] = $adminEmail !== ''
            && hash_equals($adminEmail, strtolower((string)$row['email']));

        // Re-establish WoW SSO for users with an existing linked account.
        try {
            require_once __DIR__ . '/../auth/wow_session_bridge.php';
            gamelab_wow_session_login();
        } catch (Throwable $e) {
            error_log('gamelab_trusted_restore: linked WoW session not available');
        }
        return true;
    } catch (Throwable $e) {
        error_log('gamelab_trusted_restore: device lookup unavailable');
        return false;
    }
}
