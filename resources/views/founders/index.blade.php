@extends('layouts.app')

@section('title', 'Founder & Payroll')

@section('content')
    @php
        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]';
    @endphp

    <div x-data="{ empModal: false, editEmpModal: false, editEmpUrl: '', editEmpSalary: 0, editEmpType: 'full_time', editEmpStatus: 'active', editEmpPos: '', deptModal: false, posModal: false, payrollModal: false, editSlipModal: false, editSlipUrl: '', editSlipName: '', editSlipBase: 0, editSlipBonus: 0, editSlipDeduction: 0, payDetailModal: false, payDetailUrl: '', payDetailName: '' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Tata Kelola &amp; SDM</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Founder &amp; Payroll</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Kelola data founder, karyawan, struktur organisasi, kepemilikan, bagi hasil, dan penggajian.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($activeTab === 'team')
                    <button type="button" @click="empModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Karyawan</button>
                    <button type="button" @click="deptModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Divisi</button>
                    <button type="button" @click="posModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Jabatan</button>
                @elseif ($activeTab === 'payroll')
                    <button type="button" @click="payrollModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Periode Payroll</button>
                @endif
            </div>
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]" aria-label="Tab Tim dan Payroll">
            @foreach ([
                'team' => 'Tim & Struktur',
                'equity' => 'Modal & Bagi Hasil',
                'payroll' => 'Penggajian',
            ] as $ftKey => $ftLabel)
                <a
                    href="{{ route('founders.index', ['tab' => $ftKey]) }}"
                    @if ($activeTab === $ftKey) aria-current="page" @endif
                    class="inline-flex min-h-[38px] items-center rounded-[4px] border px-3.5 text-xs font-semibold transition-colors {{ $activeTab === $ftKey
                        ? 'border-[#336699] bg-[#336699] text-[#fff6ca] dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                        : 'border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]' }}"
                >
                    {{ $ftLabel }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6 space-y-6">
            @if ($activeTab === 'team')
                <section id="pendiri">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Data Pendiri</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($founders as $f)
                        @php
                            $u = $f->employee?->user;
                            $own = $f->ownerships->sortByDesc('effective_from')->first();
                        @endphp
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-heading text-lg font-medium text-[#336699] dark:text-[#fff6ca]">{{ $u?->full_name ?? 'Founder' }}</h3>
                                    <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">{{ $u?->positionLabel() ?? 'Founder' }} · {{ $u?->email ?? '-' }}</p>
                                </div>
                                <span class="rounded-[2px] border border-[#204b75] px-2 py-0.5 text-xs font-semibold text-[#204b75] tabular-nums dark:border-[#ffe885] dark:text-[#ffe885]">
                                    {{ $own ? rtrim(rtrim((string) $own->ownership_percent, '0'), '.') . '%' : '-' }}
                                </span>
                            </div>
                            <p class="mt-4 text-xs text-[#466482] dark:text-[#d6e4f2]">Founder sejak: {{ $f->founder_since ?: '-' }}</p>
                        </div>
                    @endforeach
                </div>
                </section>
                <section id="karyawan">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Direktori Karyawan</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                <tr><th class="px-4 py-2.5">Karyawan</th><th class="px-3 py-2.5">Kode</th><th class="px-3 py-2.5">Jabatan</th><th class="px-3 py-2.5">Tipe</th><th class="px-3 py-2.5 text-right">Gaji Pokok</th><th class="px-4 py-2.5 text-right">Aksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                @foreach ($employees as $emp)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $emp->user?->full_name ?? $emp->employee_code }}</p>
                                            <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $emp->user?->email ?? '-' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $emp->employee_code }}</td>
                                        <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $emp->position?->title ?? '-' }}</td>
                                        <td class="px-3 py-3 uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($emp->employment_type) }}</td>
                                        <td class="px-3 py-3 text-right font-semibold whitespace-nowrap text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $emp->base_salary, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                @click="editEmpUrl = '{{ route('founders.employees.update', $emp) }}'; editEmpSalary = {{ (float) $emp->base_salary }}; editEmpType = '{{ $emp->employment_type }}'; editEmpStatus = '{{ $emp->employment_status }}'; editEmpPos = '{{ $emp->position_id ?? '' }}'; editEmpModal = true"
                                                class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold dark:border-[#9ec2e6]"
                                            >Ubah</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                </section>
                <section id="organisasi">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Divisi &amp; Jabatan</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <h3 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Divisi / Departemen</h3>
                        <ul class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                            @forelse ($departments as $d)
                                <li class="py-2.5"><p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $d->name }}</p><p class="text-[#466482] dark:text-[#d6e4f2]">{{ $d->description ?: '-' }}</p></li>
                            @empty
                                <li class="py-3 text-[#466482] dark:text-[#d6e4f2]">Belum ada divisi terdaftar.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <h3 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Jabatan</h3>
                        <ul class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                            @forelse ($positions as $pos)
                                <li class="flex justify-between gap-2 py-2.5"><span class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $pos->title }}</span><span class="text-[#466482] dark:text-[#d6e4f2]">{{ $pos->department?->name ?? 'Lintas divisi' }}</span></li>
                            @empty
                                <li class="py-3 text-[#466482] dark:text-[#d6e4f2]">Belum ada jabatan terdaftar.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                </section>
                <section id="beban-tugas">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Pembagian Beban Tugas</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($employees as $emp)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 text-xs dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex items-center justify-between border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]">
                                <span class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $emp->user?->full_name ?? $emp->employee_code }}</span>
                                <span class="tabular-nums text-[#466482] dark:text-[#d6e4f2]">{{ $emp->assignedTasks->count() }} tugas</span>
                            </div>
                            <ul class="mt-3 divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                @forelse ($emp->assignedTasks->take(6) as $t)
                                    <li class="flex justify-between gap-2 py-2"><span class="truncate text-[#336699] dark:text-[#fff6ca]">{{ $t->title }}</span><span class="shrink-0 uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($t->status) }}</span></li>
                                @empty
                                    <li class="py-2 text-[#466482] dark:text-[#d6e4f2]">Belum ada tugas aktif ditugaskan.</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
                </section>
            @elseif ($activeTab === 'equity')
                <section class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="flex flex-col gap-4 border-b border-[#dfd295] pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-[#4b79a6]">
                        <div>
                            <h2 class="font-heading text-base font-semibold text-[#336699] dark:text-[#fff6ca]">Pembagian Laba Bersih</h2>
                            <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Formula sepertiga untuk Pendiri 1, Pendiri 2, dan Dana Cadangan perusahaan.</p>
                        </div>
                        <form action="{{ route('founders.profit.draft') }}" method="POST" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <label for="profit-draft-period" class="sr-only">Periode pembagian laba</label>
                            <input id="profit-draft-period" name="period" type="month" value="{{ now()->subMonth()->format('Y-m') }}" required class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]">
                            <button type="submit" class="min-h-[40px] rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Buat Draft</button>
                        </form>
                    </div>

                    @forelse ($periods as $periodItem)
                        <div class="mt-5 rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-4 dark:border-[#4b79a6] dark:bg-[#336699]">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]">
                                <div>
                                    <p class="font-heading text-sm font-semibold tabular-nums">Periode {{ $periodItem['period'] }}</p>
                                    <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">
                                        Laba Bersih: Rp {{ number_format($periodItem['net_profit'], 0, ',', '.') }} · Cadangan: Rp {{ number_format($periodItem['reserve_amount'], 0, ',', '.') }} ({{ \App\Support\UiLabel::text($periodItem['reserve_status']) }})
                                    </p>
                                </div>
                                <span class="rounded-[2px] border border-[#617c96] px-2 py-0.5 text-[10px] font-semibold uppercase tabular-nums dark:border-[#9ec2e6]">
                                    {{ \App\Support\UiLabel::text($periodItem['status']) }} · {{ $periodItem['approved_count'] }}/{{ $periodItem['required_approvals'] }}
                                </span>
                            </div>
                            <div class="mt-3 overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-[#dfd295] text-[#466482] dark:border-[#4b79a6] dark:text-[#d6e4f2]"><tr><th class="px-4 py-2.5">Pendiri</th><th class="px-3 py-2.5 text-right">Bagian</th><th class="px-3 py-2.5">Persetujuan</th><th class="px-4 py-2.5 text-right">Tindakan</th></tr></thead>
                                    <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                        @foreach ($periodItem['rows'] as $row)
                                            <tr>
                                                <td class="px-4 py-3 font-semibold">{{ $row['founder_name'] }}</td>
                                                <td class="px-3 py-3 text-right font-semibold whitespace-nowrap tabular-nums">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                                                <td class="px-3 py-3">@foreach ($row['approvals'] as $ap)<span class="mr-2">{{ $ap['founder_name'] }}: <strong>{{ \App\Support\UiLabel::text($ap['status']) }}</strong></span>@endforeach</td>
                                                <td class="px-4 py-3 text-right">
                                                    @if ($row['status'] === 'planned' && $row['my_approval'] === 'pending' && $currentFounderId)
                                                        <div class="inline-flex gap-1.5">
                                                            <form action="{{ route('founders.profit.approve', $row['id']) }}" method="POST">@csrf<input type="hidden" name="decision" value="approved"><button type="submit" class="min-h-[34px] rounded-[4px] bg-[#336699] px-3 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Setujui</button></form>
                                                            <form action="{{ route('founders.profit.approve', $row['id']) }}" method="POST">@csrf<input type="hidden" name="decision" value="rejected"><button type="submit" class="min-h-[34px] rounded-[4px] border border-[#a62b2b] px-3 text-xs font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Tolak</button></form>
                                                        </div>
                                                    @else
                                                        <span class="text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($row['status']) }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($periodItem['can_execute'])
                                <form action="{{ route('founders.profit.execute') }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3 border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                                    @csrf
                                    <input type="hidden" name="period" value="{{ $periodItem['period'] }}">
                                    <div>
                                        <label for="src-acc-{{ $periodItem['period'] }}" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Rekening Sumber</label>
                                        <select id="src-acc-{{ $periodItem['period'] }}" name="source_account_id" required class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#f5e9b2] px-3 text-xs dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                                            @foreach ($accounts as $idx => $acc)
                                                <option value="{{ $acc->id }}" @selected($idx === 0)>{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="rsv-acc-{{ $periodItem['period'] }}" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Rekening Dana Cadangan</label>
                                        <select id="rsv-acc-{{ $periodItem['period'] }}" name="reserve_account_id" required class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#f5e9b2] px-3 text-xs dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                                            @foreach ($accounts as $idx => $acc)
                                                <option value="{{ $acc->id }}" @selected($idx === 1)>{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="min-h-[40px] rounded-[4px] bg-[#1f6b48] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#c2f5d8] dark:text-[#336699]">Cairkan Laba Periode {{ $periodItem['period'] }}</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada draft pembagian laba.</p>
                    @endforelse
                </section>
                <section class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <h2 class="font-heading text-base font-semibold text-[#336699] dark:text-[#fff6ca]">Modal Founder</h2>
                    <div class="mt-4 mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-4 dark:border-[#4b79a6] dark:bg-[#336699]">
                            <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Total Modal Disetor</p>
                            <p class="font-heading mt-1 text-lg font-medium tabular-nums">Rp {{ number_format($totalCapital, 0, ',', '.') }}</p>
                        </div>
                        @foreach ($capitalSummary as $item)
                            <div class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-4 dark:border-[#4b79a6] dark:bg-[#336699]">
                                <p class="truncate text-xs text-[#466482] dark:text-[#d6e4f2]">{{ $item['name'] }}</p>
                                <p class="font-heading mt-1 text-lg font-medium tabular-nums">Rp {{ number_format($item['total'], 0, ',', '.') }}</p>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('founders.capital.store') }}" method="POST" class="mb-6 grid grid-cols-1 gap-4 rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-4 sm:grid-cols-2 lg:grid-cols-3 dark:border-[#4b79a6] dark:bg-[#336699]">
                        @csrf
                        <div><label for="cap-f" class="{{ $labelCls }}">Pendiri</label><select id="cap-f" name="founder_id" required class="{{ $inputCls }}">@foreach ($founders as $f)<option value="{{ $f->id }}">{{ $f->employee?->user?->full_name ?? 'Founder' }}</option>@endforeach</select></div>
                        <div><label for="cap-a" class="{{ $labelCls }}">Akun Tujuan</label><select id="cap-a" name="account_id" required class="{{ $inputCls }}">@foreach ($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->name }}</option>@endforeach</select></div>
                        <div><label for="cap-amt" class="{{ $labelCls }}">Nominal (Rp)</label><input id="cap-amt" name="amount" type="number" min="1" step="0.01" required class="{{ $inputCls }}"></div>
                        <div><label for="cap-d" class="{{ $labelCls }}">Tanggal</label><input id="cap-d" name="contribution_date" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                        <div><label for="cap-desc" class="{{ $labelCls }}">Catatan</label><input id="cap-desc" name="description" type="text" class="{{ $inputCls }}"></div>
                        <div class="flex items-end"><button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Catat Setoran</button></div>
                    </form>

                    @if ($contributions->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] text-[#466482] dark:border-[#4b79a6] dark:text-[#d6e4f2]"><tr><th class="px-4 py-2">Tanggal</th><th class="px-3 py-2">Pendiri</th><th class="px-3 py-2">Akun</th><th class="px-4 py-2 text-right">Nominal</th></tr></thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($contributions as $c)
                                        <tr><td class="px-4 py-2.5 whitespace-nowrap tabular-nums">{{ $c->contribution_date?->format('d M Y') }}</td><td class="px-3 py-2.5 font-semibold">{{ $c->founder?->employee?->user?->full_name ?? '-' }}</td><td class="px-3 py-2.5 text-[#466482] dark:text-[#d6e4f2]">{{ $c->account?->name ?? '-' }}</td><td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap tabular-nums">Rp {{ number_format((float) $c->amount, 0, ',', '.') }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @else
                <section id="periode-payroll">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Periode Payroll</h2>
                <div class="space-y-4">
                    @forelse ($payrolls as $pr)
                        <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#dfd295] px-5 py-3.5 dark:border-[#4b79a6]">
                                <div>
                                    <p class="font-heading text-sm font-semibold tabular-nums">Periode {{ $pr->period_start?->format('d M Y') }} - {{ $pr->period_end?->format('d M Y') }}</p>
                                    <p class="text-[11px] uppercase text-[#466482] dark:text-[#d6e4f2]">Status: {{ \App\Support\UiLabel::text($pr->status) }}</p>
                                </div>
                                <form action="{{ route('founders.payroll.status', $pr) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" aria-label="Status payroll" class="min-h-[34px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-xs dark:border-[#9ec2e6] dark:bg-[#336699]">
                                        @foreach (['draft', 'approved', 'paid', 'cancelled'] as $st)<option value="{{ $st }}" @selected($pr->status === $st)>{{ \App\Support\UiLabel::text($st) }}</option>@endforeach
                                    </select>
                                </form>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-[#dfd295] text-[#466482] dark:border-[#4b79a6] dark:text-[#d6e4f2]"><tr><th class="px-5 py-2">Karyawan</th><th class="px-3 py-2 text-right">Pokok</th><th class="px-3 py-2 text-right">Bonus</th><th class="px-3 py-2 text-right">Potongan</th><th class="px-3 py-2 text-right">Bersih</th><th class="px-5 py-2 text-right">Aksi</th></tr></thead>
                                    <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                        @foreach ($pr->details as $d)
                                            @php $isPaid = (float) $d->payments->sum('amount') + 0.001 >= (float) $d->net_salary; @endphp
                                            <tr>
                                                <td class="px-5 py-2.5 font-semibold">{{ $d->employee?->user?->full_name ?? $d->employee?->employee_code }}</td>
                                                <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums">Rp {{ number_format((float) $d->base_salary, 0, ',', '.') }}</td>
                                                <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums">Rp {{ number_format((float) $d->bonus, 0, ',', '.') }}</td>
                                                <td class="px-3 py-2.5 text-right whitespace-nowrap tabular-nums">Rp {{ number_format((float) $d->deduction, 0, ',', '.') }}</td>
                                                <td class="px-3 py-2.5 text-right font-semibold whitespace-nowrap tabular-nums">Rp {{ number_format((float) $d->net_salary, 0, ',', '.') }}</td>
                                                <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                                    @if ($isPaid)
                                                        <span class="font-semibold text-[#1f6b48] dark:text-[#c2f5d8]">Lunas</span>
                                                    @else
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <button type="button" @click="editSlipUrl = @js(route('founders.payroll.detail.update', $d)); editSlipName = @js($d->employee?->user?->full_name ?? 'Karyawan'); editSlipBase = {{ (float) $d->base_salary }}; editSlipBonus = {{ (float) $d->bonus }}; editSlipDeduction = {{ (float) $d->deduction }}; editSlipModal = true" class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2 text-[11px] font-semibold dark:border-[#9ec2e6]">Ubah</button>
                                                            <button type="button" @click="payDetailUrl = @js(route('founders.payroll.pay', $d)); payDetailName = @js($d->employee?->user?->full_name ?? 'Karyawan'); payDetailModal = true" class="min-h-[32px] rounded-[4px] bg-[#336699] px-2.5 text-[11px] font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Bayar</button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">Belum ada periode payroll dibuat.</div>
                    @endforelse
                </div>
                </section>
                <section id="riwayat-gaji">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Riwayat Pembayaran Gaji</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($payrollPayments->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada riwayat pembayaran gaji.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] text-[#466482] dark:border-[#4b79a6] dark:text-[#d6e4f2]"><tr><th class="px-4 py-2.5">Tanggal</th><th class="px-3 py-2.5">Karyawan</th><th class="px-3 py-2.5">Akun</th><th class="px-4 py-2.5 text-right">Nominal</th></tr></thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($payrollPayments as $pp)
                                        <tr><td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $pp->paid_at?->format('d M Y') }}</td><td class="px-3 py-3 font-semibold">{{ $pp->detail?->employee?->user?->full_name ?? '-' }}</td><td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $pp->account?->name ?? '-' }}</td><td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums">Rp {{ number_format((float) $pp->amount, 0, ',', '.') }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
            @endif
        </div>

        {{-- Modals --}}
        <x-editorial-modal show="empModal" title="Tambah Karyawan Baru" subtitle="Membuat akun user sekaligus profil karyawan.">
            <form action="{{ route('founders.employees.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="em-name" class="{{ $labelCls }}">Nama Lengkap</label><input id="em-name" name="full_name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="em-email" class="{{ $labelCls }}">Email</label><input id="em-email" name="email" type="email" required class="{{ $inputCls }}"></div>
                    <div><label for="em-pass" class="{{ $labelCls }}">Kata Sandi Awal</label><input id="em-pass" name="password" type="password" minlength="8" required class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="em-role" class="{{ $labelCls }}">Role</label><select id="em-role" name="role_id" class="{{ $inputCls }}">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ \App\Support\UiLabel::text($r->name) }}</option>@endforeach</select></div>
                    <div><label for="em-pos" class="{{ $labelCls }}">Jabatan</label><select id="em-pos" name="position_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($positions as $pos)<option value="{{ $pos->id }}">{{ $pos->title }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="em-type" class="{{ $labelCls }}">Tipe Kerja</label><select id="em-type" name="employment_type" class="{{ $inputCls }}"><option value="full_time">Penuh Waktu</option><option value="part_time">Paruh Waktu</option><option value="contract">Kontrak</option><option value="intern">Magang</option></select></div>
                    <div><label for="em-sal" class="{{ $labelCls }}">Gaji Pokok (Rp)</label><input id="em-sal" name="base_salary" type="number" min="0" value="0" required class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Karyawan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="deptModal" title="Tambah Divisi">
            <form action="{{ route('founders.departments.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="dp-name" class="{{ $labelCls }}">Nama Divisi</label><input id="dp-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="dp-desc" class="{{ $labelCls }}">Deskripsi</label><input id="dp-desc" name="description" type="text" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Divisi</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="posModal" title="Tambah Jabatan">
            <form action="{{ route('founders.positions.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="ps-dept" class="{{ $labelCls }}">Divisi</label><select id="ps-dept" name="department_id" class="{{ $inputCls }}"><option value="">Lintas divisi</option>@foreach ($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                <div><label for="ps-title" class="{{ $labelCls }}">Nama Jabatan</label><input id="ps-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Jabatan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="payrollModal" title="Buat Periode Payroll" subtitle="Slip gaji dibuat otomatis untuk semua karyawan aktif.">
            <form action="{{ route('founders.payroll.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="prl-s" class="{{ $labelCls }}">Mulai</label><input id="prl-s" name="period_start" type="date" value="{{ now()->startOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="prl-e" class="{{ $labelCls }}">Selesai</label><input id="prl-e" name="period_end" type="date" value="{{ now()->endOfMonth()->toDateString() }}" required class="{{ $inputCls }}"></div>
                </div>
                <div><label for="prl-notes" class="{{ $labelCls }}">Catatan</label><input id="prl-notes" name="notes" type="text" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Buat Periode</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="editEmpModal" title="Ubah Data Karyawan">
            <form :action="editEmpUrl" method="POST" class="space-y-4">
                @csrf @method('PUT')
                <div><label for="ee-pos" class="{{ $labelCls }}">Jabatan</label><select id="ee-pos" name="position_id" x-model="editEmpPos" class="{{ $inputCls }}"><option value="">-</option>@foreach ($positions as $pos)<option value="{{ $pos->id }}">{{ $pos->title }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ee-type" class="{{ $labelCls }}">Tipe Kerja</label><select id="ee-type" name="employment_type" x-model="editEmpType" class="{{ $inputCls }}"><option value="founder">Founder</option><option value="full_time">Penuh Waktu</option><option value="part_time">Paruh Waktu</option><option value="contract">Kontrak</option><option value="intern">Magang</option></select></div>
                    <div><label for="ee-st" class="{{ $labelCls }}">Status</label><select id="ee-st" name="employment_status" x-model="editEmpStatus" class="{{ $inputCls }}"><option value="active">Aktif</option><option value="inactive">Nonaktif</option><option value="resigned">Berhenti</option></select></div>
                </div>
                <div><label for="ee-sal" class="{{ $labelCls }}">Gaji Pokok (Rp)</label><input id="ee-sal" name="base_salary" type="number" min="0" x-model="editEmpSalary" required class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Perubahan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="editSlipModal" title="Ubah Komponen Slip Gaji" subtitle="Bonus dan potongan dihitung otomatis ke gaji bersih.">
            <form :action="editSlipUrl" method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Karyawan: <strong class="text-[#336699] dark:text-[#fff6ca]" x-text="editSlipName"></strong></p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div><label for="es-base" class="{{ $labelCls }}">Gaji Pokok</label><input id="es-base" name="base_salary" type="number" min="0" x-model="editSlipBase" required class="{{ $inputCls }}"></div>
                    <div><label for="es-bon" class="{{ $labelCls }}">Bonus</label><input id="es-bon" name="bonus" type="number" min="0" x-model="editSlipBonus" class="{{ $inputCls }}"></div>
                    <div><label for="es-ded" class="{{ $labelCls }}">Potongan</label><input id="es-ded" name="deduction" type="number" min="0" x-model="editSlipDeduction" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Slip Gaji</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="payDetailModal" title="Bayar Slip Gaji">
            <form :action="payDetailUrl" method="POST" class="space-y-4">
                @csrf
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Karyawan: <strong class="text-[#336699] dark:text-[#fff6ca]" x-text="payDetailName"></strong></p>
                <div><label for="pd-acc" class="{{ $labelCls }}">Akun Sumber</label><select id="pd-acc" name="account_id" required class="{{ $inputCls }}">@foreach ($accounts as $acc)<option value="{{ $acc->id }}">{{ $acc->name }}</option>@endforeach</select></div>
                <div><label for="pd-date" class="{{ $labelCls }}">Tanggal Bayar</label><input id="pd-date" name="paid_at" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Bayar &amp; Catat Jurnal</button>
            </form>
        </x-editorial-modal>
    </div>
@endsection
