<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

start_app_session();

$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}
$action = (string)($input['action'] ?? 'me');

if ($action === 'login') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        json_response(['error' => 'Method tidak diizinkan'], 405);
    }

    require_csrf_token();

    $email = trim((string)($input['email'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($email === '' || $password === '') {
        json_response(['error' => 'Email dan password wajib diisi'], 422);
    }

    try {
        $pdo = db();
        $stmt = $pdo->prepare("
            SELECT
                u.id,
                u.username,
                u.full_name,
                u.email,
                u.password_hash,
                u.avatar_path,
                u.is_active,
                r.name AS role,
                p.title AS job_title,
                f.id AS founder_id,
                (
                    SELECT fo.ownership_percent
                    FROM founder_ownership fo
                    WHERE fo.founder_id = f.id
                      AND fo.effective_from <= CURDATE()
                      AND (
                          fo.effective_until IS NULL
                          OR fo.effective_until >= CURDATE()
                      )
                    ORDER BY fo.effective_from DESC, fo.id DESC
                    LIMIT 1
                ) AS ownership_percentage
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            LEFT JOIN employees e ON e.user_id = u.id
            LEFT JOIN positions p ON p.id = e.position_id
            LEFT JOIN founders f ON f.employee_id = e.id
            WHERE u.email = :email
            LIMIT 1
        ");

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (
            !$user ||
            !(int)$user['is_active'] ||
            !password_verify($password, (string)$user['password_hash'])
        ) {
            json_response(['error' => 'Email atau password salah'], 401);
        }

        unset($user['password_hash']);

        $pdo->prepare("
            UPDATE users
            SET last_login_at = NOW()
            WHERE id = :id
        ")->execute(['id' => $user['id']]);

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        log_activity(
            $pdo,
            (int)$user['id'],
            'login',
            'user',
            (int)$user['id'],
            'Login ke SORAIWEB Internal Hub'
        );

        json_response([
            'message' => 'Login berhasil',
            'user' => $user,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        json_response(['error' => 'Terjadi kesalahan saat login'], 500);
    }
}

if ($action === 'logout') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        json_response(['error' => 'Method tidak diizinkan'], 405);
    }

    require_csrf_token();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();

    json_response(['message' => 'Logout berhasil']);
}

$user = require_auth();
json_response(['user' => $user]);
