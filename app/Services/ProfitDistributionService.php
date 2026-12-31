<?php

namespace App\Services;

use App\Models\CompanyReserveAllocation;
use App\Models\FinancialAccount;
use App\Models\Founder;
use App\Models\ProfitDistribution;
use App\Models\ProfitDistributionApproval;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProfitDistributionService
{
    public function listGroupedByPeriod(?int $currentFounderId): Collection
    {
        $distributions = ProfitDistribution::with([
            'founder.employee.user',
            'approvals.founder.employee.user',
        ])
            ->orderByDesc('period_start')
            ->orderBy('id')
            ->get();

        $reserves = CompanyReserveAllocation::all()->keyBy(
            fn (CompanyReserveAllocation $r) => substr((string) $r->period_start, 0, 7)
        );

        return $distributions->groupBy(fn (ProfitDistribution $d) => substr((string) $d->period_start, 0, 7))
            ->map(function (Collection $items, string $period) use ($currentFounderId, $reserves) {
                $reserve = $reserves->get($period);
                $founderTotal = (float) $items->sum('amount');
                $reserveAmount = $reserve ? (float) $reserve->amount : 0.0;
                $approvedCount = $items->sum(fn ($d) => $d->approvals->where('status', 'approved')->count());
                $requiredApprovals = $items->count() * 2;
                $status = $items->first()?->status ?? 'planned';

                $rows = $items->map(function (ProfitDistribution $d) use ($currentFounderId) {
                    $myApproval = $currentFounderId
                        ? ($d->approvals->firstWhere('founder_id', $currentFounderId)?->status ?? 'pending')
                        : 'pending';

                    return [
                        'id' => $d->id,
                        'founder_name' => $d->founder?->employee?->user?->full_name ?? 'Founder',
                        'amount' => (float) $d->amount,
                        'status' => $d->status,
                        'my_approval' => $myApproval,
                        'approvals' => $d->approvals->map(fn ($a) => [
                            'founder_name' => $a->founder?->employee?->user?->full_name ?? 'Founder',
                            'status' => $a->status,
                        ])->values(),
                    ];
                })->values();

                return [
                    'period' => $period,
                    'status' => $status,
                    'founder_total' => $founderTotal,
                    'reserve_amount' => $reserveAmount,
                    'reserve_status' => $reserve?->status ?? 'planned',
                    'net_profit' => $founderTotal + $reserveAmount,
                    'approved_count' => $approvedCount,
                    'required_approvals' => $requiredApprovals,
                    'can_execute' => $status === 'planned' && $items->count() === 2 && $approvedCount >= $requiredApprovals,
                    'rows' => $rows,
                ];
            })
            ->sortKeysDesc()
            ->values();
    }

    public function createDraft(string $period, int $userId): array
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $period, $m) || ! checkdate((int) $m[2], 1, (int) $m[1])) {
            throw new RuntimeException('Format periode tidak valid.');
        }

        $startDate = sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]);
        $endDate = date('Y-m-d', strtotime($startDate . ' +1 month -1 day'));

        if ($endDate >= date('Y-m-d')) {
            throw new RuntimeException('Periode ini belum berakhir. Pilih bulan sebelumnya.');
        }

        return DB::transaction(function () use ($period, $startDate, $endDate, $userId) {
            $existingRows = ProfitDistribution::where('period_start', $startDate)
                ->where('period_end', $endDate)
                ->lockForUpdate()
                ->get();

            if ($existingRows->isNotEmpty() && $existingRows->contains(fn ($r) => $r->status !== 'cancelled')) {
                throw new RuntimeException('Draft pembagian laba periode ini sudah pernah dibuat.');
            }

            $netProfit = (float) DB::selectOne("
                SELECT
                    COALESCE(SUM(CASE WHEN t.transaction_type = 'income' THEN t.amount ELSE 0 END), 0) -
                    COALESCE(SUM(CASE WHEN t.transaction_type = 'expense' AND tc.name NOT IN ('Pembagian Laba Founder', ?) THEN t.amount ELSE 0 END), 0) AS net_profit
                FROM transactions t
                INNER JOIN transaction_categories tc ON tc.id = t.category_id
                WHERE t.transaction_date BETWEEN ? AND ?
            ", [FinanceService::EQUITY_REVERSAL_CATEGORY, $startDate, $endDate])->net_profit;

            if ($netProfit <= 0) {
                throw new RuntimeException('Tidak ada laba bersih positif pada periode tersebut.');
            }

            $founders = Founder::orderBy('id')->get();
            if ($founders->count() !== 2) {
                throw new RuntimeException('Perhitungan pembagian 1/3 membutuhkan tepat dua pendiri aktif.');
            }

            $totalCents = (int) round($netProfit * 100);
            $shareCents = intdiv($totalCents, 3);
            $founderShare = $shareCents / 100;
            $reserveShare = ($totalCents - 2 * $shareCents) / 100;

            if ($existingRows->isNotEmpty()) {
                // Re-draft previously cancelled period in place so unique constraints remain intact.
                foreach ($existingRows as $dist) {
                    $dist->update([
                        'amount' => number_format($founderShare, 2, '.', ''),
                        'status' => 'planned',
                        'distribution_date' => null,
                    ]);

                    foreach ($founders as $approver) {
                        ProfitDistributionApproval::updateOrCreate(
                            ['distribution_id' => $dist->id, 'founder_id' => $approver->id],
                            ['status' => 'pending', 'notes' => null, 'approved_at' => null]
                        );
                    }
                }

                $existingReserve = CompanyReserveAllocation::where('period_start', $startDate)
                    ->where('period_end', $endDate)
                    ->lockForUpdate()
                    ->first();

                if ($existingReserve) {
                    $existingReserve->update([
                        'amount' => number_format($reserveShare, 2, '.', ''),
                        'status' => 'planned',
                        'allocation_date' => null,
                        'created_by' => $userId,
                        'notes' => 'Alokasi ulang sepertiga laba bersih',
                    ]);
                } else {
                    CompanyReserveAllocation::create([
                        'period_start' => $startDate,
                        'period_end' => $endDate,
                        'amount' => number_format($reserveShare, 2, '.', ''),
                        'status' => 'planned',
                        'created_by' => $userId,
                        'notes' => 'Alokasi sepertiga laba bersih',
                    ]);
                }
            } else {
                foreach ($founders as $founder) {
                    $dist = ProfitDistribution::create([
                        'founder_id' => $founder->id,
                        'period_start' => $startDate,
                        'period_end' => $endDate,
                        'amount' => number_format($founderShare, 2, '.', ''),
                        'status' => 'planned',
                    ]);

                    foreach ($founders as $approver) {
                        ProfitDistributionApproval::create([
                            'distribution_id' => $dist->id,
                            'founder_id' => $approver->id,
                            'status' => 'pending',
                        ]);
                    }
                }

                if (CompanyReserveAllocation::where('period_start', $startDate)->where('period_end', $endDate)->lockForUpdate()->exists()) {
                    throw new RuntimeException('Alokasi dana cadangan untuk periode ini sudah tercatat sebelumnya. Gunakan periode lain atau selesaikan alokasi tersebut terlebih dahulu.');
                }

                CompanyReserveAllocation::create([
                    'period_start' => $startDate,
                    'period_end' => $endDate,
                    'amount' => number_format($reserveShare, 2, '.', ''),
                    'status' => 'planned',
                    'created_by' => $userId,
                    'notes' => 'Alokasi sepertiga laba bersih',
                ]);
            }

            ActivityLogger::log(
                $userId,
                'create_profit_distribution',
                'profit_distribution',
                null,
                'Membuat draft pembagian laba periode ' . $period
            );

            NotificationService::notifyFounders(
                "Persetujuan Laba {$period}",
                'Draft pembagian laba periode ' . $period . ' menunggu persetujuan founder.',
                'approval',
                'profit_distribution',
                null,
                $userId
            );

            return [
                'net_profit' => $netProfit,
                'founder_share' => $founderShare,
                'reserve_share' => $reserveShare,
            ];
        });
    }

    public function decideApproval(int $distributionId, int $founderId, string $decision, ?string $notes, int $userId): string
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Keputusan persetujuan tidak valid.');
        }

        return DB::transaction(function () use ($distributionId, $founderId, $decision, $notes, $userId) {
            $distribution = ProfitDistribution::where('id', $distributionId)->lockForUpdate()->first();
            if (! $distribution || $distribution->status !== 'planned') {
                throw new RuntimeException('Draft pembagian laba tidak tersedia.');
            }

            $approval = ProfitDistributionApproval::where('distribution_id', $distributionId)
                ->where('founder_id', $founderId)
                ->lockForUpdate()
                ->first();

            if (! $approval || $approval->status !== 'pending') {
                throw new RuntimeException('Persetujuan sudah diberikan sebelumnya atau tidak tersedia.');
            }

            $approval->update([
                'status' => $decision,
                'notes' => $notes !== '' ? $notes : null,
                'approved_at' => now(),
            ]);

            if ($decision === 'rejected') {
                ProfitDistribution::where('period_start', $distribution->period_start)
                    ->where('period_end', $distribution->period_end)
                    ->where('status', 'planned')
                    ->update(['status' => 'cancelled']);

                CompanyReserveAllocation::where('period_start', $distribution->period_start)
                    ->where('period_end', $distribution->period_end)
                    ->where('status', 'planned')
                    ->update(['status' => 'cancelled']);
            }

            ActivityLogger::log(
                $userId,
                $decision === 'approved' ? 'approve_profit_distribution' : 'reject_profit_distribution',
                'profit_distribution',
                $distributionId,
                ($decision === 'approved' ? 'Menyetujui' : 'Menolak') . ' pembagian laba #' . $distributionId
            );

            return $decision === 'approved'
                ? 'Persetujuan berhasil dicatat.'
                : 'Pembagian laba periode ini ditolak dan dibatalkan.';
        });
    }

    public function executePeriod(
        string $period,
        int $userId,
        ?int $sourceAccountId = null,
        ?int $reserveAccountId = null
    ): void {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $period, $m) || ! checkdate((int) $m[2], 1, (int) $m[1])) {
            throw new RuntimeException('Format periode tidak valid.');
        }

        $startDate = sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]);
        $endDate = date('Y-m-d', strtotime($startDate . ' +1 month -1 day'));

        if ($endDate >= date('Y-m-d')) {
            throw new RuntimeException('Periode ini belum berakhir.');
        }

        DB::transaction(function () use ($period, $startDate, $endDate, $userId, $sourceAccountId, $reserveAccountId) {
            if ($sourceAccountId !== null && $reserveAccountId !== null) {
                $sourceId = $sourceAccountId;
                $reserveId = $reserveAccountId;
            } else {
                $activeIds = FinancialAccount::where('is_active', true)->orderBy('id')->pluck('id')->all();
                if (in_array(1, $activeIds, true) && in_array(2, $activeIds, true)) {
                    $sourceId = 1;
                    $reserveId = 2;
                } elseif (count($activeIds) >= 2) {
                    $sourceId = (int) $activeIds[0];
                    $reserveId = (int) $activeIds[1];
                } else {
                    throw new RuntimeException('Minimal dua rekening aktif diperlukan untuk pencairan bagi hasil dan dana cadangan.');
                }
            }

            if ($sourceId <= 0 || $reserveId <= 0 || $sourceId === $reserveId) {
                throw new RuntimeException('Rekening Kas Operasional dan Dana Cadangan harus berbeda.');
            }

            $accounts = FinancialAccount::whereIn('id', [$sourceId, $reserveId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (! isset($accounts[$sourceId], $accounts[$reserveId]) || ! $accounts[$sourceId]->is_active || ! $accounts[$reserveId]->is_active) {
                throw new RuntimeException('Rekening Kas Operasional atau Dana Cadangan tidak aktif.');
            }

            $distributions = ProfitDistribution::where('period_start', $startDate)
                ->where('period_end', $endDate)
                ->orderBy('founder_id')
                ->lockForUpdate()
                ->get();

            if ($distributions->count() !== 2) {
                throw new RuntimeException('Data pembagian laba periode ini tidak lengkap.');
            }

            $totalPayoutCents = 0;
            foreach ($distributions as $distribution) {
                if ($distribution->status !== 'planned' || $distribution->transaction_id !== null) {
                    throw new RuntimeException('Pembagian laba sudah diproses atau tidak tersedia.');
                }

                $approvals = ProfitDistributionApproval::where('distribution_id', $distribution->id)
                    ->lockForUpdate()
                    ->get();

                if ($approvals->count() !== 2 || $approvals->contains(fn ($a) => $a->status !== 'approved')) {
                    throw new RuntimeException('Semua persetujuan pendiri (4/4) wajib disetujui sebelum pencairan.');
                }

                $totalPayoutCents += (int) round((float) $distribution->amount * 100);
            }

            $reserve = CompanyReserveAllocation::where('period_start', $startDate)
                ->where('period_end', $endDate)
                ->lockForUpdate()
                ->first();

            if (! $reserve || $reserve->status !== 'planned' || $reserve->transaction_id !== null) {
                throw new RuntimeException('Alokasi dana cadangan tidak tersedia.');
            }

            $reserveCents = (int) round((float) $reserve->amount * 100);
            $requiredCents = $totalPayoutCents + $reserveCents;

            $balance = (float) DB::selectOne("
                SELECT
                    COALESCE((SELECT opening_balance FROM financial_accounts WHERE id = ?), 0) +
                    COALESCE(SUM(
                        CASE
                            WHEN transaction_type IN ('income', 'equity') AND account_id = ? THEN amount
                            WHEN transaction_type = 'transfer' AND counter_account_id = ? THEN amount
                            WHEN transaction_type IN ('expense', 'transfer') AND account_id = ? THEN -amount
                            ELSE 0
                        END
                    ), 0) AS balance
                FROM transactions
            ", [$sourceId, $sourceId, $sourceId, $sourceId])->balance;

            if ((int) round($balance * 100) < $requiredCents) {
                throw new RuntimeException('Saldo Kas Operasional tidak mencukupi untuk pencairan.');
            }

            $payoutCategory = TransactionCategory::firstOrCreate(
                ['name' => 'Pembagian Laba Founder', 'transaction_type' => 'expense'],
                ['description' => 'Pembayaran pembagian laba kepada pendiri.', 'is_active' => true]
            );

            $transferCategory = TransactionCategory::where('name', 'Transfer Antar Akun')
                ->where('transaction_type', 'transfer')
                ->where('is_active', true)
                ->first();

            if (! $transferCategory) {
                throw new RuntimeException('Kategori Transfer Antar Akun tidak tersedia.');
            }

            $today = now()->toDateString();

            foreach ($distributions as $distribution) {
                $tx = Transaction::create([
                    'account_id' => $sourceId,
                    'category_id' => $payoutCategory->id,
                    'created_by' => $userId,
                    'transaction_date' => $today,
                    'transaction_type' => 'expense',
                    'amount' => $distribution->amount,
                    'description' => 'Pembagian laba pendiri periode ' . $period,
                    'reference_number' => 'DIV-' . str_replace('-', '', $period) . '-' . $distribution->founder_id,
                ]);

                $distribution->update([
                    'status' => 'paid',
                    'account_id' => $sourceId,
                    'transaction_id' => $tx->id,
                    'distribution_date' => $today,
                ]);
            }

            $reserveTx = Transaction::create([
                'account_id' => $sourceId,
                'category_id' => $transferCategory->id,
                'created_by' => $userId,
                'transaction_date' => $today,
                'transaction_type' => 'transfer',
                'amount' => number_format($reserveCents / 100, 2, '.', ''),
                'description' => 'Alokasi dana cadangan periode ' . $period,
                'reference_number' => 'RSV-' . str_replace('-', '', $period),
                'counter_account_id' => $reserveId,
            ]);

            $reserve->update([
                'status' => 'transferred',
                'account_id' => $reserveId,
                'transaction_id' => $reserveTx->id,
                'allocation_date' => $today,
            ]);

            ActivityLogger::log(
                $userId,
                'execute_profit_distribution',
                'profit_distribution',
                null,
                'Mencairkan pembagian laba dan dana cadangan periode ' . $period
            );
        });
    }
}
