<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\FinancialAccount;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\PayrollPayment;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollService
{
    public function createPayrollPeriod(array $data, int $userId): Payroll
    {
        $start = (string) $data['period_start'];
        $end = (string) $data['period_end'];

        if ($end < $start) {
            throw new RuntimeException('Tanggal akhir periode payroll harus sama atau setelah tanggal mulai.');
        }

        if (Payroll::where('period_start', $start)->where('period_end', $end)->exists()) {
            throw new RuntimeException('Periode payroll tersebut sudah terdaftar.');
        }

        return DB::transaction(function () use ($data, $start, $end, $userId) {
            $payroll = Payroll::create([
                'period_start' => $start,
                'period_end' => $end,
                'payment_date' => $data['payment_date'] ?? null,
                'status' => 'draft',
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            $employees = Employee::where('employment_status', 'active')->orderBy('id')->get();
            foreach ($employees as $emp) {
                $base = (float) $emp->base_salary;
                PayrollDetail::create([
                    'payroll_id' => $payroll->id,
                    'employee_id' => $emp->id,
                    'base_salary' => $base,
                    'bonus' => 0,
                    'deduction' => 0,
                    'net_salary' => $base,
                ]);
            }

            ActivityLogger::log(
                $userId,
                'create_payroll',
                'payroll',
                $payroll->id,
                "Membuat periode payroll {$start} s/d {$end} untuk {$employees->count()} anggota aktif"
            );

            return $payroll;
        });
    }

    public function updatePayrollDetail(PayrollDetail $detail, array $data, int $userId): PayrollDetail
    {
        return DB::transaction(function () use ($detail, $data, $userId) {
            $locked = PayrollDetail::where('id', $detail->id)->lockForUpdate()->firstOrFail();
            if ($locked->payments()->exists()) {
                throw new RuntimeException('Slip gaji yang sudah dibayar tidak dapat diubah.');
            }

            $base = max(0, round((float) $data['base_salary'], 2));
            $bonus = max(0, round((float) ($data['bonus'] ?? 0), 2));
            $deduction = max(0, round((float) ($data['deduction'] ?? 0), 2));
            $net = max(0, round($base + $bonus - $deduction, 2));

            $locked->update([
                'base_salary' => $base,
                'bonus' => $bonus,
                'deduction' => $deduction,
                'net_salary' => $net,
                'notes' => $data['notes'] ?? $locked->notes,
            ]);

            ActivityLogger::log(
                $userId,
                'update_payroll_detail',
                'payroll_detail',
                $locked->id,
                'Memperbarui komponen slip gaji #' . $locked->id . ' (bersih Rp ' . number_format($net, 0, ',', '.') . ')'
            );

            return $locked;
        });
    }

    public function payPayrollDetail(PayrollDetail $detail, int $accountId, string $paidAt, int $userId): PayrollPayment
    {
        return DB::transaction(function () use ($detail, $accountId, $paidAt, $userId) {
            $locked = PayrollDetail::where('id', $detail->id)->lockForUpdate()->firstOrFail();
            $locked->load(['payroll', 'employee.user']);

            if ($locked->payroll && $locked->payroll->status === 'cancelled') {
                throw new RuntimeException('Periode payroll yang dibatalkan tidak dapat dibayarkan.');
            }

            $paidSoFar = (float) $locked->payments()->sum('amount');
            $remaining = round((float) $locked->net_salary - $paidSoFar, 2);
            if ($remaining <= 0) {
                throw new RuntimeException('Slip payroll anggota ini sudah dibayar lunas.');
            }

            $account = FinancialAccount::where('id', $accountId)->where('is_active', true)->first();
            if (! $account) {
                throw new RuntimeException('Akun keuangan pembayaran tidak ditemukan atau tidak aktif.');
            }

            $category = TransactionCategory::firstOrCreate(
                ['name' => 'Penggajian', 'transaction_type' => 'expense'],
                ['description' => 'Pembayaran gaji, bonus, dan tunjangan tim', 'is_active' => true]
            );

            $empName = $locked->employee?->user?->full_name ?? $locked->employee?->employee_code ?? 'Karyawan';
            $ref = 'PAYR-' . now()->format('YmdHis') . '-' . random_int(100, 999);

            $tx = Transaction::create([
                'account_id' => $account->id,
                'category_id' => $category->id,
                'created_by' => $userId,
                'transaction_date' => $paidAt,
                'transaction_type' => 'expense',
                'amount' => $remaining,
                'description' => "Pembayaran gaji {$empName}",
                'reference_number' => $ref,
            ]);

            $payment = PayrollPayment::create([
                'payroll_detail_id' => $locked->id,
                'account_id' => $account->id,
                'transaction_id' => $tx->id,
                'paid_at' => $paidAt,
                'amount' => $remaining,
            ]);

            $payroll = $locked->payroll;
            if ($payroll) {
                $details = PayrollDetail::with('payments')->where('payroll_id', $payroll->id)->get();
                $allPaid = $details->every(function (PayrollDetail $d) {
                    return (float) $d->net_salary <= (float) $d->payments->sum('amount') + 0.001;
                });
                if ($allPaid && $details->isNotEmpty()) {
                    $payroll->update([
                        'status' => 'paid',
                        'payment_date' => $paidAt,
                    ]);
                }
            }

            ActivityLogger::log(
                $userId,
                'pay_payroll_detail',
                'payroll_payment',
                $payment->id,
                "Membayar gaji {$empName} ({$ref}) sebesar Rp " . number_format($remaining, 0, ',', '.')
            );

            return $payment;
        });
    }
}
