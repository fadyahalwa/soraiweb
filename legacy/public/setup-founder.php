<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

session_start();

$pdo = db();

$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

if ($count > 0) {
    exit('Setup sudah ditutup. Akun pengguna sudah tersedia.');
}

if (empty($_SESSION['setup_token'])) {
    $_SESSION['setup_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(
        $_SESSION['setup_token'],
        (string)($_POST['token'] ?? '')
    )) {
        $error = 'Permintaan tidak valid.';
    } else {
        $name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Lengkapi nama, username, dan email dengan benar.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
            $error = 'Username minimal 3 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        } elseif (strlen($password) < 12) {
            $error = 'Password minimal 12 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            try {
                $pdo->beginTransaction();

                $roleId = $pdo->query("
                    SELECT id FROM roles WHERE name = 'founder' LIMIT 1
                ")->fetchColumn();

                if (!$roleId) {
                    throw new RuntimeException('Role founder tidak ditemukan.');
                }

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (role_id, username, email, password_hash, full_name)
                    VALUES
                    (:role_id, :username, :email, :password_hash, :full_name)
                ");

                $stmt->execute([
                    'role_id' => $roleId,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'full_name' => $name
                ]);

                $userId = (int)$pdo->lastInsertId();

                $employeeCode = 'FND-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

                $stmt = $pdo->prepare("
                    INSERT INTO employees
                    (user_id, employee_code, employment_type, hire_date)
                    VALUES (:user_id, :employee_code, 'founder', CURDATE())
                ");

                $stmt->execute([
                    'user_id' => $userId,
                    'employee_code' => $employeeCode
                ]);

                $employeeId = (int)$pdo->lastInsertId();

                $stmt = $pdo->prepare("
                    INSERT INTO founders (employee_id, founder_since)
                    VALUES (:employee_id, CURDATE())
                ");

                $stmt->execute(['employee_id' => $employeeId]);

                $pdo->commit();

                unset($_SESSION['setup_token']);

                exit('Akun founder berhasil dibuat. Hapus file setup-founder.php, lalu login melalui halaman login.');

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());
                $error = 'Gagal membuat akun. Periksa data dan konfigurasi database.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup Founder - SORAIWEB</title>
<style>
body {
    margin: 0;
    min-height: 100vh;
    display: grid;
    place-items: center;
    background: #f5f4f1;
    font-family: Arial, sans-serif;
    color: #302820;
}
form {
    width: min(400px, calc(100% - 40px));
    padding: 28px;
    background: white;
    border: 1px solid #e5e0d8;
    border-radius: 14px;
}
h2 { margin-top: 0; }
input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    margin: 7px 0 15px;
    border: 1px solid #ddd5ca;
    border-radius: 8px;
}
button {
    width: 100%;
    padding: 12px;
    border: 0;
    border-radius: 8px;
    background: #574638;
    color: white;
    cursor: pointer;
}
.error { color: #b42318; font-size: 13px; }
</style>
</head>
<body>
<form method="POST">
    <h2>SORAIWEB</h2>
    <p>Buat akun founder pertama.</p>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <input type="hidden" name="token"
        value="<?= htmlspecialchars($_SESSION['setup_token']) ?>">

    <label>Nama lengkap</label>
    <input name="full_name" required>

    <label>Username</label>
    <input name="username" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password (minimal 12 karakter)</label>
    <input type="password" name="password" required minlength="12">

    <label>Konfirmasi password</label>
    <input type="password" name="confirm_password" required minlength="12">

    <button type="submit">Buat Akun Founder</button>
</form>
</body>
</html>
