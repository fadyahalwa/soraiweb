<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

start_app_session();

if (empty($_SESSION['user']['id'])) {
    json_response(['error' => 'Silakan login terlebih dahulu'], 401);
}

$role = (string)($_SESSION['user']['role'] ?? '');
if ($role !== 'founder') {
    json_response(['error' => 'Akses payroll khusus founder'], 403);
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)$_SESSION['user']['id'];

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t LIMIT 1'
    );
    $stmt->execute(['t' => $table]);
    return (bool)$stmt->fetchColumn();
}

function get_columns(PDO $pdo, string $table): array
{
    $safeTable = str_replace('`', '', $table);
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`");
    $cols = [];
    foreach ($stmt->fetchAll() as $row) {
        if (!empty($row['Field'])) {
            $cols[] = (string)$row['Field'];
        }
    }
    return $cols;
}

if ($method === 'GET') {
    $runsTable = table_exists($pdo, 'payroll_runs')
        ? 'payroll_runs'
        : (table_exists($pdo, 'payrolls') ? 'payrolls' : null);

    $founders = [];

    if (table_exists($pdo, 'founders')) {
        $stmt = $pdo->query("
    SELECT
        f.id,
        u.id AS user_id,
        u.full_name,
        u.email
    FROM founders f
    INNER JOIN employees e ON e.id = f.employee_id
    INNER JOIN users u ON u.id = e.user_id
    ORDER BY f.id ASC
");
        $founders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $runs = [];

    if ($runsTable !== null) {
        $stmt = $pdo->query("SELECT * FROM `{$runsTable}` ORDER BY `id` DESC LIMIT 25");
        $runs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    json_response([
        'runs_table' => $runsTable,
        'founders' => $founders,
        'runs' => $runs,
    ]);
}

if ($method === 'POST') {
    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) {
        json_response(['error' => 'Format JSON tidak valid'], 400);
    }

    $period = trim((string)($input['period'] ?? date('Y-m')));
    if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
        json_response(['error' => 'Periode harus YYYY-MM'], 422);
    }

    $runsTable = table_exists($pdo, 'payroll_runs')
        ? 'payroll_runs'
        : (table_exists($pdo, 'payrolls') ? 'payrolls' : null);
    if ($runsTable === null) {
        json_response(['error' => 'Tabel payroll_runs / payrolls belum ada di database'], 404);
    }

    $cols = get_columns($pdo, $runsTable);
    $data = [];
    $params = [];

    foreach (['period_month', 'period', 'month'] as $c) {
        if (in_array($c, $cols, true)) {
            $data[$c] = $period;
            break;
        }
    }
    if (in_array('status', $cols, true)) {
        $data['status'] = 'draft';
    }
    if (in_array('created_by', $cols, true)) {
        $data['created_by'] = $userId;
    }
    if (in_array('notes', $cols, true) && !empty($input['notes'])) {
        $data['notes'] = trim((string)$input['notes']);
    }

    if (!$data) {
        json_response(['error' => 'Kolom tabel payroll tidak dikenali'], 422);
    }

    $colSql = '`' . implode('`, `', array_keys($data)) . '`';
    $valSql = ':' . implode(', :', array_keys($data));
    foreach ($data as $k => $v) {
        $params[$k] = $v;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO `{$runsTable}` ({$colSql}) VALUES ({$valSql})");
        $stmt->execute($params);
        json_response([
            'message' => 'Draft payroll berhasil dibuat',
            'id' => (int)$pdo->lastInsertId(),
            'table' => $runsTable,
        ], 201);
    } catch (Throwable $e) {
        error_log('payroll POST error: ' . $e->getMessage());
        json_response(['error' => 'Gagal membuat draft payroll'], 500);
    }
}

json_response(['error' => 'Method tidak diizinkan'], 405);
