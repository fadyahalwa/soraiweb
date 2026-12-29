<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

$user = require_roles(['super_admin', 'founder']);

$pdo = db();
$userId = (int)$user['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT
            fc.id,
            fc.founder_id,
            u.full_name,
            fc.account_id,
            a.name AS account_name,
            fc.transaction_id,
            fc.contribution_date,
            fc.amount,
            fc.contribution_type,
            fc.description
        FROM founder_capital fc
        INNER JOIN founders f ON f.id = fc.founder_id
        INNER JOIN employees e ON e.id = f.employee_id
        INNER JOIN users u ON u.id = e.user_id
        LEFT JOIN financial_accounts a ON a.id = fc.account_id
        ORDER BY fc.contribution_date DESC, fc.id DESC
    ");
    $stmt->execute();
    $contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summaryStmt = $pdo->query("
        SELECT
            f.id AS founder_id,
            u.full_name,
            COALESCE(SUM(fc.amount), 0) AS total_amount
        FROM founders f
        INNER JOIN employees e ON e.id = f.employee_id
        INNER JOIN users u ON u.id = e.user_id
        LEFT JOIN founder_capital fc ON fc.founder_id = f.id
        GROUP BY f.id, u.full_name
        ORDER BY f.id ASC
    ");
    $summaryByFounder = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalCapital = 0.0;
    foreach ($summaryByFounder as $row) {
        $totalCapital += (float)$row['total_amount'];
    }

    json_response([
        'contributions' => $contributions,
        'summary_by_founder' => $summaryByFounder,
        'total_capital' => $totalCapital,
    ]);
}

if ($method === 'POST') {
    require_csrf_token();

    $input = json_decode(
        (string)file_get_contents('php://input'),
        true
    );

    if (!is_array($input)) {
        json_response(['error' => 'Format JSON tidak valid'], 400);
    }

    $founderId = (int)($input['founder_id'] ?? 0);
    $accountId = (int)($input['account_id'] ?? 0);
    $amount = (float)($input['amount'] ?? 0);
    $date = trim((string)($input['contribution_date'] ?? date('Y-m-d')));
    $description = trim((string)($input['description'] ?? ''));

    if ($founderId <= 0 || $accountId <= 0) {
        json_response(['error' => 'Pendiri dan akun wajib dipilih'], 422);
    }

    if ($amount <= 0) {
        json_response(['error' => 'Nominal harus lebih dari 0'], 422);
    }

    if (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
        !checkdate(
            (int)substr($date, 5, 2),
            (int)substr($date, 8, 2),
            (int)substr($date, 0, 4)
        )
    ) {
        json_response(['error' => 'Tanggal setoran tidak valid'], 422);
    }

    try {
        $pdo->beginTransaction();

        $founderStmt = $pdo->prepare("
            SELECT id
            FROM founders
            WHERE id = :id
            LIMIT 1
        ");
        $founderStmt->execute(['id' => $founderId]);

        if (!$founderStmt->fetch()) {
            $pdo->rollBack();
            json_response(['error' => 'Data pendiri tidak ditemukan'], 404);
        }

        $accountStmt = $pdo->prepare("
            SELECT id
            FROM financial_accounts
            WHERE id = :id
              AND is_active = 1
            LIMIT 1
        ");
        $accountStmt->execute(['id' => $accountId]);

        if (!$accountStmt->fetch()) {
            $pdo->rollBack();
            json_response(['error' => 'Akun keuangan tidak ditemukan atau tidak aktif'], 422);
        }

        $categoryStmt = $pdo->prepare("
            SELECT id
            FROM transaction_categories
            WHERE name = 'Modal Pendiri'
              AND transaction_type = 'equity'
            LIMIT 1
        ");
        $categoryStmt->execute();

        $category = $categoryStmt->fetch();

        if (!$category) {
            $pdo->rollBack();
            json_response(['error' => 'Kategori Modal Pendiri belum tersedia'], 422);
        }

        $reference = 'CAP-' . date('YmdHis') . '-' . random_int(100, 999);
        $finalDesc = $description !== '' ? $description : 'Setoran modal pendiri';

        $transactionStmt = $pdo->prepare("
            INSERT INTO transactions (
                account_id,
                category_id,
                created_by,
                transaction_date,
                transaction_type,
                amount,
                description,
                reference_number
            ) VALUES (
                :account_id,
                :category_id,
                :created_by,
                :transaction_date,
                'equity',
                :amount,
                :description,
                :reference_number
            )
        ");

        $transactionStmt->execute([
            'account_id' => $accountId,
            'category_id' => (int)$category['id'],
            'created_by' => $userId,
            'transaction_date' => $date,
            'amount' => number_format($amount, 2, '.', ''),
            'description' => $finalDesc,
            'reference_number' => $reference,
        ]);

        $transactionId = (int)$pdo->lastInsertId();

        $capitalStmt = $pdo->prepare("
            INSERT INTO founder_capital (
                founder_id,
                account_id,
                transaction_id,
                contribution_date,
                amount,
                contribution_type,
                description
            ) VALUES (
                :founder_id,
                :account_id,
                :transaction_id,
                :contribution_date,
                :amount,
                'cash',
                :description
            )
        ");

        $capitalStmt->execute([
            'founder_id' => $founderId,
            'account_id' => $accountId,
            'transaction_id' => $transactionId,
            'contribution_date' => $date,
            'amount' => number_format($amount, 2, '.', ''),
            'description' => $finalDesc,
        ]);

        $capitalId = (int)$pdo->lastInsertId();

        $pdo->commit();

        log_activity(
            $pdo,
            $userId,
            'record_founder_capital',
            'founder_capital',
            $capitalId,
            "Mencatat setoran modal pendiri {$reference} Rp " . number_format($amount, 0, ',', '.')
        );

        json_response([
            'message' => 'Setoran modal berhasil dicatat',
            'id' => $capitalId,
            'transaction_id' => $transactionId,
            'reference_number' => $reference,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        json_response([
            'error' => 'Gagal mencatat setoran modal'
        ], 500);
    }
}

json_response(['error' => 'Method tidak diizinkan'], 405);
