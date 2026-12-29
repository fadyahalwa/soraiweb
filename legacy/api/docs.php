<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

$user = require_founder_auth();
$pdo = db();

$stmt = $pdo->prepare("
    SELECT r.name
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE u.id = ?
      AND u.is_active = 1
    LIMIT 1
");
$stmt->execute([(int)($user['id'] ?? 0)]);
$roleName = (string)$stmt->fetchColumn();
if ($roleName === '') {
    json_response(['error' => 'Role pengguna tidak ditemukan.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)($user['id'] ?? 0);
$storageDir = dirname(__DIR__) . '/storage/documents';

function canAccessDocument(array $document, string $role): bool
{
    if (in_array($role, ['super_admin', 'founder'], true)) {
        return true;
    }

    if ($document['access_level'] === 'all') {
        return true;
    }

    if ($document['access_level'] === 'management') {
        return in_array($role, ['admin'], true);
    }

    return false;
}

function canManageDocuments(string $role): bool
{
    return in_array($role, ['super_admin', 'founder', 'admin'], true);
}

function getDocument(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            d.*,
            dc.name AS category_name,
            u.full_name AS uploader_name
        FROM documents d
        INNER JOIN document_categories dc ON dc.id = d.category_id
        LEFT JOIN users u ON u.id = d.uploaded_by
        WHERE d.id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    return $document ?: null;
}

function getSafeDocumentPath(string $filePath, string $storageDir): ?string
{
    $realStorage = realpath($storageDir);

    if (!$realStorage) {
        return null;
    }

    $path = dirname(__DIR__) . '/' . ltrim($filePath, '/\\');
    $realPath = realpath($path);

    if (
        !$realPath ||
        !str_starts_with($realPath, $realStorage . DIRECTORY_SEPARATOR) ||
        !is_file($realPath)
    ) {
        return null;
    }

    return $realPath;
}

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'download') {
        $id = (int)($_GET['id'] ?? 0);
        $document = getDocument($pdo, $id);

        if (!$document || !canAccessDocument($document, $roleName)) {
            http_response_code(404);
            exit('Dokumen tidak ditemukan.');
        }

        $realPath = getSafeDocumentPath($document['file_path'], $storageDir);

        if (!$realPath) {
            http_response_code(404);
            exit('File tidak ditemukan.');
        }

        $mimeType = $document['mime_type'] ?: mime_content_type($realPath);
$extension = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));

if ($extension === '') {
    $extensions = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
    ];

    $extension = $extensions[$mimeType] ?? 'bin';
}

$fileName = 'dokumen-' . $id . '.' . $extension;

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($realPath));
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('X-Content-Type-Options: nosniff');

        readfile($realPath);
        exit;
    }

    if ($action !== 'list') {
        json_response(['error' => 'Aksi tidak dikenal.'], 422);
    }

    $stmt = $pdo->query("
        SELECT id, name, description
        FROM document_categories
        ORDER BY name ASC
    ");

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT
            d.id,
            d.category_id,
            dc.name AS category_name,
            d.title,
            d.document_number,
            d.file_size,
            d.related_type,
            d.related_id,
            d.issue_date,
            d.expiry_date,
            d.access_level,
            d.created_at,
            u.full_name AS uploader_name
        FROM documents d
        INNER JOIN document_categories dc ON dc.id = d.category_id
        LEFT JOIN users u ON u.id = d.uploaded_by
        ORDER BY d.created_at DESC
    ");

    $documents = array_values(array_filter(
        $stmt->fetchAll(PDO::FETCH_ASSOC),
        fn($doc) => canAccessDocument($doc, $roleName)
    ));

    json_response([
        'categories' => $categories,
        'documents' => $documents
    ]);
}

