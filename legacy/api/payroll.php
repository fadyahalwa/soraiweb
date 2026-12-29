<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

$user = require_roles(['super_admin', 'founder']);

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)$user['id'];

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
    $runsTable = table_exists($pdo, 'payroll')
        ? 'payroll'
        : (table_exists($pdo, 'payroll_runs')
            ? 'payroll_runs'
            : (table_exists($pdo, 'payrolls') ? 'payrolls' : null));

    $accounts = [];
    if (table_exists($pdo, 'financial_accounts')) {
        if (table_exists($pdo, 'transactions')) {
            $stmt = $pdo->query("
                SELECT
                    fa.id,
                    fa.name AS account_name,
                    fa.account_type,
                    fa.opening_balance,
                    (
                        fa.opening_balance + COALESCE(SUM(
                            CASE
                                WHEN t.transaction_type IN ('income', 'equity')
                                     AND t.account_id = fa.id
                                    THEN t.amount
                                WHEN t.transaction_type = 'transfer'
                                     AND t.counter_account_id = fa.id
                                    THEN t.amount
                                WHEN t.transaction_type IN ('expense', 'transfer')
                                     AND t.account_id = fa.id
                                    THEN -t.amount
                                ELSE 0
                            END
                        ), 0)
                    ) AS current_balance
                FROM financial_accounts fa
                LEFT JOIN transactions t
                    ON t.account_id = fa.id OR t.counter_account_id = fa.id
                WHERE fa.is_active = 1
                GROUP BY fa.id, fa.name, fa.account_type, fa.opening_balance
                ORDER BY fa.id ASC
            ");
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->query("
                SELECT
                    fa.id,
                    fa.name AS account_name,
                    fa.account_type,
                    fa.opening_balance,
                    fa.opening_balance AS current_balance
                FROM financial_accounts fa
                WHERE fa.is_active = 1
                ORDER BY fa.id ASC
            ");
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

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
        'accounts' => $accounts,
        'founders' => $founders,
        'runs' => $runs,
    ]);
}

if ($method === 'POST') {
    require_csrf_token();

    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) {
        json_response(['error' => 'Format JSON tidak valid'], 400);
    }

    $period = trim((string)($input['period'] ?? date('Y-m')));
    if (!preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
        json_response(['error' => 'Periode harus YYYY-MM'], 422);
    }

    $year = (int)$matches[1];
    $month = (int)$matches[2];
    if (!checkdate($month, 1, $year)) {
        json_response(['error' => 'Periode tidak valid'], 422);
    }

    $runsTable = table_exists($pdo, 'payroll')
        ? 'payroll'
        : (table_exists($pdo, 'payroll_runs')
            ? 'payroll_runs'
            : (table_exists($pdo, 'payrolls') ? 'payrolls' : null));

    if ($runsTable === null) {
        json_response(['error' => 'Tabel payroll belum ada di database'], 404);
    }

    $cols = get_columns($pdo, $runsTable);
    $data = [];
    $params = [];

    if (in_array('period_start', $cols, true) && in_array('period_end', $cols, true)) {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-d', strtotime($startDate . ' +1 month -1 day'));
        $data['period_start'] = $startDate;
        $data['period_end'] = $endDate;
    } else {
        foreach (['period_month', 'period', 'month'] as $c) {
            if (in_array($c, $cols, true)) {
                $data[$c] = $period;
                break;
            }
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
        $newId = (int)$pdo->lastInsertId();

        log_activity(
            $pdo,
            $userId,
            'create_payroll_draft',
            $runsTable,
            $newId,
            'Membuat draft payroll periode ' . $period
        );

        json_response([
            'message' => 'Draft payroll berhasil dibuat',
            'id' => $newId,
            'table' => $runsTable,
        ], 201);
    } catch (Throwable $e) {
        error_log('payroll POST error: ' . $e->getMessage());
        json_response(['error' => 'Gagal membuat draft payroll'], 500);
    }
}

json_response(['error' => 'Method tidak diizinkan'], 405);
