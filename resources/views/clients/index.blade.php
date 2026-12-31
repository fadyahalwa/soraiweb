@extends('layouts.app')

@section('title', 'Layanan Klien & CRM')

@section('content')
    @php
        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]';
    @endphp

    <div x-data="{ clientModal: false, editClientModal: false, editClientUrl: '', editClientName: '', editClientCompany: '', editClientEmail: '', editClientPhone: '', editClientType: 'company', editClientStatus: 'active', detailDrawer: false, detailLoading: false, detailData: null, async openClientDetail(url) { this.detailDrawer = true; this.detailLoading = true; this.detailData = null; try { const r = await fetch(url, { headers: { 'Accept': 'application/json' } }); if (r.ok) this.detailData = await r.json(); } finally { this.detailLoading = false; } }, contactModal: false, commModal: false, reqModal: false, svcModal: false, pkgModal: false, propModal: false, propItems: [{ description: '', quantity: 1, unit_price: '' }], contractModal: false, fbModal: false }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Relasi &amp; Penjualan</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Layanan Klien &amp; CRM</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Kelola data klien, kontak, komunikasi, permintaan layanan, katalog, proposal, kontrak, dan feedback.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($activeTab === 'clients')
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="clientModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Klien</button>
                    @endif
                    <button type="button" @click="contactModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Kontak</button>
                    <button type="button" @click="commModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Komunikasi</button>
                    <button type="button" @click="fbModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Feedback</button>
                @elseif ($activeTab === 'pipeline')
                    <button type="button" @click="reqModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Permintaan</button>
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="propModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Buat Proposal</button>
                        <button type="button" @click="contractModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Kontrak</button>
                    @endif
                @else
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="svcModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Layanan</button>
                        <button type="button" @click="pkgModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Paket</button>
                    @endif
                @endif
            </div>
        </div>

        <div class="mt-6">
            @if ($activeTab === 'clients')
                <form method="GET" action="{{ route('clients.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="clients">
                    <div>
                        <label for="cln-filter-status" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Status</label>
                        <select id="cln-filter-status" name="status" class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]">
                            <option value="">Semua status</option>
                            @foreach (['prospect', 'active', 'inactive', 'archived'] as $st)
                                <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ \App\Support\UiLabel::text($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label for="cln-filter-q" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Cari Klien</label>
                        <input id="cln-filter-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama, perusahaan, kode CLN..." class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terapkan</button>
                </form>

                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($clients->isEmpty())
                        <div class="px-5 py-10 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien sesuai filter.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Tipe</th>
                                        <th class="px-3 py-2.5">Kontak</th>
                                        <th class="px-3 py-2.5">Proyek</th>
                                        <th class="px-3 py-2.5">Status</th>
                                        <th class="px-4 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($clients as $c)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $c->name }}</p>
                                                <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $c->client_code }}{{ $c->company_name ? ' · ' . $c->company_name : '' }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] uppercase dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($c->client_type) }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $c->email ?: '-' }}{{ $c->phone ? ' · ' . $c->phone : '' }}</td>
                                            <td class="px-3 py-3 text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $c->projects_count }}</td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $c->status === 'active' ? 'border-[#1f6b48] text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]' : 'border-[#617c96] text-[#466482] dark:border-[#9ec2e6] dark:text-[#d6e4f2]' }}">{{ \App\Support\UiLabel::text($c->status) }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" @click="openClientDetail('{{ route('clients.show', $c) }}')" class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold dark:border-[#9ec2e6]">Detail</button>
                                                    @if ($canManageCrm ?? true)
                                                        <button type="button" @click="editClientUrl = @js(route('clients.update', $c)); editClientName = @js($c->name); editClientCompany = @js($c->company_name ?? ''); editClientEmail = @js($c->email ?? ''); editClientPhone = @js($c->phone ?? ''); editClientType = @js($c->client_type); editClientStatus = @js($c->status); editClientModal = true" class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold dark:border-[#9ec2e6]">Ubah</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-[#dfd295] px-4 py-3 dark:border-[#4b79a6]">{{ $clients->links() }}</div>
                    @endif
                </div>
                <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <section id="kontak">
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Kontak PIC Klien</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($contacts->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada kontak klien tersimpan.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Nama</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Jabatan</th>
                                        <th class="px-3 py-2.5">Email / Telepon</th>
                                        <th class="px-4 py-2.5 text-right">Peran</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($contacts as $ct)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $ct->name }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $ct->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $ct->role_title ?: '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $ct->email ?: '-' }} · {{ $ct->phone ?: '-' }}</td>
                                            <td class="px-4 py-3 text-right">{{ $ct->is_primary ? 'Kontak Utama' : 'Sekunder' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                    </section>
                    <section id="komunikasi">
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Riwayat Komunikasi</h2>
                <div class="space-y-3">
                    @forelse ($communications as $cm)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 text-xs dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $cm->subject ?: ucfirst($cm->channel) }}</span>
                                    <span class="ml-2 text-[#466482] dark:text-[#d6e4f2]">{{ $cm->client?->name ?? '-' }} · {{ $cm->channel }} ({{ $cm->direction }})</span>
                                </div>
                                <span class="text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $cm->communicated_at?->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#466482] dark:text-[#d6e4f2]">{{ $cm->summary }}</p>
                            @if ($cm->follow_up_at)
                                <p class="mt-2 font-semibold text-[#204b75] tabular-nums dark:text-[#ffe885]">Follow-up: {{ $cm->follow_up_at->format('d M Y, H:i') }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">Belum ada riwayat komunikasi klien.</div>
                    @endforelse
                </div>
                    </section>
                </div>
                <section id="feedback" class="mt-8">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Feedback &amp; Komplain Klien</h2>
                <div class="space-y-3">
                    @forelse ($feedbacks as $fb)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 text-xs dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $fb->feedback_type === 'complaint' ? 'border-[#a62b2b] text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]' : 'border-[#1f6b48] text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]' }}">{{ \App\Support\UiLabel::text($fb->feedback_type) }}</span>
                                    <span class="ml-2 font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $fb->subject }}</span>
                                    <p class="mt-1 text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $fb->client?->name ?? '-' }}{{ $fb->project ? ' · ' . $fb->project->name : '' }}{{ $fb->rating ? ' · Rating ' . $fb->rating . '/5' : '' }}</p>
                                </div>
                                <form action="{{ route('clients.feedback.status', $fb) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" aria-label="Status feedback {{ $fb->subject }}" class="min-h-[32px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-[11px] text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                        @foreach (['open', 'in_review', 'resolved', 'closed'] as $st)
                                            <option value="{{ $st }}" @selected($fb->status === $st)>{{ \App\Support\UiLabel::text($st) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#466482] dark:text-[#d6e4f2]">{{ $fb->message }}</p>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">Belum ada feedback atau komplain klien tercatat.</div>
                    @endforelse
                </div>
                </section>
            @elseif ($activeTab === 'pipeline')
                <section id="permintaan">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">1. Permintaan Layanan</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($serviceRequests->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada permintaan layanan baru.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Permintaan</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Estimasi Budget</th>
                                        <th class="px-3 py-2.5">Target</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($serviceRequests as $sr)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $sr->request_title }}</p>
                                                <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $sr->service?->name ?? '-' }}{{ $sr->package ? ' · ' . $sr->package->name : '' }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $sr->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#336699] tabular-nums dark:text-[#fff6ca]">
                                                @if ($sr->budget_min || $sr->budget_max)
                                                    Rp {{ number_format((float) ($sr->budget_min ?? 0), 0, ',', '.') }} - {{ number_format((float) ($sr->budget_max ?? 0), 0, ',', '.') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $sr->desired_deadline?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-4 py-3 text-right">
                                                <form action="{{ route('clients.requests.status', $sr) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" aria-label="Status permintaan {{ $sr->request_title }}" class="min-h-[32px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-[11px] text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                                        @foreach (['new', 'reviewing', 'quoted', 'approved', 'rejected', 'converted'] as $st)
                                                            <option value="{{ $st }}" @selected($sr->status === $st)>{{ \App\Support\UiLabel::text($st) }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
                <section id="proposal" class="mt-8">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">2. Proposal Penawaran Harga</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($proposals->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada proposal penawaran harga.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Proposal</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Terbit</th>
                                        <th class="px-3 py-2.5 text-right">Total</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($proposals as $pr)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $pr->title }}</p>
                                                <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $pr->proposal_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $pr->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $pr->issued_at?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $pr->total, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('clients.proposals.print', $pr) }}" target="_blank" class="inline-flex min-h-[32px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold dark:border-[#9ec2e6]">Cetak</a>
                                                    <form action="{{ route('clients.proposals.status', $pr) }}" method="POST" class="inline-block">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="status" onchange="this.form.submit()" aria-label="Status proposal {{ $pr->proposal_number }}" class="min-h-[32px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-[11px] text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                                            @foreach (['draft', 'sent', 'accepted', 'rejected', 'expired'] as $st)
                                                                <option value="{{ $st }}" @selected($pr->status === $st)>{{ \App\Support\UiLabel::text($st) }}</option>
                                                            @endforeach
                                                        </select>
                                                    </form>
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
                <section id="kontrak" class="mt-8">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">3. Kontrak Kerja Sama</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($contracts->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada kontrak kerja sama tercatat.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Kontrak</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Periode</th>
                                        <th class="px-3 py-2.5 text-right">Nilai</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($contracts as $ct)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $ct->title }}</p>
                                                <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $ct->contract_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $ct->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $ct->start_date?->format('d M Y') ?? '-' }} - {{ $ct->end_date?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $ct->contract_value, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right uppercase">{{ \App\Support\UiLabel::text($ct->status) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                </section>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @forelse ($services as $svc)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <h2 class="font-heading text-base font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $svc->name }}</h2>
                            <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">{{ $svc->description ?: 'Tanpa deskripsi layanan.' }}</p>
                            <div class="mt-4 divide-y divide-[#dfd295] border-t border-[#dfd295] text-xs dark:divide-[#4b79a6] dark:border-[#4b79a6]">
                                @forelse ($svc->packages as $pkg)
                                    <div class="flex items-center justify-between gap-2 py-2.5">
                                        <div>
                                            <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $pkg->name }}</p>
                                            <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $pkg->estimated_days ? $pkg->estimated_days . ' hari kerja' : 'Durasi fleksibel' }}</p>
                                        </div>
                                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Rp {{ number_format((float) $pkg->base_price, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="py-2.5 text-[#466482] dark:text-[#d6e4f2]">Belum ada paket untuk layanan ini.</p>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] lg:col-span-2 dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">Belum ada katalog layanan terdaftar.</div>
                    @endforelse
                </div>
            @endif
        </div>

        {{-- Client 360 Detail Slide-Over Drawer --}}
        <div
            x-show="detailDrawer"
            x-cloak
            x-transition:enter="sorai-drawer-backdrop-enter"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="sorai-drawer-backdrop-leave"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click.self="detailDrawer = false"
            class="sorai-glass-backdrop fixed inset-0 z-50 flex justify-end bg-[#336699]/65"
        >
            <aside
                x-show="detailDrawer"
                x-transition:enter="sorai-drawer-enter"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="sorai-drawer-leave"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="sorai-glass-panel h-full w-full max-w-md overflow-y-auto border-l border-[#617c96] bg-[#fff6ca] p-6 shadow-xl dark:border-[#9ec2e6] dark:bg-[#2a5682]"
                aria-label="Detail 360 klien"
            >
                <div class="mb-4 flex items-center justify-between border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]">
                    <h2 class="font-heading text-base font-semibold text-[#336699] dark:text-[#fff6ca]">Ringkasan Klien</h2>
                    <button type="button" @click="detailDrawer = false" class="min-h-[34px] rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold dark:border-[#9ec2e6]">Tutup</button>
                </div>
                <div x-show="detailLoading" class="py-10 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Memuat data klien...</div>
                <template x-if="!detailLoading && detailData">
                    <div class="space-y-5 text-xs">
                        <div>
                            <p class="text-[11px] font-semibold text-[#204b75] tabular-nums dark:text-[#ffe885]" x-text="detailData.code"></p>
                            <p class="font-heading text-lg font-medium" x-text="detailData.name"></p>
                            <p class="text-[#466482] dark:text-[#d6e4f2]" x-text="(detailData.email || '-') + ' · ' + (detailData.phone || '-')"></p>
                        </div>
                        <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#466482] dark:text-[#d6e4f2]">Proyek Terkait</p>
                            <template x-if="!detailData.projects.length"><p class="text-[#466482] dark:text-[#d6e4f2]">Belum ada proyek.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(p, i) in detailData.projects" :key="i">
                                    <li class="flex justify-between rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] px-3 py-2 dark:border-[#4b79a6] dark:bg-[#336699]">
                                        <a :href="p.url" class="font-semibold hover:underline" x-text="p.name"></a>
                                        <span class="tabular-nums" x-text="p.progress + '%'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        @if (auth()->user()?->hasFinanceAccess())
                        <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#466482] dark:text-[#d6e4f2]">Invoice</p>
                            <template x-if="!detailData.invoices.length"><p class="text-[#466482] dark:text-[#d6e4f2]">Belum ada invoice.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(inv, i) in detailData.invoices" :key="i">
                                    <li class="flex justify-between"><span class="font-semibold tabular-nums" x-text="inv.number"></span><span class="uppercase" x-text="inv.status"></span></li>
                                </template>
                            </ul>
                        </div>
                        @endif
                        <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#466482] dark:text-[#d6e4f2]">Kontak</p>
                            <template x-if="!detailData.contacts.length"><p class="text-[#466482] dark:text-[#d6e4f2]">Belum ada kontak.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(ct, i) in detailData.contacts" :key="i">
                                    <li class="flex justify-between gap-2"><span class="font-semibold" x-text="ct.name + (ct.is_primary ? ' (utama)' : '')"></span><span class="text-[#466482] dark:text-[#d6e4f2]" x-text="ct.email || ct.phone || '-'"></span></li>
                                </template>
                            </ul>
                        </div>
                        <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#466482] dark:text-[#d6e4f2]">Feedback &amp; Komplain</p>
                            <template x-if="!detailData.feedbacks.length"><p class="text-[#466482] dark:text-[#d6e4f2]">Belum ada feedback.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(fb, i) in detailData.feedbacks" :key="i">
                                    <li class="flex justify-between gap-2"><span x-text="fb.subject"></span><span class="uppercase text-[#466482] dark:text-[#d6e4f2]" x-text="fb.type + ' · ' + fb.status"></span></li>
                                </template>
                            </ul>
                        </div>
                        <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#466482] dark:text-[#d6e4f2]">Komunikasi Terakhir</p>
                            <template x-if="!detailData.communications.length"><p class="text-[#466482] dark:text-[#d6e4f2]">Belum ada riwayat komunikasi.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(cm, i) in detailData.communications" :key="i">
                                    <li class="flex justify-between"><span x-text="cm.subject"></span><span class="text-[#466482] tabular-nums dark:text-[#d6e4f2]" x-text="cm.date"></span></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </aside>
        </div>

        {{-- Modals --}}
        <x-editorial-modal show="editClientModal" title="Ubah Data Klien">
            <form :action="editClientUrl" method="POST" class="space-y-4">
                @csrf @method('PUT')
                <div><label for="ec-name" class="{{ $labelCls }}">Nama Klien</label><input id="ec-name" name="name" type="text" x-model="editClientName" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ec-type" class="{{ $labelCls }}">Tipe</label><select id="ec-type" name="client_type" x-model="editClientType" class="{{ $inputCls }}"><option value="company">Perusahaan</option><option value="individual">Individu</option><option value="organization">Organisasi</option></select></div>
                    <div><label for="ec-status" class="{{ $labelCls }}">Status</label><select id="ec-status" name="status" x-model="editClientStatus" class="{{ $inputCls }}"><option value="prospect">Prospek</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option><option value="archived">Arsip</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ec-email" class="{{ $labelCls }}">Email</label><input id="ec-email" name="email" type="email" x-model="editClientEmail" class="{{ $inputCls }}"></div>
                    <div><label for="ec-phone" class="{{ $labelCls }}">Telepon</label><input id="ec-phone" name="phone" type="text" x-model="editClientPhone" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="ec-co" class="{{ $labelCls }}">Perusahaan</label><input id="ec-co" name="company_name" type="text" x-model="editClientCompany" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Perubahan</button>
            </form>
        </x-editorial-modal>
        <x-editorial-modal show="clientModal" title="Tambah Klien Baru" subtitle="Kode CLN dibuat otomatis.">
            <form action="{{ route('clients.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="c-name" class="{{ $labelCls }}">Nama Klien</label><input id="c-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="c-type" class="{{ $labelCls }}">Tipe</label><select id="c-type" name="client_type" class="{{ $inputCls }}"><option value="company">Perusahaan</option><option value="individual">Individu</option><option value="organization">Organisasi</option></select></div>
                    <div><label for="c-status" class="{{ $labelCls }}">Status</label><select id="c-status" name="status" class="{{ $inputCls }}"><option value="prospect">Prospek</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="c-email" class="{{ $labelCls }}">Email</label><input id="c-email" name="email" type="email" class="{{ $inputCls }}"></div>
                    <div><label for="c-phone" class="{{ $labelCls }}">Telepon</label><input id="c-phone" name="phone" type="text" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="c-company" class="{{ $labelCls }}">Nama Perusahaan (Opsional)</label><input id="c-company" name="company_name" type="text" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Klien</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="contactModal" title="Tambah Kontak Klien">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="contactModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Klien</button>
            @else
            <form action="{{ route('clients.contacts.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="ct-client" class="{{ $labelCls }}">Klien</label><select id="ct-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ct-name" class="{{ $labelCls }}">Nama Kontak</label><input id="ct-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                    <div><label for="ct-role" class="{{ $labelCls }}">Jabatan</label><input id="ct-role" name="role_title" type="text" class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ct-email" class="{{ $labelCls }}">Email</label><input id="ct-email" name="email" type="email" class="{{ $inputCls }}"></div>
                    <div><label for="ct-phone" class="{{ $labelCls }}">Telepon</label><input id="ct-phone" name="phone" type="text" class="{{ $inputCls }}"></div>
                </div>
                <label class="flex items-center gap-2 text-xs text-[#336699] dark:text-[#fff6ca]"><input type="checkbox" name="is_primary" value="1"> Jadikan kontak utama</label>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Kontak</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="commModal" title="Catat Riwayat Komunikasi">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="commModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Klien</button>
            @else
            <form action="{{ route('clients.communications.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="cm-client" class="{{ $labelCls }}">Klien</label><select id="cm-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="cm-ch" class="{{ $labelCls }}">Kanal</label><select id="cm-ch" name="channel" class="{{ $inputCls }}"><option value="whatsapp">WhatsApp</option><option value="email">Email</option><option value="meeting">Meeting</option><option value="phone">Telepon</option><option value="other">Lainnya</option></select></div>
                    <div><label for="cm-dir" class="{{ $labelCls }}">Arah</label><select id="cm-dir" name="direction" class="{{ $inputCls }}"><option value="outbound">Outbound</option><option value="inbound">Inbound</option><option value="internal">Internal</option></select></div>
                </div>
                <div><label for="cm-subj" class="{{ $labelCls }}">Subjek</label><input id="cm-subj" name="subject" type="text" class="{{ $inputCls }}"></div>
                <div><label for="cm-sum" class="{{ $labelCls }}">Ringkasan</label><textarea id="cm-sum" name="summary" rows="3" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"></textarea></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="cm-at" class="{{ $labelCls }}">Waktu Komunikasi</label><input id="cm-at" name="communicated_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required class="{{ $inputCls }}"></div>
                    <div><label for="cm-fu" class="{{ $labelCls }}">Jadwal Follow-up</label><input id="cm-fu" name="follow_up_at" type="datetime-local" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Komunikasi</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="reqModal" title="Catat Permintaan Layanan">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Direktori Klien</a>.</p>
            @else
            <form action="{{ route('clients.requests.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="sr-client" class="{{ $labelCls }}">Klien</label><select id="sr-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div><label for="sr-title" class="{{ $labelCls }}">Judul Permintaan</label><input id="sr-title" name="request_title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="sr-svc" class="{{ $labelCls }}">Layanan</label><select id="sr-svc" name="service_id" class="{{ $inputCls }}"><option value="">Opsional</option>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div><label for="sr-dl" class="{{ $labelCls }}">Target Deadline</label><input id="sr-dl" name="desired_deadline" type="date" class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="sr-min" class="{{ $labelCls }}">Budget Min (Rp)</label><input id="sr-min" name="budget_min" type="number" min="0" class="{{ $inputCls }}"></div>
                    <div><label for="sr-max" class="{{ $labelCls }}">Budget Max (Rp)</label><input id="sr-max" name="budget_max" type="number" min="0" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Permintaan</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="svcModal" title="Tambah Layanan Baru">
            <form action="{{ route('clients.services.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="sv-name" class="{{ $labelCls }}">Nama Layanan</label><input id="sv-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="sv-desc" class="{{ $labelCls }}">Deskripsi</label><textarea id="sv-desc" name="description" rows="2" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Layanan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="pkgModal" title="Tambah Paket Layanan">
            @if ($services->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada layanan terdaftar. Tambahkan layanan terlebih dahulu melalui tombol + Layanan.</p>
                <button type="button" @click="pkgModal = false; svcModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Layanan</button>
            @else
            <form action="{{ route('clients.packages.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="pk-svc" class="{{ $labelCls }}">Layanan</label><select id="pk-svc" name="service_id" required class="{{ $inputCls }}">@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                <div><label for="pk-name" class="{{ $labelCls }}">Nama Paket</label><input id="pk-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pk-price" class="{{ $labelCls }}">Harga Dasar (Rp)</label><input id="pk-price" name="base_price" type="number" min="0" required class="{{ $inputCls }}"></div>
                    <div><label for="pk-days" class="{{ $labelCls }}">Estimasi Hari</label><input id="pk-days" name="estimated_days" type="number" min="1" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Paket</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="propModal" title="Buat Proposal Baru" subtitle="Mendukung banyak item pekerjaan. Nomor PRP otomatis." maxWidth="max-w-xl">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Direktori Klien</a>.</p>
            @else
            <form action="{{ route('clients.proposals.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="pr-client" class="{{ $labelCls }}">Klien</label><select id="pr-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div><label for="pr-title" class="{{ $labelCls }}">Judul Proposal</label><input id="pr-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pr-issue" class="{{ $labelCls }}">Tgl Terbit</label><input id="pr-issue" name="issued_at" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="pr-valid" class="{{ $labelCls }}">Berlaku Hingga</label><input id="pr-valid" name="valid_until" type="date" class="{{ $inputCls }}"></div>
                </div>

                <div class="space-y-2 border-t border-[#dfd295] pt-3 dark:border-[#4b79a6]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Daftar Item Proposal</span>
                        <button type="button" @click="propItems.push({ description: '', quantity: 1, unit_price: '' })" class="text-xs font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">+ Tambah Baris</button>
                    </div>
                    <template x-for="(item, idx) in propItems" :key="idx">
                        <div class="grid grid-cols-12 items-end gap-2">
                            <div class="col-span-12 sm:col-span-6"><input :name="'items[' + idx + '][description]'" type="text" x-model="item.description" required placeholder="Item pekerjaan" class="{{ $inputCls }}"></div>
                            <div class="col-span-4 sm:col-span-2"><input :name="'items[' + idx + '][quantity]'" type="number" step="0.01" min="0.01" x-model="item.quantity" required placeholder="Qty" class="{{ $inputCls }}"></div>
                            <div class="col-span-6 sm:col-span-3"><input :name="'items[' + idx + '][unit_price]'" type="number" min="0" x-model="item.unit_price" required placeholder="Harga" class="{{ $inputCls }}"></div>
                            <div class="col-span-2 sm:col-span-1"><button type="button" x-show="propItems.length > 1" @click="propItems.splice(idx, 1)" aria-label="Hapus item" class="min-h-[44px] w-full rounded-[4px] border border-[#a62b2b] text-xs font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">×</button></div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pr-disc" class="{{ $labelCls }}">Diskon (Rp)</label><input id="pr-disc" name="discount" type="number" min="0" value="0" class="{{ $inputCls }}"></div>
                    <div class="flex items-end pb-2.5"><label class="flex items-center gap-2 text-xs text-[#336699] dark:text-[#fff6ca]"><input type="checkbox" name="apply_tax" value="1"> Tambahkan PPN 11%</label></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Proposal</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="contractModal" title="Tambah Kontrak Kerja Sama">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Direktori Klien</a>.</p>
            @else
            <form action="{{ route('clients.contracts.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="kt-client" class="{{ $labelCls }}">Klien</label><select id="kt-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div><label for="kt-title" class="{{ $labelCls }}">Judul Kontrak</label><input id="kt-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="kt-val" class="{{ $labelCls }}">Nilai Kontrak (Rp)</label><input id="kt-val" name="contract_value" type="number" min="0" required class="{{ $inputCls }}"></div>
                    <div><label for="kt-st" class="{{ $labelCls }}">Status</label><select id="kt-st" name="status" class="{{ $inputCls }}"><option value="draft">Draf</option><option value="review">Review</option><option value="active">Aktif</option><option value="completed">Selesai</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="kt-start" class="{{ $labelCls }}">Tgl Mulai</label><input id="kt-start" name="start_date" type="date" class="{{ $inputCls }}"></div>
                    <div><label for="kt-end" class="{{ $labelCls }}">Tgl Selesai</label><input id="kt-end" name="end_date" type="date" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Kontrak</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="fbModal" title="Catat Feedback / Komplain Klien">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="fbModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Klien</button>
            @else
            <form action="{{ route('clients.feedback.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="fb-client" class="{{ $labelCls }}">Klien</label><select id="fb-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                    <div><label for="fb-type" class="{{ $labelCls }}">Tipe</label><select id="fb-type" name="feedback_type" class="{{ $inputCls }}"><option value="feedback">Masukan</option><option value="complaint">Komplain</option><option value="testimonial">Testimoni</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="fb-proj" class="{{ $labelCls }}">Proyek (Opsional)</label><select id="fb-proj" name="project_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                    <div><label for="fb-rat" class="{{ $labelCls }}">Rating (1-5)</label><input id="fb-rat" name="rating" type="number" min="1" max="5" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="fb-subj" class="{{ $labelCls }}">Subjek</label><input id="fb-subj" name="subject" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="fb-msg" class="{{ $labelCls }}">Pesan</label><textarea id="fb-msg" name="message" rows="3" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Feedback</button>
            </form>
            @endif
        </x-editorial-modal>
    </div>
@endsection