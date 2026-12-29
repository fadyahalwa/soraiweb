<?php
declare(strict_types=1);

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        );

        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $isHttps,
            'use_strict_mode' => true,
        ]);
    }
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_token(): string
{
    start_app_session();
    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        strlen($_SESSION['csrf_token']) < 32
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_app_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function require_csrf_token(): void
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $postToken = $_POST['csrf_token'] ?? null;
    $token = is_string($headerToken) && $headerToken !== ''
        ? $headerToken
        : (is_string($postToken) ? $postToken : null);

    if (!verify_csrf_token($token)) {
        json_response(['error' => 'Token CSRF tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
    }
}

function require_auth(): array
{
    start_app_session();
    if (empty($_SESSION['user']['id'])) {
        json_response(['error' => 'Silakan login terlebih dahulu'], 401);
    }
    return $_SESSION['user'];
}

function require_roles(array $allowedRoles): array
{
    $user = require_auth();
    $role = (string)($user['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        json_response(['error' => 'Akses ditolak untuk peran pengguna Anda'], 403);
    }
    return $user;
}

function require_founder_auth(): array
{
    return require_auth();
}

function log_activity(
    PDO $pdo,
    ?int $userId,
    string $action,
    string $entityType,
    ?int $entityId,
    string $description
): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ipStr = is_string($ip) ? substr($ip, 0, 45) : null;
        $desc = function_exists('mb_substr')
            ? mb_substr($description, 0, 255)
            : substr($description, 0, 255);

        $stmt = $pdo->prepare("
            INSERT INTO activities (user_id, action, entity_type, entity_id, description, ip_address)
            VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'action' => substr($action, 0, 100),
            'entity_type' => substr($entityType, 0, 80),
            'entity_id' => $entityId,
            'description' => $desc,
            'ip_address' => $ipStr,
        ]);
    } catch (Throwable $e) {
        error_log('log_activity error: ' . $e->getMessage());
    }
}
