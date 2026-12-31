<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillDetail;
use App\Models\BillPayment;
use App\Models\CompanyReserveAllocation;
use App\Models\FinancialAccount;
use App\Models\Founder;
use App\Models\FounderCapital;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Payment;
use App\Models\PayrollPayment;
use App\Models\ProfitDistribution;
use App\Models\ProjectFinance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Support\CodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinanceService
{
    public const EQUITY_REVERSAL_CATEGORY = 'Koreksi Modal Pendiri';
    public function accountsWithBalances(): Collection
    {
        $rows = DB::select("
            SELECT
                fa.id,
                fa.name,
                fa.account_type,
                fa.account_number,
                fa.institution,
                fa.opening_balance,
                (
                    fa.opening_balance + COALESCE(SUM(
                        CASE
                            WHEN t.transaction_type IN ('income', 'equity') AND t.account_id = fa.id THEN t.amount
                            WHEN t.transaction_type = 'transfer' AND t.counter_account_id = fa.id THEN t.amount
                            WHEN t.transaction_type IN ('expense', 'transfer') AND t.account_id = fa.id THEN -t.amount
                            ELSE 0
                        END
                    ), 0)
                ) AS current_balance
            FROM financial_accounts fa
            LEFT JOIN transactions t ON t.account_id = fa.id OR t.counter_account_id = fa.id
            WHERE fa.is_active = 1
            GROUP BY fa.id, fa.name, fa.account_type, fa.account_number, fa.institution, fa.opening_balance
            ORDER BY fa.id ASC
        ");

        return collect($rows)->map(function ($row) {
            $row->current_balance = (float) $row->current_balance;
            $row->opening_balance = (float) $row->opening_balance;
            return $row;
        });
    }

    /**
     * @return array{total_income: float, total_expense: float, net: float}
     */
    public function monthlySummary(?string $month = null): array
    {
        $query = Transaction::query()
            ->leftJoin('transaction_categories as tc', 'tc.id', '=', 'transactions.category_id')
            ->where(function ($q) {
                $q->where('transactions.transaction_type', '!=', 'expense')
                    ->orWhereNull('tc.name')
                    ->orWhere('tc.name', '!=', self::EQUITY_REVERSAL_CATEGORY);
            });

        if ($month && preg_match('/^(\d{4})-(\d{2})$/', $month, $m) && checkdate((int) $m[2], 1, (int) $m[1])) {
            $start = sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]);
            $end = date('Y-m-d', strtotime($start . ' +1 month'));
            $query->where('transactions.transaction_date', '>=', $start)->where('transactions.transaction_date', '<', $end);
        }

        $row = $query->selectRaw("
            COALESCE(SUM(CASE WHEN transactions.transaction_type = 'income' THEN transactions.amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN transactions.transaction_type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS total_expense
        ")->first();

        $income = (float) ($row->total_income ?? 0);
        $expense = (float) ($row->total_expense ?? 0);

        return [
            'total_income' => $income,
            'total_expense' => $expense,
            'net' => $income - $expense,
        ];
    }

    /**
     * @return array{months: array<int, array<string, mixed>>, max_value: float, has_data: bool}
     */
    public function cashflowHistory(int $months = 6): array
    {
        $months = max(1, min(12, $months));
        $startMonth = now()->startOfMonth()->subMonths($months - 1);
        $endMonth = now()->endOfMonth();

        $rows = DB::select("
            SELECT
                DATE_FORMAT(t.transaction_date, '%Y-%m') AS month_key,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'income' THEN t.amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'expense' THEN t.amount ELSE 0 END), 0) AS expense
            FROM transactions t
            LEFT JOIN transaction_categories tc ON tc.id = t.category_id
            WHERE t.transaction_date BETWEEN ? AND ?
              AND (t.transaction_type <> 'expense' OR tc.name IS NULL OR tc.name <> ?)
            GROUP BY month_key
        ", [$startMonth->toDateString(), $endMonth->toDateString(), self::EQUITY_REVERSAL_CATEGORY]);

        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$row->month_key] = [
                'income' => (float) $row->income,
                'expense' => (float) $row->expense,
            ];
        }

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $result = [];
        $maxValue = 0.0;
        $hasData = false;

        for ($i = 0; $i < $months; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $key = $cursor->format('Y-m');
            $income = $byKey[$key]['income'] ?? 0.0;
            $expense = $byKey[$key]['expense'] ?? 0.0;
            if ($income > 0 || $expense > 0) {
                $hasData = true;
            }
            $maxValue = max($maxValue, $income, $expense);

            $result[] = [
                'month_key' => $key,
                'label' => $shortMonths[(int) $cursor->format('n')] . ' ' . $cursor->format('y'),
                'full_label' => $cursor->translatedFormat('F Y'),
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
            ];
        }

        return [
            'months' => $result,
            'max_value' => $maxValue,
            'has_data' => $hasData,
        ];
    }

    public function recentTransactions(int $limit = 5): Collection
    {
        return Transaction::with(['account', 'counterAccount', 'category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function recordTransaction(array $data, int $userId): Transaction
    {
        $typeMap = [
            'income' => 'income',
            'expense' => 'expense',
            'equity' => 'equity',
            'capital_in' => 'equity',
            'reimbursement' => 'expense',
            'transfer' => 'transfer',
        ];

        $rawType = (string) ($data['type'] ?? '');
        if (! isset($typeMap[$rawType])) {
            throw new RuntimeException('Tipe transaksi tidak valid.');
        }

        $transactionType = $typeMap[$rawType];
        $accountId = (int) $data['account_id'];
        $counterAccountId = $transactionType === 'transfer' ? (int) ($data['counter_account_id'] ?? 0) : 0;

        if ($transactionType === 'transfer' && ($counterAccountId <= 0 || $counterAccountId === $accountId)) {
            throw new RuntimeException('Pilih akun tujuan transfer yang berbeda dari akun asal.');
        }

        return DB::transaction(function () use ($data, $transactionType, $accountId, $counterAccountId, $userId) {
            $account = FinancialAccount::where('id', $accountId)->where('is_active', true)->first();
            if (! $account) {
                throw new RuntimeException('Akun keuangan asal tidak ditemukan atau tidak aktif.');
            }

            if ($transactionType === 'transfer') {
                $counter = FinancialAccount::where('id', $counterAccountId)->where('is_active', true)->first();
                if (! $counter) {
                    throw new RuntimeException('Akun tujuan transfer tidak ditemukan atau tidak aktif.');
                }
            }

            $categoryName = trim((string) ($data['category'] ?? 'Umum')) ?: 'Umum';
            $category = TransactionCategory::firstOrCreate(
                ['name' => $categoryName, 'transaction_type' => $transactionType],
                ['description' => null, 'is_active' => true]
            );

            $txCode = 'TRX-' . now()->format('YmdHis') . '-' . random_int(100, 999);
            $amount = round((float) $data['amount'], 2);
            $description = trim((string) ($data['description'] ?? '')) ?: $categoryName;

            $tx = Transaction::create([
                'account_id' => $accountId,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => $data['transaction_date'],
                'transaction_type' => $transactionType,
                'amount' => $amount,
                'description' => $description,
                'reference_number' => $txCode,
                'counter_account_id' => $counterAccountId > 0 ? $counterAccountId : null,
            ]);

            ActivityLogger::log(
                $userId,
                'create_transaction',
                'transaction',
                $tx->id,
                "Mencatat transaksi {$transactionType} {$txCode} sebesar Rp " . number_format($amount, 0, ',', '.')
            );

            return $tx;
        });
    }

    public function recordFounderCapital(array $data, int $userId): FounderCapital
    {
        return DB::transaction(function () use ($data, $userId) {
            $founder = Founder::with('employee.user')->find($data['founder_id']);
            if (! $founder) {
                throw new RuntimeException('Data pendiri tidak ditemukan.');
            }

            $account = FinancialAccount::where('id', $data['account_id'])->where('is_active', true)->first();
            if (! $account) {
                throw new RuntimeException('Akun keuangan tidak ditemukan atau tidak aktif.');
            }

            $category = TransactionCategory::firstOrCreate(
                ['name' => 'Modal Pendiri', 'transaction_type' => 'equity'],
                ['description' => 'Setoran modal dari para pendiri', 'is_active' => true]
            );

            $reference = 'CAP-' . now()->format('YmdHis') . '-' . random_int(100, 999);
            $amount = round((float) $data['amount'], 2);
            $description = trim((string) ($data['description'] ?? '')) ?: 'Setoran modal pendiri';

            $tx = Transaction::create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => $data['contribution_date'],
                'transaction_type' => 'equity',
                'amount' => $amount,
                'description' => $description,
                'reference_number' => $reference,
            ]);

            $capital = FounderCapital::create([
                'founder_id' => $founder->id,
                'account_id' => $account->id,
                'transaction_id' => $tx->id,
                'contribution_date' => $data['contribution_date'],
                'amount' => $amount,
                'contribution_type' => 'cash',
                'description' => $description,
            ]);

            $founderName = $founder->employee?->user?->full_name ?? 'Founder';
            ActivityLogger::log(
                $userId,
                'record_founder_capital',
                'founder_capital',
                $capital->id,
                "Mencatat setoran modal {$founderName} ({$reference}) sebesar Rp " . number_format($amount, 0, ',', '.')
            );

            return $capital;
        });
    }

    public function createInvoice(array $data, int $userId): Invoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $manualNumber = trim((string) ($data['invoice_number'] ?? ''));

            $items = [];
            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $row) {
                    $desc = trim((string) ($row['description'] ?? ''));
                    $q = max(0.01, (float) ($row['quantity'] ?? 1));
                    $p = max(0, (float) ($row['unit_price'] ?? 0));
                    if ($desc !== '') {
                        $items[] = ['description' => $desc, 'quantity' => $q, 'unit_price' => $p, 'line_total' => round($q * $p, 2)];
                    }
                }
            }
            if (empty($items)) {
                $qty = max(0.01, (float) ($data['quantity'] ?? 1));
                $unitPrice = max(0, (float) ($data['unit_price'] ?? $data['subtotal'] ?? 0));
                $items[] = [
                    'description' => trim((string) ($data['item_description'] ?? 'Jasa pengembangan web')),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => round($qty * $unitPrice, 2),
                ];
            }

            $subtotal = round(array_sum(array_column($items, 'line_total')), 2);
            $discount = max(0, min($subtotal, (float) ($data['discount'] ?? 0)));
            $taxRate = ! empty($data['apply_tax']) ? 0.11 : 0.0;
            $taxAmount = round(($subtotal - $discount) * $taxRate, 2);
            $total = round($subtotal - $discount + $taxAmount, 2);

            $createRow = fn (string $invoiceNumber) => Invoice::create([
                'client_id' => (int) $data['client_id'],
                'project_id' => ! empty($data['project_id']) ? (int) $data['project_id'] : null,
                'invoice_number' => $invoiceNumber,
                'issued_at' => $data['issued_at'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'status' => $data['status'] ?? 'sent',
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice = $manualNumber !== ''
                ? $createRow($manualNumber)
                : CodeGenerator::createWithUniqueCode(
                    Invoice::class,
                    'invoice_number',
                    fn (int $seq) => sprintf('INV-%s-%03d', now()->format('Y'), $seq),
                    $createRow
                );

            foreach ($items as $item) {
                InvoiceDetail::create([
                    'invoice_id' => $invoice->id,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);
            }

            ActivityLogger::log(
                $userId,
                'create_invoice',
                'invoice',
                $invoice->id,
                "Menerbitkan invoice {$invoice->invoice_number} sebesar Rp " . number_format($total, 0, ',', '.')
            );

            NotificationService::notifyFounders(
                "Invoice Baru: {$invoice->invoice_number}",
                'Invoice diterbitkan sebesar Rp ' . number_format($total, 0, ',', '.'),
                'invoice',
                'invoice',
                $invoice->id,
                $userId
            );

            return $invoice;
        });
    }

    public function recordInvoicePayment(Invoice $invoice, array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $userId) {
            $locked = Invoice::where('id', $invoice->id)->lockForUpdate()->first();
            if (! $locked || in_array($locked->status, ['paid', 'cancelled'], true)) {
                throw new RuntimeException('Invoice sudah lunas atau dibatalkan.');
            }

            $paidBefore = (float) $locked->payments()->sum('amount');
            $remaining = round((float) $locked->total - $paidBefore, 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new RuntimeException('Nominal pembayaran harus lebih dari 0.');
            }
            if ($amount > $remaining + 0.001) {
                throw new RuntimeException('Nominal melebihi sisa tagihan invoice (Rp ' . number_format(max(0, $remaining), 0, ',', '.') . ').');
            }

            $account = FinancialAccount::where('id', (int) $data['account_id'])->where('is_active', true)->first();
            if (! $account) {
                throw new RuntimeException('Akun keuangan tidak ditemukan atau tidak aktif.');
            }

            $category = TransactionCategory::firstOrCreate(
                ['name' => 'Pendapatan Jasa', 'transaction_type' => 'income'],
                ['description' => 'Pendapatan dari layanan dan proyek website', 'is_active' => true]
            );

            $ref = trim((string) ($data['reference_number'] ?? '')) ?: ('PAY-' . now()->format('YmdHis') . '-' . random_int(100, 999));

            $tx = Transaction::create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => $data['payment_date'],
                'transaction_type' => 'income',
                'amount' => $amount,
                'description' => "Pembayaran invoice {$locked->invoice_number}",
                'reference_number' => $ref,
            ]);

            $payment = Payment::create([
                'invoice_id' => $locked->id,
                'account_id' => $account->id,
                'transaction_id' => $tx->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference_number' => $ref,
                'notes' => $data['notes'] ?? null,
            ]);

            $paidTotal = (float) $locked->payments()->sum('amount');
            $newStatus = $paidTotal + 0.001 >= (float) $locked->total ? 'paid' : 'partial';
            $locked->update(['status' => $newStatus]);

            if ($locked->project_id) {
                ProjectFinance::create([
                    'project_id' => $locked->project_id,
                    'transaction_id' => $tx->id,
                    'finance_role' => 'project_income',
                    'notes' => "Pembayaran dari {$locked->invoice_number}",
                ]);
            }

            ActivityLogger::log(
                $userId,
                'record_invoice_payment',
                'invoice',
                $locked->id,
                "Mencatat pembayaran invoice {$locked->invoice_number} ({$newStatus}) sebesar Rp " . number_format($amount, 0, ',', '.')
            );

            return $payment;
        });
    }

    public function createBill(array $data, int $userId): Bill
    {
        return DB::transaction(function () use ($data, $userId) {
            $manualNumber = trim((string) ($data['bill_number'] ?? ''));
            $total = round((float) $data['total'], 2);

            $createRow = fn (string $billNumber) => Bill::create([
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'project_id' => ! empty($data['project_id']) ? (int) $data['project_id'] : null,
                'bill_number' => $billNumber,
                'bill_date' => $data['bill_date'],
                'due_date' => $data['due_date'] ?? null,
                'description' => $data['description'],
                'total' => $total,
                'status' => 'unpaid',
            ]);

            $bill = $manualNumber !== ''
                ? $createRow($manualNumber)
                : CodeGenerator::createWithUniqueCode(
                    Bill::class,
                    'bill_number',
                    fn (int $seq) => sprintf('BILL-%s-%03d', now()->format('Y'), $seq),
                    $createRow
                );

            BillDetail::create([
                'bill_id' => $bill->id,
                'description' => $data['description'],
                'quantity' => 1,
                'unit_price' => $total,
                'line_total' => $total,
            ]);

            ActivityLogger::log(
                $userId,
                'create_bill',
                'bill',
                $bill->id,
                "Mencatat tagihan vendor {$bill->bill_number} sebesar Rp " . number_format($total, 0, ',', '.')
            );

            return $bill;
        });
    }

    public function recordBillPayment(Bill $bill, array $data, int $userId): BillPayment
    {
        return DB::transaction(function () use ($bill, $data, $userId) {
            $locked = Bill::where('id', $bill->id)->lockForUpdate()->first();
            if (! $locked || in_array($locked->status, ['paid', 'cancelled'], true)) {
                throw new RuntimeException('Tagihan vendor sudah lunas atau dibatalkan.');
            }

            $paidBefore = (float) $locked->payments()->sum('amount');
            $remaining = round((float) $locked->total - $paidBefore, 2);
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new RuntimeException('Nominal pembayaran harus lebih dari 0.');
            }
            if ($amount > $remaining + 0.001) {
                throw new RuntimeException('Nominal melebihi sisa tagihan vendor (Rp ' . number_format(max(0, $remaining), 0, ',', '.') . ').');
            }

            $account = FinancialAccount::where('id', (int) $data['account_id'])->where('is_active', true)->first();
            if (! $account) {
                throw new RuntimeException('Akun keuangan tidak ditemukan atau tidak aktif.');
            }

            $category = TransactionCategory::firstOrCreate(
                ['name' => 'Biaya Operasional', 'transaction_type' => 'expense'],
                ['description' => 'Pengeluaran operasional perusahaan', 'is_active' => true]
            );

            $ref = 'BPL-' . now()->format('YmdHis') . '-' . random_int(100, 999);

            $tx = Transaction::create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => $data['paid_at'],
                'transaction_type' => 'expense',
                'amount' => $amount,
                'description' => "Pembayaran tagihan {$locked->bill_number}: {$locked->description}",
                'reference_number' => $ref,
            ]);

            $payment = BillPayment::create([
                'bill_id' => $locked->id,
                'account_id' => $account->id,
                'transaction_id' => $tx->id,
                'paid_at' => $data['paid_at'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
            ]);

            $paidTotal = (float) $locked->payments()->sum('amount');
            $newStatus = $paidTotal + 0.001 >= (float) $locked->total ? 'paid' : 'partial';
            $locked->update(['status' => $newStatus]);

            if ($locked->project_id) {
                ProjectFinance::create([
                    'project_id' => $locked->project_id,
                    'transaction_id' => $tx->id,
                    'finance_role' => 'project_expense',
                    'notes' => "Tagihan vendor {$locked->bill_number}",
                ]);
            }

            ActivityLogger::log(
                $userId,
                'record_bill_payment',
                'bill',
                $locked->id,
                "Membayar tagihan {$locked->bill_number} ({$newStatus}) sebesar Rp " . number_format($amount, 0, ',', '.')
            );

            return $payment;
        });
    }

    public function reverseTransaction(Transaction $tx, int $userId): Transaction
    {
        return DB::transaction(function () use ($tx, $userId) {
            $locked = Transaction::where('id', $tx->id)->lockForUpdate()->firstOrFail();

            if (str_starts_with((string) $locked->reference_number, 'REV-')) {
                throw new RuntimeException('Jurnal koreksi tidak dapat dikoreksi kembali.');
            }

            $revRef = 'REV-' . $locked->id;
            if (Transaction::where('reference_number', $revRef)->exists()) {
                throw new RuntimeException('Transaksi ini sudah pernah dikoreksi sebelumnya.');
            }

            $isLinked = Payment::where('transaction_id', $locked->id)->exists()
                || BillPayment::where('transaction_id', $locked->id)->exists()
                || PayrollPayment::where('transaction_id', $locked->id)->exists()
                || ProfitDistribution::where('transaction_id', $locked->id)->exists()
                || CompanyReserveAllocation::where('transaction_id', $locked->id)->exists();

            if ($isLinked) {
                throw new RuntimeException('Transaksi ini terhubung dengan invoice, tagihan, payroll, bagi hasil, atau dana cadangan sehingga tidak bisa dibalik langsung.');
            }

            $revType = match ($locked->transaction_type) {
                'income' => 'expense',
                'expense' => 'income',
                'equity' => 'expense',
                default => 'transfer',
            };

            $accountId = $locked->transaction_type === 'transfer' && $locked->counter_account_id
                ? (int) $locked->counter_account_id
                : (int) $locked->account_id;
            $counterAccountId = $locked->transaction_type === 'transfer'
                ? (int) $locked->account_id
                : null;

            $categoryName = $locked->transaction_type === 'equity'
                ? self::EQUITY_REVERSAL_CATEGORY
                : 'Koreksi Jurnal';

            $category = TransactionCategory::firstOrCreate(
                ['name' => $categoryName, 'transaction_type' => $revType],
                ['description' => $locked->transaction_type === 'equity' ? 'Ayat pembalik setoran modal pendiri (non-P&L)' : 'Ayat jurnal pembalik / koreksi', 'is_active' => true]
            );

            $reversal = Transaction::create([
                'account_id' => $accountId,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => now()->toDateString(),
                'transaction_type' => $revType,
                'amount' => $locked->amount,
                'description' => 'Koreksi atas ' . ($locked->reference_number ?: ('#' . $locked->id)) . ': ' . mb_substr($locked->description, 0, 140),
                'reference_number' => $revRef,
                'counter_account_id' => $counterAccountId,
            ]);

            ActivityLogger::log(
                $userId,
                'reverse_transaction',
                'transaction',
                $reversal->id,
                "Membuat jurnal koreksi {$revRef} atas transaksi #" . $locked->id
            );

            return $reversal;
        });
    }

    public function createReserveAllocation(array $data, int $userId): CompanyReserveAllocation
    {
        $start = (string) $data['period_start'];
        $end = (string) $data['period_end'];

        if ($end < $start) {
            throw new RuntimeException('Tanggal akhir periode cadangan harus sama atau setelah tanggal mulai.');
        }

        if (CompanyReserveAllocation::where('period_start', $start)->where('period_end', $end)->exists()) {
            throw new RuntimeException('Alokasi dana cadangan untuk periode tersebut sudah ada.');
        }

        return DB::transaction(function () use ($data, $start, $end, $userId) {
            $status = $data['status'] ?? 'planned';
            $amount = round((float) $data['amount'], 2);
            $txId = null;
            $storedAccountId = ! empty($data['account_id']) ? (int) $data['account_id'] : null;

            if ($status === 'transferred') {
                $fromAccountId = (int) ($data['account_id'] ?? 0);
                $toAccountId = (int) ($data['counter_account_id'] ?? 0);

                if ($fromAccountId <= 0 || $toAccountId <= 0 || $fromAccountId === $toAccountId) {
                    throw new RuntimeException('Pilih rekening asal dan tujuan dana cadangan yang aktif dan berbeda.');
                }

                $accounts = FinancialAccount::whereIn('id', [$fromAccountId, $toAccountId])
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $fromAccount = $accounts->get($fromAccountId);
                $toAccount = $accounts->get($toAccountId);
                if (! $fromAccount || ! $toAccount) {
                    throw new RuntimeException('Pilih rekening asal dan tujuan dana cadangan yang aktif dan berbeda.');
                }

                $category = TransactionCategory::firstOrCreate(
                    ['name' => 'Transfer Antar Akun', 'transaction_type' => 'transfer'],
                    ['description' => 'Pemindahan dana antar akun perusahaan', 'is_active' => true]
                );

                $tx = Transaction::create([
                    'account_id' => $fromAccount->id,
                    'category_id' => $category->id,
                    'created_by' => $userId,
                    'transaction_date' => $data['allocation_date'] ?? now()->toDateString(),
                    'transaction_type' => 'transfer',
                    'amount' => $amount,
                    'description' => "Alokasi dana cadangan {$start} s/d {$end}",
                    'reference_number' => 'RSV-' . now()->format('YmdHis') . '-' . random_int(100, 999),
                    'counter_account_id' => $toAccount->id,
                ]);
                $txId = $tx->id;
                $storedAccountId = $toAccount->id;
            }

            $allocation = CompanyReserveAllocation::create([
                'period_start' => $start,
                'period_end' => $end,
                'amount' => $amount,
                'account_id' => $storedAccountId,
                'transaction_id' => $txId,
                'allocation_date' => $data['allocation_date'] ?? null,
                'status' => $status,
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            ActivityLogger::log(
                $userId,
                'create_reserve_allocation',
                'company_reserve_allocation',
                $allocation->id,
                "Menambahkan alokasi dana cadangan {$start} s/d {$end} sebesar Rp " . number_format($amount, 0, ',', '.')
            );

            return $allocation;
        });
    }

    /**
     * @return array{income: Collection, expense: Collection, total_income: float, total_expense: float, net_profit: float}
     */
    public function profitLossByCategory(?string $month = null): array
    {
        $query = Transaction::query()
            ->join('transaction_categories as tc', 'tc.id', '=', 'transactions.category_id')
            ->whereIn('transactions.transaction_type', ['income', 'expense'])
            ->where(function ($q) {
                $q->where('transactions.transaction_type', '!=', 'expense')
                    ->orWhere('tc.name', '!=', self::EQUITY_REVERSAL_CATEGORY);
            });

        if ($month && preg_match('/^(\d{4})-(\d{2})$/', $month, $m) && checkdate((int) $m[2], 1, (int) $m[1])) {
            $start = sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]);
            $end = date('Y-m-d', strtotime($start . ' +1 month'));
            $query->where('transactions.transaction_date', '>=', $start)->where('transactions.transaction_date', '<', $end);
        }

        $rows = $query
            ->selectRaw('tc.name as category_name, transactions.transaction_type, SUM(transactions.amount) as total')
            ->groupBy('tc.name', 'transactions.transaction_type')
            ->orderByDesc('total')
            ->get();

        $income = $rows->where('transaction_type', 'income')->values();
        $expense = $rows->where('transaction_type', 'expense')->values();
        $totalIncome = (float) $income->sum('total');
        $totalExpense = (float) $expense->sum('total');

        return [
            'income' => $income,
            'expense' => $expense,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit' => $totalIncome - $totalExpense,
        ];
    }
}
