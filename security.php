<?php
declare(strict_types=1);

// The local demo runs on HTTP; production should use HTTPS.
function securityHeaders(): void {
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
}

function startSecureSession(): void {
    session_name('sillage');
    session_start([
        'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true, 'use_only_cookies' => true,
    ]);
    if (isset($_SESSION['uid']) && time() - (int)($_SESSION['last_seen'] ?? time()) > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['uid'])) $_SESSION['last_seen'] = time();
}

function endSecureSession(): void {
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $params['path'], 'domain' => $params['domain'],
        'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_destroy();
}

function validCsrf(string $expected, mixed $provided): bool {
    return is_string($provided) && hash_equals($expected, $provided);
}

function postText(string $key): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) throw new DomainException('Champ invalide.');
    return $value;
}

// Prevent spreadsheet formula execution when exported fields are opened in Excel.
function csvSafe(mixed $value): string {
    $value = (string)$value;
    return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value;
}
