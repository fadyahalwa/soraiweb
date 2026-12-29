<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

$user = require_auth();

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = (int)$user['id'];

if ($method === 'GET') {
    $month = trim((string)($_GET['month'] ?? ''));

    $where = '';
    $params = [];

    if ($month !== '') {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $matches)) {
            json_response(['error' => 'Format bulan tidak valid'], 422);
        }

        $year = (int)$matches[1];
        $monthNumber = (int)$matches[2];

        if (!checkdate($monthNumber, 1, $year)) {
            json_response(['error' => 'Bulan tidak valid'], 422);
        }

        $startDate = sprintf('%04d-%02d-01', $year, $monthNumber);
        $endDate = date('Y-m-d', strtotime($startDate . ' +1 month'));

        $where = 'WHERE t.transaction_date >= :start_date
                  AND t.transaction_date < :end_date';

        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    $stmt = $pdo->prepare("
        SELECT
            t.id,
            t.account_id,
            t.counter_account_id,
            a.name AS account_name,
            ca.name AS counter_account_name,
            t.transaction_date,
            CASE
                WHEN t.transaction_type = 'equity' THEN 'capital_in'
                ELSE t.transaction_type
            END AS type,
            tc.name AS category,
            t.amount,
            t.description,
            COALESCE(
                t.reference_number,
                CONCAT('TRX-', LPAD(t.id, 6, '0'))
            ) AS transaction_code,
            t.created_at
        FROM transactions t
        LEFT JOIN financial_accounts a ON a.id = t.account_id
        LEFT JOIN financial_accounts ca ON ca.id = t.counter_account_id
        LEFT JOIN transaction_categories tc ON tc.id = t.category_id
        {$where}
        ORDER BY t.transaction_date DESC, t.id DESC
        LIMIT 100
    ");

    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    $sumStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(
                CASE
                    WHEN t.transaction_type = 'income'
                    THEN t.amount ELSE 0
                END
            ), 0) AS total_income,
            COALESCE(SUM(
                CASE
                    WHEN t.transaction_type = 'expense'
                    THEN t.amount ELSE 0
                END
            ), 0) AS total_expense
        FROM transactions t
        {$where}
    ");

    $sumStmt->execute($params);
    $summary = $sumStmt->fetch();

    $totalIncome = (float)$summary['total_income'];
    $totalExpense = (float)$summary['total_expense'];

    json_response([
        'transactions' => $transactions,
        'summary' => [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net' => $totalIncome - $totalExpense,
        ],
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

    $accountId = (int)($input['account_id'] ?? 0);
    $counterAccountId = (int)($input['counter_account_id'] ?? 0);

    $type = trim((string)($input['type'] ?? ''));
    $category = trim((string)($input['category'] ?? 'Umum'));
    $amount = (float)($input['amount'] ?? 0);
    $description = trim((string)($input['description'] ?? ''));

    $txDate = trim((string)(
        $input['transaction_date'] ?? date('Y-m-d')
    ));

    $typeMapping = [
        'income' => 'income',
        'expense' => 'expense',
        'capital_in' => 'equity',
        'equity' => 'equity',
        'reimbursement' => 'expense',
        'transfer' => 'transfer',
    ];

    if (!isset($typeMapping[$type])) {
        json_response(['error' => 'Tipe transaksi tidak valid'], 422);
    }

    $transactionType = $typeMapping[$type];

    if ($accountId <= 0) {
        json_response(['error' => 'Akun keuangan wajib dipilih'], 422);
    }

    if ($amount <= 0) {
        json_response(['error' => 'Nominal harus lebih dari 0'], 422);
    }

    if (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $txDate) ||
        !checkdate(
            (int)substr($txDate, 5, 2),
            (int)substr($txDate, 8, 2),
            (int)substr($txDate, 0, 4)
        )
    ) {
        json_response(['error' => 'Tanggal transaksi tidak valid'], 422);
    }

    if ($transactionType === 'transfer') {
        if (
            $counterAccountId <= 0 ||
            $counterAccountId === $accountId
        ) {
            json_response([
                'error' => 'Pilih akun tujuan transfer yang berbeda'
            ], 422);
        }
    } else {
        $counterAccountId = 0;
    }

    $txCode = 'TRX-' . date('YmdHis') . '-' . random_int(100, 999);

    try {
        $pdo->beginTransaction();

        $accountStmt = $pdo->prepare("
            SELECT id
            FROM financial_accounts
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ");

        $accountStmt->execute(['id' => $accountId]);

        if (!$accountStmt->fetch()) {
            $pdo->rollBack();
            json_response(['error' => 'Akun keuangan tidak ditemukan atau tidak aktif'], 422);
        }

        if ($transactionType === 'transfer') {
            $accountStmt->execute(['id' => $counterAccountId]);

            if (!$accountStmt->fetch()) {
                $pdo->rollBack();
                json_response(['error' => 'Akun tujuan tidak ditemukan atau tidak aktif'], 422);
            }
        }

        $categoryName = $category !== '' ? $category : 'Umum';
        $categoryStmt = $pdo->prepare("
            SELECT id
            FROM transaction_categories
            WHERE name = :name
              AND transaction_type = :type
            LIMIT 1
        ");

        $categoryStmt->execute([
            'name' => $categoryName,
            'type' => $transactionType,
        ]);

        $categoryRow = $categoryStmt->fetch();

        if ($categoryRow) {
            $categoryId = (int)$categoryRow['id'];
        } else {
            $insertCategory = $pdo->prepare("
                INSERT INTO transaction_categories (
                    name,
                    transaction_type,
                    description,
                    is_active
                ) VALUES (
                    :name,
                    :type,
                    NULL,
                    1
                )
            ");

            $insertCategory->execute([
                'name' => $categoryName,
                'type' => $transactionType,
            ]);

            $categoryId = (int)$pdo->lastInsertId();
        }

        $insert = $pdo->prepare("
            INSERT INTO transactions (
                account_id,
                category_id,
                created_by,
                transaction_date,
                transaction_type,
                amount,
                description,
                reference_number,
                counter_account_id
            ) VALUES (
                :account_id,
                :category_id,
                :created_by,
                :transaction_date,
                :transaction_type,
                :amount,
                :description,
                :reference_number,
                :counter_account_id
            )
        ");

        $finalDesc = $description !== '' ? $description : $categoryName;
        $insert->execute([
            'account_id' => $accountId,
            'category_id' => $categoryId,
            'created_by' => $userId,
            'transaction_date' => $txDate,
            'transaction_type' => $transactionType,
            'amount' => number_format($amount, 2, '.', ''),
            'description' => $finalDesc,
            'reference_number' => $txCode,
            'counter_account_id' => $counterAccountId > 0
                ? $counterAccountId
                : null,
        ]);

        $newId = (int)$pdo->lastInsertId();

        $pdo->commit();

        log_activity(
            $pdo,
            $userId,
            'create_transaction',
            'transaction',
            $newId,
            "Mencatat transaksi {$transactionType} {$txCode} Rp " . number_format($amount, 0, ',', '.')
        );

        json_response([
            'message' => 'Transaksi berhasil dicatat',
            'id' => $newId,
            'transaction_code' => $txCode,
        ], 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        json_response([
            'error' => 'Gagal menyimpan transaksi'
        ], 500);
    }
}

json_response(['error' => 'Method tidak diizinkan'], 405);
