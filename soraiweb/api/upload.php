<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

start_app_session();

if (empty($_SESSION['user']['id'])) {
    json_response(['error' => 'Silakan login terlebih dahulu'], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['error' => 'Method tidak diizinkan'], 405);
}

if (empty($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
    json_response(['error' => 'File avatar wajib dipilih'], 422);
}

$file = $_FILES['avatar'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_response(['error' => 'Gagal mengupload file'], 400);
}

$maxBytes = 2 * 1024 * 1024;
if (($file['size'] ?? 0) > $maxBytes) {
    json_response(['error' => 'Ukuran file maksimal 2 MB'], 422);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file((string)$file['tmp_name']);
$extMap = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!isset($extMap[$mime])) {
    json_response(['error' => 'Format harus JPG, PNG, atau WEBP'], 422);
}

$userId = (int)$_SESSION['user']['id'];
$uploadDir = __DIR__ . '/../public/uploads/avatars';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
    json_response(['error' => 'Folder upload tidak dapat dibuat'], 500);
}

$filename = 'user_' . $userId . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
$targetPath = $uploadDir . '/' . $filename;

if (!move_uploaded_file((string)$file['tmp_name'], $targetPath)) {
    json_response(['error' => 'Gagal menyimpan file ke server'], 500);
}

$relativePath = 'uploads/avatars/' . $filename;
$_SESSION['user']['avatar_path'] = $relativePath;

try {
    $pdo = db();
    $chk = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'avatar_path'");
    if ($chk && $chk->fetch()) {
        $stmt = $pdo->prepare('UPDATE `users` SET `avatar_path` = :path WHERE `id` = :id');
        $stmt->execute(['path' => $relativePath, 'id' => $userId]);
    }
} catch (Throwable $e) {
}

json_response([
    'message' => 'Foto profil berhasil diperbarui',
    'avatar_path' => $relativePath,
    'url' => $relativePath . '?v=' . time(),
]);
