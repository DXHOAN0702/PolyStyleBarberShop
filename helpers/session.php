<?php

const POLYSTYLE_REMEMBER_COOKIE = 'poly_style_remember';
const POLYSTYLE_REMEMBER_LIFETIME = 2592000;

/**
 * Khởi tạo session với cookie HttpOnly, SameSite và Secure khi dùng HTTPS.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $sessionIdCookie = $_COOKIE[session_name()] ?? null;
    $rememberCookie = $_COOKIE[POLYSTYLE_REMEMBER_COOKIE] ?? null;
    $isRememberedSession = is_string($sessionIdCookie)
        && is_string($rememberCookie)
        && hash_equals(hash('sha256', $sessionIdCookie), $rememberCookie);
    $rememberRequested = strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && ($_GET['act'] ?? null) === 'login'
        && in_array($_POST['remember'] ?? null, ['1', 'on', 1, true], true);
    if (
        ($isRememberedSession || $rememberRequested)
        && ini_set(
            'session.gc_maxlifetime',
            (string) max((int) ini_get('session.gc_maxlifetime'), POLYSTYLE_REMEMBER_LIFETIME)
        ) === false
    ) {
        throw new RuntimeException('Không thể cấu hình thời hạn lưu session.');
    }

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    if (!session_set_cookie_params([
        'lifetime' => $isRememberedSession ? POLYSTYLE_REMEMBER_LIFETIME : 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ])) {
        throw new RuntimeException('Không thể cấu hình cookie session.');
    }

    if (!session_start()) {
        throw new RuntimeException('Không thể khởi tạo session.');
    }

    if (!$isRememberedSession && ($_SESSION['_remembered_session'] ?? false) === true) {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể làm mới session đã hết hạn.');
        }
        clearRememberedSessionCookie();
    }
}

/**
 * Ghi nhớ phiên đăng nhập trong 30 ngày hoặc chuyển về cookie phiên thông thường.
 */
function setRememberedSession(bool $remember): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session phải được khởi tạo trước khi cấu hình ghi nhớ đăng nhập.');
    }

    if ($remember) {
        $_SESSION['_remembered_session'] = true;
        $expires = time() + POLYSTYLE_REMEMBER_LIFETIME;
        $cookieOptions = sessionCookieOptions($expires);
        $sessionId = session_id();
        if (
            !setcookie(session_name(), $sessionId, $cookieOptions)
            || !setcookie(
                POLYSTYLE_REMEMBER_COOKIE,
                hash('sha256', $sessionId),
                $cookieOptions
            )
        ) {
            throw new RuntimeException('Không thể lưu cookie ghi nhớ đăng nhập.');
        }

        return;
    }

    unset($_SESSION['_remembered_session']);
    if (!setcookie(session_name(), session_id(), sessionCookieOptions(0))) {
        throw new RuntimeException('Không thể đặt cookie phiên thông thường.');
    }
    clearRememberedSessionCookie();
}

/**
 * Xây dựng thuộc tính cookie theo cấu hình bảo mật của session.
 */
function sessionCookieOptions(int $expires): array
{
    $cookie = session_get_cookie_params();

    return [
        'expires' => $expires,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'] ?? 'Lax',
    ];
}

/**
 * Xóa dấu ghi nhớ đăng nhập khỏi trình duyệt.
 */
function clearRememberedSessionCookie(): void
{
    if (ini_get('session.use_cookies') && !setcookie(
        POLYSTYLE_REMEMBER_COOKIE,
        '',
        sessionCookieOptions(time() - 42000)
    )) {
        throw new RuntimeException('Không thể xóa cookie ghi nhớ đăng nhập.');
    }
}

/**
 * Xóa dữ liệu session và cookie phiên hiện tại.
 */
function destroySession(): void
{
    startSecureSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        if (!setcookie(session_name(), '', sessionCookieOptions(time() - 42000))) {
            throw new RuntimeException('Không thể xóa cookie session.');
        }
        clearRememberedSessionCookie();
    }

    if (!session_destroy()) {
        throw new RuntimeException('Không thể hủy session.');
    }
}