if ($method === 'POST') {
    require_csrf_token();

    $action = $_POST['action'] ?? '';

    if (!canManageDocuments($roleName)) {
        json_response(['error' => 'Kamu tidak memiliki izin mengelola dokumen.'], 403);
    }

    if ($action === 'upload') {
        if (
            !isset($_FILES['file']) ||
            $_FILES['file']['error'] !== UPLOAD_ERR_OK
        ) {
            json_response(['error' => 'File gagal diunggah.'], 422);
        }

        $file = $_FILES['file'];
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');

        if ($categoryId < 1 || $title === '') {
            json_response(['error' => 'Kategori dan judul wajib diisi.'], 422);
        }

        if (strlen($title) > 180) {
            json_response(['error' => 'Judul maksimal 180 karakter.'], 422);
        }

        $stmt = $pdo->prepare("
            SELECT id FROM document_categories WHERE id = ? LIMIT 1
        ");
        $stmt->execute([$categoryId]);

        if (!$stmt->fetchColumn()) {
            json_response(['error' => 'Kategori tidak ditemukan.'], 404);
        }

        $maxSize = 10 * 1024 * 1024;

        if ($file['size'] <= 0 || $file['size'] > $maxSize) {
            json_response(['error' => 'Ukuran file harus antara 1 byte sampai 10 MB.'], 422);
        }

        $allowed = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            json_response(['error' => 'Format file tidak didukung.'], 422);
        }

        $accessLevel = $_POST['access_level'] ?? 'management';

        if (!in_array($accessLevel, ['all', 'founder_only', 'management'], true)) {
            json_response(['error' => 'Level akses tidak valid.'], 422);
        }

        $relatedType = $_POST['related_type'] ?? 'company';

        if (!in_array(
            $relatedType,
            ['company', 'client', 'project', 'employee'],
            true
        )) {
            json_response(['error' => 'Jenis relasi tidak valid.'], 422);
        }

        if (!is_dir($storageDir) && !mkdir($storageDir, 0750, true)) {
            json_response(['error' => 'Folder penyimpanan gagal dibuat.'], 500);
        }

        $fileName = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
        $destination = $storageDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            json_response(['error' => 'File gagal disimpan.'], 500);
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO documents (
                    category_id,
                    uploaded_by,
                    title,
                    document_number,
                    file_path,
                    mime_type,
                    file_size,
                    related_type,
                    related_id,
                    issue_date,
                    expiry_date,
                    access_level
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $categoryId,
                $userId,
                $title,
                !empty($_POST['document_number']) ? trim($_POST['document_number']) : null,
                'storage/documents/' . $fileName,
                $mime,
                $file['size'],
                $relatedType,
                !empty($_POST['related_id']) ? (int)$_POST['related_id'] : null,
                !empty($_POST['issue_date']) ? $_POST['issue_date'] : null,
                !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null,
                $accessLevel
            ]);

            $docId = (int)$pdo->lastInsertId();

            log_activity(
                $pdo,
                $userId,
                'upload_document',
                'document',
                $docId,
                'Mengunggah dokumen: ' . $title
            );

            json_response([
                'success' => true,
                'id' => $docId,
                'message' => 'Dokumen berhasil diunggah.'
            ]);
        } catch (Throwable $e) {
            if (is_file($destination)) {
                unlink($destination);
            }

            json_response(['error' => 'Gagal menyimpan data dokumen.'], 500);
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $document = getDocument($pdo, $id);

        if (!$document) {
            json_response(['error' => 'Dokumen tidak ditemukan.'], 404);
        }

        $realPath = getSafeDocumentPath($document['file_path'], $storageDir);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
            $stmt->execute([$id]);

            $pdo->commit();

            if ($realPath && is_file($realPath)) {
                unlink($realPath);
            }

            log_activity(
                $pdo,
                $userId,
                'delete_document',
                'document',
                $id,
                'Menghapus dokumen: ' . (string)$document['title']
            );

            json_response([
                'success' => true,
                'message' => 'Dokumen berhasil dihapus.'
            ]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            json_response(['error' => 'Gagal menghapus dokumen.'], 500);
        }
    }

    json_response(['error' => 'Aksi tidak dikenal.'], 422);
}

json_response(['error' => 'Method tidak diizinkan.'], 405);
