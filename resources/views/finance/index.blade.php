@extends('layouts.app')

@section('title', 'Keuangan & Pembukuan')

@section('content')
    @php
        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]';
    @endphp

    <div x-data="{ catModal: false, invModal: false, invItems: [{ description: '', quantity: 1, unit_price: '' }], payInvModal: false, payInvUrl: '', payInvLabel: '', payInvMax: 0, vendorModal: false, billModal: false, payBillModal: false, payBillUrl: '', payBillLabel: '', payBillMax: 0, budgetModal: false, assetModal: false, reserveModal: false, reserveStatus: 'planned' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Buku Besar &amp; Arus Kas</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Keuangan &amp; Pembukuan</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Total kas aktif: <strong class="tabular-nums text-[#336699] dark:text-[#fff6ca]">Rp {{ number_format($totalCash, 0, ',', '.') }}</strong></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="txModalOpen = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Transaksi</button>
                @if ($activeTab === 'ledger')
                    <button type="button" @click="catModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Kategori</button>
                @elseif ($activeTab === 'billing')
                    <button type="button" @click="invModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Buat Invoice</button>
                    <button type="button" @click="billModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Tagihan Vendor</button>
                    <button type="button" @click="vendorModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Vendor</button>
                @elseif ($activeTab === 'assets')
                    <button type="button" @click="budgetModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Anggaran</button>
                    <button type="button" @click="reserveModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Cadangan</button>
                    <button type="button" @click="assetModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Aset</button>
                @endif
            </div>
        </div>

        <div class="mt-6 space-y-6">
            @if ($activeTab === 'ledger')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <p class="text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Pemasukan</p>
                        <p class="font-heading mt-1.5 text-2xl font-medium text-[#1f6b48] tabular-nums dark:text-[#c2f5d8]">Rp {{ number_format($summary['total_income'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <p class="text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Pengeluaran</p>
                        <p class="font-heading mt-1.5 text-2xl font-medium text-[#a62b2b] tabular-nums dark:text-[#ffe0e0]">Rp {{ number_format($summary['total_expense'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-[4px] border border-[#4b79a6] bg-[#336699] p-5 text-[#fff6ca] dark:bg-[#2a5682]">
                        <p class="text-[11px] font-semibold text-[#d6e4f2] uppercase">Selisih Bersih</p>
                        <p class="font-heading mt-1.5 text-2xl font-medium tabular-nums">Rp {{ number_format($summary['net'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($accounts as $acc)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $acc->name }}</span>
                                <span class="text-[10px] font-semibold uppercase text-[#204b75] dark:text-[#ffe885]">{{ \App\Support\UiLabel::text($acc->account_type) }}</span>
                            </div>
                            <p class="font-heading mt-2 text-xl font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format($acc->current_balance, 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('finance.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="ledger">
                    <div><label for="fin-type" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Tipe</label><select id="fin-type" name="type" class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]"><option value="">Semua</option>@foreach (['income' => 'Masuk', 'expense' => 'Keluar', 'equity' => 'Modal', 'transfer' => 'Transfer'] as $tv => $tl)<option value="{{ $tv }}" @selected($filters['type'] === $tv)>{{ $tl }}</option>@endforeach</select></div>
                    <div>
                        <label for="fin-month" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Bulan</label>
                        <input id="fin-month" name="month" type="month" value="{{ $filters['month'] }}" class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]">
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label for="fin-q" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Cari Transaksi</label>
                        <input id="fin-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Deskripsi atau kode TRX..." class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terapkan</button>
                </form>

                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($transactions->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada transaksi sesuai filter.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Tanggal</th>
                                        <th class="px-3 py-2.5">Deskripsi</th>
                                        <th class="px-3 py-2.5">Kategori</th>
                                        <th class="px-3 py-2.5">Akun</th>
                                        <th class="px-3 py-2.5 text-right">Nominal</th>
                                        <th class="px-4 py-2.5 text-right">Koreksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($transactions as $tx)
                                        @php
                                            $cls = match ($tx->transaction_type) {
                                                'income' => 'text-[#1f6b48] dark:text-[#c2f5d8]',
                                                'expense' => 'text-[#a62b2b] dark:text-[#ffe0e0]',
                                                default => 'text-[#336699] dark:text-[#fff6ca]',
                                            };
                                            $sign = $tx->transaction_type === 'expense' ? '-' : ($tx->transaction_type === 'transfer' ? '' : '+');
                                        @endphp
                                        <tr>
                                            <td class="whitespace-nowrap px-4 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $tx->transaction_date?->format('d M Y') }}</td>
                                            <td class="px-3 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $tx->description }}</p>
                                                <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $tx->reference_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $tx->category?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $tx->account?->name ?? '-' }}{{ $tx->counterAccount ? ' -> ' . $tx->counterAccount->name : '' }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $cls }}">{{ $sign }} Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                @if (str_starts_with((string) $tx->reference_number, 'REV-'))
                                                    <span class="text-[10px] text-[#466482] dark:text-[#d6e4f2]">Pembalik</span>
                                                @elseif (in_array($tx->id, $reversedTxIds ?? [], true))
                                                    <span class="text-[10px] font-semibold text-[#466482] dark:text-[#d6e4f2]">Dikoreksi</span>
                                                @else
                                                    <form action="{{ route('finance.transactions.reverse', $tx) }}" method="POST" onsubmit="return confirm('Buat ayat jurnal pembalik/koreksi untuk transaksi ini?');" class="inline-block">
                                                        @csrf
                                                        <button type="submit" class="min-h-[30px] rounded-[4px] border border-[#617c96] px-2 text-[10px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Koreksi</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-[#dfd295] px-4 py-3 dark:border-[#4b79a6]">{{ $transactions->links() }}</div>
                    @endif
                </div>
                <details class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <summary class="flex min-h-[44px] cursor-pointer items-center justify-between px-4 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Kategori Transaksi <span class="text-xs font-normal text-[#466482] dark:text-[#d6e4f2]">{{ $categories->count() }} kategori</span></summary>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                <tr><th class="px-4 py-2.5">Kategori</th><th class="px-3 py-2.5">Tipe</th><th class="px-4 py-2.5">Deskripsi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                @foreach ($categories as $cat)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $cat->name }}</td>
                                        <td class="px-3 py-3 uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($cat->transaction_type) }}</td>
                                        <td class="px-4 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $cat->description ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                </details>
                @if ($isFounder)
                    <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Setoran modal founder dicatat di <a href="{{ route('founders.index', ['tab' => 'equity']) }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Tim &amp; Payroll, Modal &amp; Bagi Hasil</a>.</p>
                @endif
            @elseif ($activeTab === 'billing')
                <section id="invoice">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Invoice Klien (Piutang)</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($invoices->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada invoice diterbitkan.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">No. Invoice</th>
                                        <th class="px-3 py-2.5">Klien &amp; Proyek</th>
                                        <th class="px-3 py-2.5">Jatuh Tempo</th>
                                        <th class="px-3 py-2.5 text-right">Total</th>
                                        <th class="px-3 py-2.5 text-right">Terbayar</th>
                                        <th class="px-4 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($invoices as $inv)
                                        @php
                                            $paid = (float) $inv->payments->sum('amount');
                                            $remaining = max(0, (float) $inv->total - $paid);
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $inv->invoice_number }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $inv->client?->name ?? '-' }}{{ $inv->project ? ' · ' . $inv->project->name : '' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $inv->due_date?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $inv->total, 0, ',', '.') }}</td>
                                            <td class="px-3 py-3 text-right text-[#1f6b48] tabular-nums dark:text-[#c2f5d8]">Rp {{ number_format($paid, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('finance.invoices.print', $inv) }}" target="_blank" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Cetak</a>
                                                    @if ($inv->status !== 'paid' && $inv->status !== 'cancelled' && $remaining > 0)
                                                        <button
                                                            type="button"
                                                            @click="payInvUrl = '{{ route('finance.invoices.pay', $inv) }}'; payInvLabel = '{{ $inv->invoice_number }}'; payInvMax = {{ $remaining }}; payInvModal = true"
                                                            class="inline-flex min-h-[34px] items-center rounded-[4px] bg-[#336699] px-2.5 text-[11px] font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]"
                                                        >
                                                            Bayar
                                                        </button>
                                                        @if ($paid <= 0)
                                                            <form action="{{ route('finance.invoices.cancel', $inv) }}" method="POST" onsubmit="return confirm('Batalkan invoice ini?');" class="inline-block">
                                                                @csrf @method('PATCH')
                                                                <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a62b2b] px-2 text-[11px] font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Batal</button>
                                                            </form>
                                                        @endif
                                                    @else
                                                        <span class="rounded-[2px] border border-[#1f6b48] px-1.5 py-0.5 text-[10px] font-semibold uppercase text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]">{{ \App\Support\UiLabel::text($inv->status) }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
                <section id="tagihan-vendor">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Tagihan Vendor (Utang Usaha)</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($bills->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada tagihan vendor tercatat.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr><th class="px-4 py-2.5">Tagihan</th><th class="px-3 py-2.5">Vendor</th><th class="px-3 py-2.5">Jatuh Tempo</th><th class="px-3 py-2.5 text-right">Total</th><th class="px-4 py-2.5 text-right">Aksi</th></tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($bills as $b)
                                        @php
                                            $bPaid = (float) $b->payments->sum('amount');
                                            $bRem = max(0, (float) $b->total - $bPaid);
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $b->description }}</p>
                                                <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $b->bill_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $b->vendor?->name ?? 'Vendor umum' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $b->due_date?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $b->total, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                @if ($b->status !== 'paid' && $b->status !== 'cancelled' && $bRem > 0)
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            @click="payBillUrl = '{{ route('finance.bills.pay', $b) }}'; payBillLabel = '{{ $b->bill_number }}'; payBillMax = {{ $bRem }}; payBillModal = true"
                                                            class="inline-flex min-h-[34px] items-center rounded-[4px] bg-[#336699] px-2.5 text-[11px] font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]"
                                                        >
                                                            Bayar
                                                        </button>
                                                        @if ($bPaid <= 0)
                                                            <form action="{{ route('finance.bills.cancel', $b) }}" method="POST" onsubmit="return confirm('Batalkan tagihan ini?');" class="inline-block">
                                                                @csrf @method('PATCH')
                                                                <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a62b2b] px-2 text-[11px] font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Batal</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="rounded-[2px] border border-[#1f6b48] px-1.5 py-0.5 text-[10px] font-semibold uppercase text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]">{{ \App\Support\UiLabel::text($b->status) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
                <section id="pembayaran">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Riwayat Pembayaran Invoice</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($payments->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada pembayaran invoice tercatat.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr><th class="px-4 py-2.5">Tanggal</th><th class="px-3 py-2.5">Invoice</th><th class="px-3 py-2.5">Klien</th><th class="px-3 py-2.5">Metode</th><th class="px-4 py-2.5 text-right">Nominal</th></tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($payments as $p)
                                        <tr>
                                            <td class="px-4 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $p->payment_date?->format('d M Y') }}</td>
                                            <td class="px-3 py-3 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $p->invoice?->invoice_number ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $p->invoice?->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($p->payment_method) }}</td>
                                            <td class="px-4 py-3 text-right font-semibold text-[#1f6b48] tabular-nums dark:text-[#c2f5d8]">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
            @elseif ($activeTab === 'assets')
                <section id="anggaran">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Anggaran Perusahaan</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($budgets->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada anggaran perusahaan tercatat.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr><th class="px-4 py-2.5">Nama Anggaran</th><th class="px-3 py-2.5">Periode</th><th class="px-3 py-2.5 text-right">Pagu</th><th class="px-3 py-2.5 text-right">Realisasi</th><th class="px-3 py-2.5 text-right">Sisa</th><th class="px-4 py-2.5">Pemakaian</th></tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($budgets as $bg)
                                        @php
                                            $pct = (int) ($bg->usage_percent ?? 0);
                                            $over = ($bg->remaining_amount ?? 0) < 0;
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $bg->name }}</p>
                                                <p class="text-[10px] uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($bg->budget_type) }}{{ $bg->category ? ' · ' . $bg->category->name : '' }}</p>
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $bg->period_start?->format('d M Y') }} - {{ $bg->period_end?->format('d M Y') }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $bg->amount, 0, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-[#a62b2b] dark:text-[#ffe0e0]">Rp {{ number_format((float) ($bg->spent_amount ?? 0), 0, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums {{ $over ? 'text-[#a62b2b] dark:text-[#ffe0e0]' : 'text-[#1f6b48] dark:text-[#c2f5d8]' }}">Rp {{ number_format((float) ($bg->remaining_amount ?? $bg->amount), 0, ',', '.') }}</td>
                                            <td class="w-32 px-4 py-3">
                                                <div class="flex items-center gap-2">
                                                    <div class="h-1.5 flex-1 overflow-hidden rounded-[2px] bg-[#dfd295]/70 dark:bg-[#4b79a6]">
                                                        <div class="h-full {{ $over ? 'bg-[#a62b2b] dark:bg-[#ffe0e0]' : 'bg-[#336699] dark:bg-[#ffe885]' }}" style="width: {{ $pct }}%"></div>
                                                    </div>
                                                    <span class="w-8 text-right text-[11px] tabular-nums">{{ $pct }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
                <section id="keuangan-proyek">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Keuangan per Proyek</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($projectSummaries->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada proyek terdaftar.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr><th class="px-4 py-2.5">Proyek</th><th class="px-3 py-2.5 text-right">Pendapatan</th><th class="px-3 py-2.5 text-right">Biaya</th><th class="px-4 py-2.5 text-right">Laba Proyek</th></tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($projectSummaries as $ps)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $ps['project']->name }}</td>
                                            <td class="px-3 py-3 text-right text-[#1f6b48] tabular-nums dark:text-[#c2f5d8]">Rp {{ number_format($ps['income'], 0, ',', '.') }}</td>
                                            <td class="px-3 py-3 text-right text-[#a62b2b] tabular-nums dark:text-[#ffe0e0]">Rp {{ number_format($ps['expense'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $ps['profit'] >= 0 ? 'text-[#1f6b48] dark:text-[#c2f5d8]' : 'text-[#a62b2b] dark:text-[#ffe0e0]' }}">Rp {{ number_format($ps['profit'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
                <section id="cadangan-aset">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Dana Cadangan &amp; Aset Perusahaan</h2>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="border-b border-[#dfd295] px-4 py-3 font-heading text-sm font-semibold text-[#336699] dark:border-[#4b79a6] dark:text-[#fff6ca]">Alokasi Dana Cadangan</div>
                        @if ($reserves->isEmpty())
                            <div class="p-6 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada alokasi dana cadangan.</div>
                        @else
                            <div class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                                @foreach ($reserves as $r)
                                    <div class="flex items-center justify-between gap-2 px-4 py-3">
                                        <div>
                                            <p class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $r->period_start?->format('d M Y') }} - {{ $r->period_end?->format('d M Y') }}</p>
                                            <p class="text-[11px] uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($r->status) }}</p>
                                        </div>
                                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $r->amount, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="border-b border-[#dfd295] px-4 py-3 font-heading text-sm font-semibold text-[#336699] dark:border-[#4b79a6] dark:text-[#fff6ca]">Aset Perusahaan</div>
                        @if ($assets->isEmpty())
                            <div class="p-6 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada aset perusahaan terdaftar.</div>
                        @else
                            <div class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                                @foreach ($assets as $a)
                                    <div class="flex items-center justify-between gap-2 px-4 py-3">
                                        <div>
                                            <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $a->name }}</p>
                                            <p class="text-[11px] uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($a->asset_type) }} · {{ \App\Support\UiLabel::text($a->status) }}</p>
                                        </div>
                                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) ($a->current_value ?? $a->purchase_cost), 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                </section>
            @else
                <form method="GET" action="{{ route('finance.index') }}" class="flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="reports">
                    <div>
                        <label for="rep-month" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Bulan</label>
                        <input id="rep-month" name="month" type="month" value="{{ $filters['month'] }}" class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]">
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terapkan</button>
                </form>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#1f6b48] dark:text-[#c2f5d8]">Pendapatan per Kategori</h2>
                        <dl class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                            @forelse ($pnl['income'] as $row)
                                <div class="flex justify-between py-2.5"><dt>{{ $row->category_name }}</dt><dd class="font-semibold tabular-nums">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</dd></div>
                            @empty
                                <p class="py-3 text-[#466482] dark:text-[#d6e4f2]">Belum ada pemasukan tercatat.</p>
                            @endforelse
                            <div class="flex justify-between pt-3 font-semibold"><dt>Total Pendapatan</dt><dd class="tabular-nums text-[#1f6b48] dark:text-[#c2f5d8]">Rp {{ number_format($pnl['total_income'], 0, ',', '.') }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#a62b2b] dark:text-[#ffe0e0]">Pengeluaran per Kategori</h2>
                        <dl class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                            @forelse ($pnl['expense'] as $row)
                                <div class="flex justify-between py-2.5"><dt>{{ $row->category_name }}</dt><dd class="font-semibold tabular-nums">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</dd></div>
                            @empty
                                <p class="py-3 text-[#466482] dark:text-[#d6e4f2]">Belum ada pengeluaran tercatat.</p>
                            @endforelse
                            <div class="flex justify-between pt-3 font-semibold"><dt>Total Pengeluaran</dt><dd class="tabular-nums text-[#a62b2b] dark:text-[#ffe0e0]">Rp {{ number_format($pnl['total_expense'], 0, ',', '.') }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-[4px] border border-[#4b79a6] bg-[#336699] p-6 text-[#fff6ca] lg:col-span-2 dark:bg-[#2a5682]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-heading text-sm font-semibold uppercase tracking-[0.06em] text-[#d6e4f2]">Laba / Rugi Bersih</span>
                            <span class="font-heading text-2xl font-medium tabular-nums">Rp {{ number_format($pnl['net_profit'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Modals --}}
        <x-editorial-modal show="catModal" title="Tambah Kategori Transaksi">
            <form action="{{ route('finance.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="tc-name" class="{{ $labelCls }}">Nama Kategori</label><input id="tc-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="tc-type" class="{{ $labelCls }}">Tipe</label><select id="tc-type" name="transaction_type" class="{{ $inputCls }}"><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option><option value="equity">Modal</option><option value="transfer">Transfer</option></select></div>
                <div><label for="tc-desc" class="{{ $labelCls }}">Deskripsi</label><input id="tc-desc" name="description" type="text" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Kategori</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="invModal" title="Buat Invoice Baru" subtitle="Mendukung banyak item pekerjaan. Nomor INV otomatis jika dikosongkan." maxWidth="max-w-xl">
            <form action="{{ route('finance.invoices.store') }}" method="POST" class="space-y-4">
                @csrf
                @if ($clients->isEmpty())
                    <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di halaman <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Layanan Klien &amp; CRM</a>.</p>
                @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="inv-client" class="{{ $labelCls }}">Klien</label><select id="inv-client" name="client_id" required class="{{ $inputCls }}">@foreach ($clients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                    <div><label for="inv-proj" class="{{ $labelCls }}">Proyek (Opsional)</label><select id="inv-proj" name="project_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="inv-date" class="{{ $labelCls }}">Tgl Terbit</label><input id="inv-date" name="issued_at" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="inv-due" class="{{ $labelCls }}">Jatuh Tempo</label><input id="inv-due" name="due_date" type="date" value="{{ now()->addDays(14)->toDateString() }}" class="{{ $inputCls }}"></div>
                </div>

                <div class="space-y-2 border-t border-[#dfd295] pt-3 dark:border-[#4b79a6]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Daftar Item Invoice</span>
                        <button type="button" @click="invItems.push({ description: '', quantity: 1, unit_price: '' })" class="text-xs font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">+ Tambah Baris</button>
                    </div>
                    <template x-for="(item, idx) in invItems" :key="idx">
                        <div class="grid grid-cols-12 items-end gap-2">
                            <div class="col-span-12 sm:col-span-6">
                                <input :name="'items[' + idx + '][description]'" type="text" x-model="item.description" required placeholder="Deskripsi item" class="{{ $inputCls }}">
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <input :name="'items[' + idx + '][quantity]'" type="number" step="0.01" min="0.01" x-model="item.quantity" required placeholder="Qty" class="{{ $inputCls }}">
                            </div>
                            <div class="col-span-6 sm:col-span-3">
                                <input :name="'items[' + idx + '][unit_price]'" type="number" min="0" x-model="item.unit_price" required placeholder="Harga" class="{{ $inputCls }}">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <button type="button" x-show="invItems.length > 1" @click="invItems.splice(idx, 1)" aria-label="Hapus item" class="min-h-[44px] w-full rounded-[4px] border border-[#a62b2b] text-xs font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">×</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="inv-disc" class="{{ $labelCls }}">Diskon (Rp)</label><input id="inv-disc" name="discount" type="number" min="0" value="0" class="{{ $inputCls }}"></div>
                    <div class="flex items-end pb-2.5"><label class="flex items-center gap-2 text-xs text-[#336699] dark:text-[#fff6ca]"><input type="checkbox" name="apply_tax" value="1"> Tambahkan PPN 11%</label></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terbitkan Invoice</button>
                @endif
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="payInvModal" title="Catat Pembayaran Invoice" subtitle="Otomatis membuat jurnal masuk di buku besar.">
            <form :action="payInvUrl" method="POST" class="space-y-4">
                @csrf
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Invoice: <strong class="text-[#336699] dark:text-[#fff6ca]" x-text="payInvLabel"></strong></p>
                <div><label for="pi-acc" class="{{ $labelCls }}">Akun Penerima</label><select id="pi-acc" name="account_id" required class="{{ $inputCls }}">@foreach ($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pi-amt" class="{{ $labelCls }}">Nominal (Rp)</label><input id="pi-amt" name="amount" type="number" min="1" step="0.01" x-model="payInvMax" required class="{{ $inputCls }}"></div>
                    <div><label for="pi-date" class="{{ $labelCls }}">Tanggal Bayar</label><input id="pi-date" name="payment_date" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                </div>
                <div><label for="pi-method" class="{{ $labelCls }}">Metode</label><select id="pi-method" name="payment_method" class="{{ $inputCls }}"><option value="bank_transfer">Transfer Bank</option><option value="cash">Tunai</option><option value="ewallet">E-Wallet</option><option value="other">Lainnya</option></select></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Pembayaran</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="vendorModal" title="Tambah Vendor">
            <form action="{{ route('finance.vendors.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="v-name" class="{{ $labelCls }}">Nama Vendor</label><input id="v-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="v-email" class="{{ $labelCls }}">Email</label><input id="v-email" name="email" type="email" class="{{ $inputCls }}"></div>
                    <div><label for="v-phone" class="{{ $labelCls }}">Telepon</label><input id="v-phone" name="phone" type="text" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Vendor</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="billModal" title="Tambah Tagihan Vendor">
            <form action="{{ route('finance.bills.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="bl-v" class="{{ $labelCls }}">Vendor</label><select id="bl-v" name="vendor_id" class="{{ $inputCls }}"><option value="">Vendor umum</option>@foreach ($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach</select></div>
                    <div><label for="bl-p" class="{{ $labelCls }}">Proyek (Opsional)</label><select id="bl-p" name="project_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                </div>
                <div><label for="bl-desc" class="{{ $labelCls }}">Deskripsi Tagihan</label><input id="bl-desc" name="description" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label for="bl-date" class="{{ $labelCls }}">Tanggal</label><input id="bl-date" name="bill_date" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="bl-due" class="{{ $labelCls }}">Jatuh Tempo</label><input id="bl-due" name="due_date" type="date" class="{{ $inputCls }}"></div>
                    <div><label for="bl-tot" class="{{ $labelCls }}">Total (Rp)</label><input id="bl-tot" name="total" type="number" min="1" required class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Tagihan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="payBillModal" title="Bayar Tagihan Vendor">
            <form :action="payBillUrl" method="POST" class="space-y-4">
                @csrf
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Tagihan: <strong class="text-[#336699] dark:text-[#fff6ca]" x-text="payBillLabel"></strong></p>
                <div><label for="pb-acc" class="{{ $labelCls }}">Akun Pengeluaran</label><select id="pb-acc" name="account_id" required class="{{ $inputCls }}">@foreach ($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pb-amt" class="{{ $labelCls }}">Nominal (Rp)</label><input id="pb-amt" name="amount" type="number" min="1" step="0.01" x-model="payBillMax" required class="{{ $inputCls }}"></div>
                    <div><label for="pb-date" class="{{ $labelCls }}">Tanggal Bayar</label><input id="pb-date" name="paid_at" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                </div>
                <div><label for="pb-method" class="{{ $labelCls }}">Metode</label><select id="pb-method" name="payment_method" class="{{ $inputCls }}"><option value="bank_transfer">Transfer Bank</option><option value="cash">Tunai</option><option value="ewallet">E-Wallet</option><option value="other">Lainnya</option></select></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Lunasi Tagihan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="budgetModal" title="Tambah Anggaran">
            <form action="{{ route('finance.budgets.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="bg-name" class="{{ $labelCls }}">Nama Anggaran</label><input id="bg-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="bg-type" class="{{ $labelCls }}">Tipe</label><select id="bg-type" name="budget_type" class="{{ $inputCls }}"><option value="operational">Operasional</option><option value="project">Proyek</option><option value="marketing">Pemasaran</option><option value="payroll">Penggajian</option><option value="other">Lainnya</option></select></div>
                    <div><label for="bg-amt" class="{{ $labelCls }}">Nominal (Rp)</label><input id="bg-amt" name="amount" type="number" min="1" required class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="bg-s" class="{{ $labelCls }}">Mulai</label><input id="bg-s" name="period_start" type="date" value="{{ now()->startOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="bg-e" class="{{ $labelCls }}">Selesai</label><input id="bg-e" name="period_end" type="date" value="{{ now()->endOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Anggaran</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="assetModal" title="Tambah Aset Perusahaan">
            <form action="{{ route('finance.assets.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="as-name" class="{{ $labelCls }}">Nama Aset</label><input id="as-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="as-type" class="{{ $labelCls }}">Tipe</label><select id="as-type" name="asset_type" class="{{ $inputCls }}"><option value="equipment">Perangkat</option><option value="software">Perangkat Lunak</option><option value="subscription">Langganan</option><option value="other">Lainnya</option></select></div>
                    <div><label for="as-st" class="{{ $labelCls }}">Status</label><select id="as-st" name="status" class="{{ $inputCls }}"><option value="active">Aktif</option><option value="maintenance">Perawatan</option><option value="disposed">Dihapusbukukan</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="as-cost" class="{{ $labelCls }}">Harga Beli (Rp)</label><input id="as-cost" name="purchase_cost" type="number" min="0" required class="{{ $inputCls }}"></div>
                    <div><label for="as-date" class="{{ $labelCls }}">Tgl Beli</label><input id="as-date" name="purchase_date" type="date" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Aset</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="reserveModal" title="Tambah Alokasi Dana Cadangan">
            <form action="{{ route('finance.reserves.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="rs-s" class="{{ $labelCls }}">Periode Mulai</label><input id="rs-s" name="period_start" type="date" value="{{ now()->startOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="rs-e" class="{{ $labelCls }}">Periode Selesai</label><input id="rs-e" name="period_end" type="date" value="{{ now()->endOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="rs-amt" class="{{ $labelCls }}">Nominal (Rp)</label><input id="rs-amt" name="amount" type="number" min="1" required class="{{ $inputCls }}"></div>
                    <div><label for="rs-st" class="{{ $labelCls }}">Status</label><select id="rs-st" name="status" x-model="reserveStatus" class="{{ $inputCls }}"><option value="planned">Direncanakan</option><option value="transferred">Ditransfer</option></select></div>
                </div>
                <div x-show="reserveStatus === 'transferred'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rs-from" class="{{ $labelCls }}">Rekening Asal</label>
                        <select id="rs-from" name="account_id" :required="reserveStatus === 'transferred'" class="{{ $inputCls }}">
                            <option value="">Pilih rekening asal</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rs-to" class="{{ $labelCls }}">Rekening Tujuan Cadangan</label>
                        <select id="rs-to" name="counter_account_id" :required="reserveStatus === 'transferred'" class="{{ $inputCls }}">
                            <option value="">Pilih rekening tujuan</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Alokasi</button>
            </form>
        </x-editorial-modal>
    </div>
@endsection