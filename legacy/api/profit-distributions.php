<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

$user = require_roles(['super_admin', 'founder']);

$pdo = db();
$userId = (int)$user['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function getFounderId(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT f.id
        FROM founders f
        INNER JOIN employees e ON e.id = f.employee_id
        WHERE e.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);

    return (int)$stmt->fetchColumn();
}

function cancelDistributionPeriod(PDO $pdo, string $start, string $end): void
{
    $stmt = $pdo->prepare("
        UPDATE profit_distributions
        SET status = 'cancelled'
        WHERE period_start = ?
          AND period_end = ?
          AND status = 'planned'
    ");
    $stmt->execute([$start, $end]);

    $stmt = $pdo->prepare("
        UPDATE company_reserve_allocations
        SET status = 'cancelled'
        WHERE period_start = ?
          AND period_end = ?
          AND status = 'planned'
    ");
    $stmt->execute([$start, $end]);
}

$founderId = getFounderId($pdo, $userId);

if ($founderId <= 0) {
    json_response(['error' => 'Data pendiri tidak ditemukan'], 404);
}

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT
            pd.id,
            DATE_FORMAT(pd.period_start, '%Y-%m') AS period_month,
            pd.period_start,
            pd.period_end,
            pd.amount,
            pd.distribution_date,
            pd.status,
            u.full_name AS founder_name,
            a.name AS account_name,
            (
                SELECT COUNT(*)
                FROM profit_distribution_approvals pda
                WHERE pda.distribution_id = pd.id
                  AND pda.status = 'approved'
            ) AS approved_count,
            (
                SELECT COUNT(*)
                FROM profit_distribution_approvals pda
                WHERE pda.distribution_id = pd.id
                  AND pda.status = 'rejected'
            ) AS rejected_count,
            (
                SELECT pda.status
                FROM profit_distribution_approvals pda
                WHERE pda.distribution_id = pd.id
                  AND pda.founder_id = ?
                LIMIT 1
            ) AS my_approval,
            cra.amount AS reserve_amount,
            cra.status AS reserve_status
        FROM profit_distributions pd
        INNER JOIN founders f ON f.id = pd.founder_id
        INNER JOIN employees e ON e.id = f.employee_id
        INNER JOIN users u ON u.id = e.user_id
        LEFT JOIN financial_accounts a ON a.id = pd.account_id
        LEFT JOIN company_reserve_allocations cra
            ON cra.period_start = pd.period_start
           AND cra.period_end = pd.period_end
        ORDER BY pd.period_start DESC, pd.id DESC
    ");

    $stmt->execute([$founderId]);
    $distributions = $stmt->fetchAll();

    $approvalStmt = $pdo->prepare("
        SELECT
            pda.founder_id,
            u.full_name,
            pda.status,
            pda.notes,
            pda.approved_at
        FROM profit_distribution_approvals pda
        INNER JOIN founders f ON f.id = pda.founder_id
        INNER JOIN employees e ON e.id = f.employee_id
        INNER JOIN users u ON u.id = e.user_id
        WHERE pda.distribution_id = ?
        ORDER BY pda.founder_id
    ");

    foreach ($distributions as &$distribution) {
        $approvalStmt->execute([$distribution['id']]);
        $distribution['approvals'] = $approvalStmt->fetchAll();
    }

    unset($distribution);

    json_response([
        'distributions' => $distributions
    ]);
}
if ($method === 'POST') {
    require_csrf_token();

    $input = json_decode((string)file_get_contents('php://input'), true);

    if (!is_array($input)) {
        json_response(['error' => 'Format JSON tidak valid'], 400);
    }

    $action = trim((string)($input['action'] ?? ''));

    if ($action === 'approve') {
        $distributionId = (int)($input['distribution_id'] ?? 0);
        $decision = trim((string)($input['decision'] ?? ''));
        $notes = trim((string)($input['notes'] ?? ''));

        if ($distributionId <= 0 ||
            !in_array($decision, ['approved', 'rejected'], true)) {
            json_response(['error' => 'Data persetujuan tidak valid'], 422);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT period_start, period_end, status
                FROM profit_distributions
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->execute([$distributionId]);
            $distribution = $stmt->fetch();

            if (!$distribution || $distribution['status'] !== 'planned') {
                $pdo->rollBack();
                json_response(['error' => 'Draft tidak tersedia'], 422);
            }

            $stmt = $pdo->prepare("
                SELECT id, status
                FROM profit_distribution_approvals
                WHERE distribution_id = ?
                  AND founder_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$distributionId, $founderId]);
            $approval = $stmt->fetch();

            if (!$approval || $approval['status'] !== 'pending') {
                $pdo->rollBack();
                json_response([
                    'error' => 'Persetujuan sudah diberikan atau tidak tersedia'
                ], 422);
            }

            $stmt = $pdo->prepare("
                UPDATE profit_distribution_approvals
                SET status = ?, notes = ?, approved_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $decision,
                $notes !== '' ? $notes : null,
                $approval['id']
            ]);

            if ($decision === 'rejected') {
                cancelDistributionPeriod(
                    $pdo,
                    $distribution['period_start'],
                    $distribution['period_end']
                );
            }

            $pdo->commit();

            log_activity(
                $pdo,
                $userId,
                $decision === 'approved' ? 'approve_profit_distribution' : 'reject_profit_distribution',
                'profit_distribution',
                $distributionId,
                ($decision === 'approved' ? 'Menyetujui' : 'Menolak') . ' pembagian laba ID #' . $distributionId
            );

            json_response([
                'message' => $decision === 'approved'
                    ? 'Persetujuan berhasil dicatat'
                    : 'Pembagian laba periode ini ditolak dan dibatalkan'
            ]);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            json_response(['error' => 'Gagal menyimpan persetujuan'], 500);
        }
    }

    if ($action === 'create') {
        $period = trim((string)($input['period'] ?? ''));

        if (!preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
            json_response(['error' => 'Format periode tidak valid'], 422);
        }

        $year = (int)$matches[1];
        $month = (int)$matches[2];

        if (!checkdate($month, 1, $year)) {
            json_response(['error' => 'Periode tidak valid'], 422);
        }

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-d', strtotime($startDate . ' +1 month -1 day'));

        if ($endDate >= date('Y-m-d')) {
            json_response([
                'error' => 'Periode belum berakhir'
            ], 422);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT id
                FROM profit_distributions
                WHERE period_start = ?
                  AND period_end = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->execute([$startDate, $endDate]);

            if ($stmt->fetch()) {
                $pdo->rollBack();
                json_response([
                    'error' => 'Draft periode ini sudah pernah dibuat'
                ], 409);
            }

           $stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN t.transaction_type = 'income' THEN t.amount
                ELSE 0
            END
        ), 0) -
        COALESCE(SUM(
            CASE
                WHEN t.transaction_type = 'expense'
                 AND tc.name <> 'Pembagian Laba Founder'
                THEN t.amount
                ELSE 0
            END
        ), 0)
    FROM transactions t
    INNER JOIN transaction_categories tc ON tc.id = t.category_id
    WHERE t.transaction_date BETWEEN ? AND ?
");
$stmt->execute([$startDate, $endDate]);

            $netProfit = (float)$stmt->fetchColumn();

            if ($netProfit <= 0) {
                $pdo->rollBack();
                json_response([
                    'error' => 'Tidak ada laba bersih positif untuk dibagikan'
                ], 422);
            }

            $founders = $pdo->query("
                SELECT id FROM founders ORDER BY id
            ")->fetchAll();

            if (count($founders) !== 2) {
                $pdo->rollBack();
                json_response([
                    'error' => 'Sistem membutuhkan tepat dua pendiri'
                ], 422);
            }

            $totalCents = (int)round($netProfit * 100);
            $shareCents = intdiv($totalCents, 3);

            $founderShare = $shareCents / 100;
            $reserveShare = ($totalCents - 2 * $shareCents) / 100;

            $insert = $pdo->prepare("
                INSERT INTO profit_distributions (
                    founder_id,
                    period_start,
                    period_end,
                    amount,
                    status
                ) VALUES (?, ?, ?, ?, 'planned')
            ");

            $approvalInsert = $pdo->prepare("
                INSERT INTO profit_distribution_approvals (
                    distribution_id,
                    founder_id,
                    status
                ) VALUES (?, ?, 'pending')
            ");

            foreach ($founders as $founder) {
                $insert->execute([
                    (int)$founder['id'],
                    $startDate,
                    $endDate,
                    number_format($founderShare, 2, '.', '')
                ]);

                $distributionId = (int)$pdo->lastInsertId();

                foreach ($founders as $approver) {
                    $approvalInsert->execute([
                        $distributionId,
                        (int)$approver['id']
                    ]);
                }
            }

            $reserveInsert = $pdo->prepare("
                INSERT INTO company_reserve_allocations (
                    period_start,
                    period_end,
                    amount,
                    status,
                    created_by,
                    notes
                ) VALUES (?, ?, ?, 'planned', ?, ?)
            ");

            $reserveInsert->execute([
                $startDate,
                $endDate,
                number_format($reserveShare, 2, '.', ''),
                $userId,
                'Alokasi sepertiga laba bersih'
            ]);

            $pdo->commit();

            log_activity(
                $pdo,
                $userId,
                'create_profit_distribution',
                'profit_distribution',
                null,
                'Membuat draft pembagian laba periode ' . $period
            );

            json_response([
                'message' => 'Draft pembagian laba berhasil dibuat',
                'net_profit' => $netProfit,
                'founder_share' => $founderShare,
                'reserve_share' => $reserveShare
            ], 201);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            json_response([
                'error' => 'Gagal membuat draft pembagian laba'
            ], 500);
        }
    }


if ($action === 'execute') {
    $period = trim((string)($input['period'] ?? ''));

    if (!preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
        json_response(['error' => 'Format periode tidak valid'], 422);
    }

    $year = (int)$matches[1];
    $month = (int)$matches[2];

    if (!checkdate($month, 1, $year)) {
        json_response(['error' => 'Periode tidak valid'], 422);
    }

    $startDate = sprintf('%04d-%02d-01', $year, $month);
    $endDate = date('Y-m-d', strtotime($startDate . ' +1 month -1 day'));

    if ($endDate >= date('Y-m-d')) {
        json_response(['error' => 'Periode belum berakhir'], 422);
    }

    try {
        $pdo->beginTransaction();

        // Kunci kedua rekening.
        $stmt = $pdo->query("
            SELECT id, opening_balance, is_active
            FROM financial_accounts
            WHERE id IN (1, 2)
            ORDER BY id
            FOR UPDATE
        ");

        $accounts = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        if (
            !isset($accounts[1], $accounts[2]) ||
            !(int)$accounts[1]['is_active'] ||
            !(int)$accounts[2]['is_active']
        ) {
            throw new RuntimeException('Rekening operasional atau cadangan tidak aktif.');
        }

        // Ambil dan kunci seluruh pembagian periode.
        $stmt = $pdo->prepare("
            SELECT id, founder_id, amount, status, transaction_id
            FROM profit_distributions
            WHERE period_start = ? AND period_end = ?
            ORDER BY founder_id
            FOR UPDATE
        ");
        $stmt->execute([$startDate, $endDate]);
        $distributions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($distributions) !== 2) {
            throw new RuntimeException('Data pembagian laba tidak lengkap.');
        }

        $totalPayoutCents = 0;

        foreach ($distributions as $distribution) {
            if (
                $distribution['status'] !== 'planned' ||
                $distribution['transaction_id'] !== null
            ) {
                throw new RuntimeException('Pembagian sudah diproses atau tidak tersedia.');
            }

            // Pastikan kedua pendiri menyetujui setiap pembagian.
            $stmt = $pdo->prepare("
                SELECT id, status
                FROM profit_distribution_approvals
                WHERE distribution_id = ?
                FOR UPDATE
            ");
            $stmt->execute([(int)$distribution['id']]);
            $approvals = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($approvals) !== 2) {
                throw new RuntimeException('Data persetujuan tidak lengkap.');
            }

            foreach ($approvals as $approval) {
                if ($approval['status'] !== 'approved') {
                    throw new RuntimeException('Semua persetujuan pendiri harus disetujui.');
                }
            }

            $totalPayoutCents += (int)round((float)$distribution['amount'] * 100);
        }

        // Kunci alokasi dana cadangan.
        $stmt = $pdo->prepare("
            SELECT id, amount, status, transaction_id
            FROM company_reserve_allocations
            WHERE period_start = ? AND period_end = ?
            FOR UPDATE
        ");
        $stmt->execute([$startDate, $endDate]);
        $reserve = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$reserve ||
            $reserve['status'] !== 'planned' ||
            $reserve['transaction_id'] !== null
        ) {
            throw new RuntimeException('Alokasi dana cadangan tidak tersedia.');
        }

        $reserveCents = (int)round((float)$reserve['amount'] * 100);
        $requiredCents = $totalPayoutCents + $reserveCents;

        // Hitung saldo aktual Kas Operasional.
        $stmt = $pdo->prepare("
            SELECT
                COALESCE((
                    SELECT opening_balance
                    FROM financial_accounts
                    WHERE id = 1
                ), 0)
                +
                COALESCE(SUM(
                    CASE
                        WHEN transaction_type IN ('income', 'equity')
                             AND account_id = 1
                            THEN amount
                        WHEN transaction_type = 'transfer'
                             AND counter_account_id = 1
                            THEN amount
                        WHEN transaction_type IN ('expense', 'transfer')
                             AND account_id = 1
                            THEN -amount
                        ELSE 0
                    END
                ), 0) AS balance
            FROM transactions
        ");
        $stmt->execute();
        $balanceCents = (int)round((float)$stmt->fetchColumn() * 100);

        if ($balanceCents < $requiredCents) {
            throw new RuntimeException('Saldo Kas Operasional tidak mencukupi.');
        }

        // Pastikan kategori pengeluaran tersedia.
        $stmt = $pdo->prepare("
            SELECT id
            FROM transaction_categories
            WHERE name = 'Pembagian Laba Founder'
              AND transaction_type = 'expense'
              AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute();
        $payoutCategoryId = $stmt->fetchColumn();

        if (!$payoutCategoryId) {
            $stmt = $pdo->prepare("
                INSERT INTO transaction_categories
                    (name, transaction_type, description, is_active)
                VALUES (?, 'expense', ?, 1)
            ");
            $stmt->execute([
                'Pembagian Laba Founder',
                'Pembayaran pembagian laba kepada pendiri.'
            ]);
            $payoutCategoryId = (int)$pdo->lastInsertId();
        }

        // Pastikan kategori transfer tersedia.
        $stmt = $pdo->prepare("
            SELECT id
            FROM transaction_categories
            WHERE name = 'Transfer Antar Akun'
              AND transaction_type = 'transfer'
              AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute();
        $transferCategoryId = $stmt->fetchColumn();

        if (!$transferCategoryId) {
            throw new RuntimeException('Kategori transfer tidak tersedia.');
        }

        $transactionInsert = $pdo->prepare("
            INSERT INTO transactions (
                account_id,
                category_id,
                created_by,
                transaction_date,
                transaction_type,
                amount,
                description,
                counter_account_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        // Catat pembayaran masing-masing pendiri.
        foreach ($distributions as $distribution) {
            $amount = number_format((float)$distribution['amount'], 2, '.', '');

            $transactionInsert->execute([
                1,
                $payoutCategoryId,
                $userId,
                date('Y-m-d'),
                'expense',
                $amount,
                'Pembagian laba pendiri periode ' . $period,
                null
            ]);

            $transactionId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare("
                UPDATE profit_distributions
                SET status = 'paid',
                    account_id = 1,
                    transaction_id = ?,
                    distribution_date = ?
                WHERE id = ?
                  AND status = 'planned'
                  AND transaction_id IS NULL
            ");

            $stmt->execute([
                $transactionId,
                date('Y-m-d'),
                (int)$distribution['id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Gagal memperbarui pembayaran pendiri.');
            }
        }

        // Transfer alokasi ke Dana Cadangan.
        $transactionInsert->execute([
            1,
            $transferCategoryId,
            $userId,
            date('Y-m-d'),
            'transfer',
            number_format($reserveCents / 100, 2, '.', ''),
            'Alokasi dana cadangan periode ' . $period,
            2
        ]);

        $reserveTransactionId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("
            UPDATE company_reserve_allocations
            SET status = 'transferred',
                account_id = 2,
                transaction_id = ?,
                allocation_date = ?
            WHERE id = ?
              AND status = 'planned'
              AND transaction_id IS NULL
        ");

        $stmt->execute([
            $reserveTransactionId,
            date('Y-m-d'),
            (int)$reserve['id']
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Gagal memperbarui alokasi dana cadangan.');
        }

        $pdo->commit();

        log_activity(
            $pdo,
            $userId,
            'execute_profit_distribution',
            'profit_distribution',
            null,
            'Mencairkan pembagian laba dan dana cadangan periode ' . $period
        );

        json_response([
            'message' => 'Pembagian laba berhasil dicatat.',
            'period' => $period,
            'founder_payout' => $totalPayoutCents / 100,
            'reserve_transfer' => $reserveCents / 100
        ]);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        json_response([
            'error' => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Gagal memproses pembagian laba.'
        ], 422);
    }
}


    json_response(['error' => 'Aksi tidak dikenal'], 422);
}

json_response(['error' => 'Method tidak diizinkan'], 405);
