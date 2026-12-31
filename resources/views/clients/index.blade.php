@extends('layouts.app')

@section('title', 'Layanan Klien & CRM')

@section('content')
    @php
        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]';
    @endphp

    <div x-data="{ clientModal: false, editClientModal: false, editClientUrl: '', editClientName: '', editClientCompany: '', editClientEmail: '', editClientPhone: '', editClientType: 'company', editClientStatus: 'active', detailDrawer: false, detailLoading: false, detailData: null, async openClientDetail(url) { this.detailDrawer = true; this.detailLoading = true; this.detailData = null; try { const r = await fetch(url, { headers: { 'Accept': 'application/json' } }); if (r.ok) this.detailData = await r.json(); } finally { this.detailLoading = false; } }, contactModal: false, commModal: false, reqModal: false, svcModal: false, pkgModal: false, propModal: false, propItems: [{ description: '', quantity: 1, unit_price: '' }], contractModal: false, fbModal: false }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#c6bbaa] pb-5 dark:border-[#33312e]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">Relasi &amp; Penjualan</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Layanan Klien &amp; CRM</h1>
                <p class="mt-1 text-xs text-[#66625b] dark:text-[#b5b0a6]">Kelola data klien, kontak, komunikasi, permintaan layanan, katalog, proposal, kontrak, dan feedback.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($activeTab === 'clients')
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="clientModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Klien</button>
                    @endif
                    <button type="button" @click="contactModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Kontak</button>
                    <button type="button" @click="commModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Komunikasi</button>
                    <button type="button" @click="fbModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Feedback</button>
                @elseif ($activeTab === 'pipeline')
                    <button type="button" @click="reqModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Permintaan</button>
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="propModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Buat Proposal</button>
                        <button type="button" @click="contractModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Kontrak</button>
                    @endif
                @else
                    @if ($canManageCrm ?? true)
                        <button type="button" @click="svcModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Layanan</button>
                        <button type="button" @click="pkgModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Paket</button>
                    @endif
                @endif
            </div>
        </div>

        <div class="mt-6">
            @if ($activeTab === 'clients')
                <form method="GET" action="{{ route('clients.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="clients">
                    <div>
                        <label for="cln-filter-status" class="mb-1 block text-[11px] font-semibold text-[#66625b] uppercase dark:text-[#b5b0a6]">Status</label>
                        <select id="cln-filter-status" name="status" class="min-h-[40px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-xs text-[#171717] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#f2efe8]">
                            <option value="">Semua status</option>
                            @foreach (['prospect', 'active', 'inactive', 'archived'] as $st)
                                <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label for="cln-filter-q" class="mb-1 block text-[11px] font-semibold text-[#66625b] uppercase dark:text-[#b5b0a6]">Cari Klien</label>
                        <input id="cln-filter-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama, perusahaan, kode CLN..." class="min-h-[40px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-xs text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]">
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Terapkan</button>
                </form>

                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($clients->isEmpty())
                        <div class="px-5 py-10 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien sesuai filter.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Tipe</th>
                                        <th class="px-3 py-2.5">Kontak</th>
                                        <th class="px-3 py-2.5">Proyek</th>
                                        <th class="px-3 py-2.5">Status</th>
                                        <th class="px-4 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($clients as $c)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $c->name }}</p>
                                                <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $c->client_code }}{{ $c->company_name ? ' · ' . $c->company_name : '' }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#66625b] uppercase dark:text-[#b5b0a6]">{{ $c->client_type }}</td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $c->email ?: '-' }}{{ $c->phone ? ' · ' . $c->phone : '' }}</td>
                                            <td class="px-3 py-3 text-[#171717] tabular-nums dark:text-[#f2efe8]">{{ $c->projects_count }}</td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $c->status === 'active' ? 'border-[#2d5e40] text-[#2d5e40] dark:border-[#7cc494] dark:text-[#7cc494]' : 'border-[#857a69] text-[#66625b] dark:border-[#8b877e] dark:text-[#b5b0a6]' }}">{{ $c->status }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" @click="openClientDetail('{{ route('clients.show', $c) }}')" class="min-h-[32px] rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold dark:border-[#8b877e]">Detail</button>
                                                    @if ($canManageCrm ?? true)
                                                        <button type="button" @click="editClientUrl = @js(route('clients.update', $c)); editClientName = @js($c->name); editClientCompany = @js($c->company_name ?? ''); editClientEmail = @js($c->email ?? ''); editClientPhone = @js($c->phone ?? ''); editClientType = @js($c->client_type); editClientStatus = @js($c->status); editClientModal = true" class="min-h-[32px] rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold dark:border-[#8b877e]">Ubah</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-[#c6bbaa] px-4 py-3 dark:border-[#33312e]">{{ $clients->links() }}</div>
                    @endif
                </div>
                <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <section id="kontak">
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Kontak PIC Klien</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($contacts->isEmpty())
                        <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada kontak klien tersimpan.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Nama</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Jabatan</th>
                                        <th class="px-3 py-2.5">Email / Telepon</th>
                                        <th class="px-4 py-2.5 text-right">Peran</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($contacts as $ct)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $ct->name }}</td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $ct->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $ct->role_title ?: '-' }}</td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $ct->email ?: '-' }} · {{ $ct->phone ?: '-' }}</td>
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
                        <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Riwayat Komunikasi</h2>
                <div class="space-y-3">
                    @forelse ($communications as $cm)
                        <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-4 text-xs dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $cm->subject ?: ucfirst($cm->channel) }}</span>
                                    <span class="ml-2 text-[#66625b] dark:text-[#b5b0a6]">{{ $cm->client?->name ?? '-' }} · {{ $cm->channel }} ({{ $cm->direction }})</span>
                                </div>
                                <span class="text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $cm->communicated_at?->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">{{ $cm->summary }}</p>
                            @if ($cm->follow_up_at)
                                <p class="mt-2 font-semibold text-[#735e46] tabular-nums dark:text-[#a18c72]">Follow-up: {{ $cm->follow_up_at->format('d M Y, H:i') }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">Belum ada riwayat komunikasi klien.</div>
                    @endforelse
                </div>
                    </section>
                </div>
                <section id="feedback" class="mt-8">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Feedback &amp; Komplain Klien</h2>
                <div class="space-y-3">
                    @forelse ($feedbacks as $fb)
                        <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-4 text-xs dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $fb->feedback_type === 'complaint' ? 'border-[#a63228] text-[#a63228] dark:border-[#f28b82] dark:text-[#f28b82]' : 'border-[#2d5e40] text-[#2d5e40] dark:border-[#7cc494] dark:text-[#7cc494]' }}">{{ $fb->feedback_type }}</span>
                                    <span class="ml-2 font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $fb->subject }}</span>
                                    <p class="mt-1 text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $fb->client?->name ?? '-' }}{{ $fb->project ? ' · ' . $fb->project->name : '' }}{{ $fb->rating ? ' · Rating ' . $fb->rating . '/5' : '' }}</p>
                                </div>
                                <form action="{{ route('clients.feedback.status', $fb) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" aria-label="Status feedback {{ $fb->subject }}" class="min-h-[32px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-[11px] text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                        @foreach (['open', 'in_review', 'resolved', 'closed'] as $st)
                                            <option value="{{ $st }}" @selected($fb->status === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">{{ $fb->message }}</p>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">Belum ada feedback atau komplain klien tercatat.</div>
                    @endforelse
                </div>
                </section>
            @elseif ($activeTab === 'pipeline')
                <section id="permintaan">
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">1. Permintaan Layanan</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($serviceRequests->isEmpty())
                        <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada permintaan layanan baru.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Permintaan</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Estimasi Budget</th>
                                        <th class="px-3 py-2.5">Target</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($serviceRequests as $sr)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $sr->request_title }}</p>
                                                <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $sr->service?->name ?? '-' }}{{ $sr->package ? ' · ' . $sr->package->name : '' }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $sr->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#171717] tabular-nums dark:text-[#f2efe8]">
                                                @if ($sr->budget_min || $sr->budget_max)
                                                    Rp {{ number_format((float) ($sr->budget_min ?? 0), 0, ',', '.') }} - {{ number_format((float) ($sr->budget_max ?? 0), 0, ',', '.') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $sr->desired_deadline?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-4 py-3 text-right">
                                                <form action="{{ route('clients.requests.status', $sr) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" aria-label="Status permintaan {{ $sr->request_title }}" class="min-h-[32px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-[11px] text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                                        @foreach (['new', 'reviewing', 'quoted', 'approved', 'rejected', 'converted'] as $st)
                                                            <option value="{{ $st }}" @selected($sr->status === $st)>{{ ucfirst($st) }}</option>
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
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">2. Proposal Penawaran Harga</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($proposals->isEmpty())
                        <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada proposal penawaran harga.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Proposal</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Terbit</th>
                                        <th class="px-3 py-2.5 text-right">Total</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($proposals as $pr)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $pr->title }}</p>
                                                <p class="text-[11px] text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $pr->proposal_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $pr->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $pr->issued_at?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#171717] tabular-nums dark:text-[#f2efe8]">Rp {{ number_format((float) $pr->total, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('clients.proposals.print', $pr) }}" target="_blank" class="inline-flex min-h-[32px] items-center rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold dark:border-[#8b877e]">Cetak</a>
                                                    <form action="{{ route('clients.proposals.status', $pr) }}" method="POST" class="inline-block">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="status" onchange="this.form.submit()" aria-label="Status proposal {{ $pr->proposal_number }}" class="min-h-[32px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-[11px] text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                                            @foreach (['draft', 'sent', 'accepted', 'rejected', 'expired'] as $st)
                                                                <option value="{{ $st }}" @selected($pr->status === $st)>{{ ucfirst($st) }}</option>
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
                    <h2 class="font-heading mb-3 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">3. Kontrak Kerja Sama</h2>
                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($contracts->isEmpty())
                        <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada kontrak kerja sama tercatat.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Kontrak</th>
                                        <th class="px-3 py-2.5">Klien</th>
                                        <th class="px-3 py-2.5">Periode</th>
                                        <th class="px-3 py-2.5 text-right">Nilai</th>
                                        <th class="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($contracts as $ct)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $ct->title }}</p>
                                                <p class="text-[11px] text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $ct->contract_number }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $ct->client?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $ct->start_date?->format('d M Y') ?? '-' }} - {{ $ct->end_date?->format('d M Y') ?? '-' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#171717] tabular-nums dark:text-[#f2efe8]">Rp {{ number_format((float) $ct->contract_value, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right uppercase">{{ $ct->status }}</td>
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
                        <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-5 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <h2 class="font-heading text-base font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $svc->name }}</h2>
                            <p class="mt-1 text-xs text-[#66625b] dark:text-[#b5b0a6]">{{ $svc->description ?: 'Tanpa deskripsi layanan.' }}</p>
                            <div class="mt-4 divide-y divide-[#c6bbaa] border-t border-[#c6bbaa] text-xs dark:divide-[#33312e] dark:border-[#33312e]">
                                @forelse ($svc->packages as $pkg)
                                    <div class="flex items-center justify-between gap-2 py-2.5">
                                        <div>
                                            <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $pkg->name }}</p>
                                            <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $pkg->estimated_days ? $pkg->estimated_days . ' hari kerja' : 'Durasi fleksibel' }}</p>
                                        </div>
                                        <span class="font-semibold text-[#171717] tabular-nums dark:text-[#f2efe8]">Rp {{ number_format((float) $pkg->base_price, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <p class="py-2.5 text-[#66625b] dark:text-[#b5b0a6]">Belum ada paket untuk layanan ini.</p>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] lg:col-span-2 dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">Belum ada katalog layanan terdaftar.</div>
                    @endforelse
                </div>
            @endif
        </div>

        {{-- Client 360 Detail Slide-Over Drawer --}}
        <div x-show="detailDrawer" x-cloak @click.self="detailDrawer = false" class="fixed inset-0 z-50 flex justify-end bg-[#171717]/65">
            <aside class="h-full w-full max-w-md overflow-y-auto border-l border-[#857a69] bg-[#f2efe8] p-6 shadow-xl dark:border-[#8b877e] dark:bg-[#1f1e1c]" aria-label="Detail 360 klien">
                <div class="mb-4 flex items-center justify-between border-b border-[#c6bbaa] pb-3 dark:border-[#33312e]">
                    <h2 class="font-heading text-base font-semibold text-[#171717] dark:text-[#f2efe8]">Ringkasan Klien</h2>
                    <button type="button" @click="detailDrawer = false" class="min-h-[34px] rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold dark:border-[#8b877e]">Tutup</button>
                </div>
                <div x-show="detailLoading" class="py-10 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Memuat data klien...</div>
                <template x-if="!detailLoading && detailData">
                    <div class="space-y-5 text-xs">
                        <div>
                            <p class="text-[11px] font-semibold text-[#735e46] tabular-nums dark:text-[#a18c72]" x-text="detailData.code"></p>
                            <p class="font-heading text-lg font-medium" x-text="detailData.name"></p>
                            <p class="text-[#66625b] dark:text-[#b5b0a6]" x-text="(detailData.email || '-') + ' · ' + (detailData.phone || '-')"></p>
                        </div>
                        <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#66625b] dark:text-[#b5b0a6]">Proyek Terkait</p>
                            <template x-if="!detailData.projects.length"><p class="text-[#66625b] dark:text-[#b5b0a6]">Belum ada proyek.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(p, i) in detailData.projects" :key="i">
                                    <li class="flex justify-between rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] px-3 py-2 dark:border-[#33312e] dark:bg-[#171717]">
                                        <a :href="p.url" class="font-semibold hover:underline" x-text="p.name"></a>
                                        <span class="tabular-nums" x-text="p.progress + '%'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        @if (auth()->user()?->hasFinanceAccess())
                        <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#66625b] dark:text-[#b5b0a6]">Invoice</p>
                            <template x-if="!detailData.invoices.length"><p class="text-[#66625b] dark:text-[#b5b0a6]">Belum ada invoice.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(inv, i) in detailData.invoices" :key="i">
                                    <li class="flex justify-between"><span class="font-semibold tabular-nums" x-text="inv.number"></span><span class="uppercase" x-text="inv.status"></span></li>
                                </template>
                            </ul>
                        </div>
                        @endif
                        <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#66625b] dark:text-[#b5b0a6]">Kontak</p>
                            <template x-if="!detailData.contacts.length"><p class="text-[#66625b] dark:text-[#b5b0a6]">Belum ada kontak.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(ct, i) in detailData.contacts" :key="i">
                                    <li class="flex justify-between gap-2"><span class="font-semibold" x-text="ct.name + (ct.is_primary ? ' (utama)' : '')"></span><span class="text-[#66625b] dark:text-[#b5b0a6]" x-text="ct.email || ct.phone || '-'"></span></li>
                                </template>
                            </ul>
                        </div>
                        <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#66625b] dark:text-[#b5b0a6]">Feedback &amp; Komplain</p>
                            <template x-if="!detailData.feedbacks.length"><p class="text-[#66625b] dark:text-[#b5b0a6]">Belum ada feedback.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(fb, i) in detailData.feedbacks" :key="i">
                                    <li class="flex justify-between gap-2"><span x-text="fb.subject"></span><span class="uppercase text-[#66625b] dark:text-[#b5b0a6]" x-text="fb.type + ' · ' + fb.status"></span></li>
                                </template>
                            </ul>
                        </div>
                        <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                            <p class="mb-2 text-[10px] font-semibold uppercase text-[#66625b] dark:text-[#b5b0a6]">Komunikasi Terakhir</p>
                            <template x-if="!detailData.communications.length"><p class="text-[#66625b] dark:text-[#b5b0a6]">Belum ada riwayat komunikasi.</p></template>
                            <ul class="space-y-1.5">
                                <template x-for="(cm, i) in detailData.communications" :key="i">
                                    <li class="flex justify-between"><span x-text="cm.subject"></span><span class="text-[#66625b] tabular-nums dark:text-[#b5b0a6]" x-text="cm.date"></span></li>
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
                    <div><label for="ec-status" class="{{ $labelCls }}">Status</label><select id="ec-status" name="status" x-model="editClientStatus" class="{{ $inputCls }}"><option value="prospect">Prospect</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="ec-email" class="{{ $labelCls }}">Email</label><input id="ec-email" name="email" type="email" x-model="editClientEmail" class="{{ $inputCls }}"></div>
                    <div><label for="ec-phone" class="{{ $labelCls }}">Telepon</label><input id="ec-phone" name="phone" type="text" x-model="editClientPhone" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="ec-co" class="{{ $labelCls }}">Perusahaan</label><input id="ec-co" name="company_name" type="text" x-model="editClientCompany" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Perubahan</button>
            </form>
        </x-editorial-modal>
        <x-editorial-modal show="clientModal" title="Tambah Klien Baru" subtitle="Kode CLN dibuat otomatis.">
            <form action="{{ route('clients.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="c-name" class="{{ $labelCls }}">Nama Klien</label><input id="c-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="c-type" class="{{ $labelCls }}">Tipe</label><select id="c-type" name="client_type" class="{{ $inputCls }}"><option value="company">Perusahaan</option><option value="individual">Individu</option><option value="organization">Organisasi</option></select></div>
                    <div><label for="c-status" class="{{ $labelCls }}">Status</label><select id="c-status" name="status" class="{{ $inputCls }}"><option value="prospect">Prospect</option><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="c-email" class="{{ $labelCls }}">Email</label><input id="c-email" name="email" type="email" class="{{ $inputCls }}"></div>
                    <div><label for="c-phone" class="{{ $labelCls }}">Telepon</label><input id="c-phone" name="phone" type="text" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="c-company" class="{{ $labelCls }}">Nama Perusahaan (Opsional)</label><input id="c-company" name="company_name" type="text" class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Klien</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="contactModal" title="Tambah Kontak Klien">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="contactModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Klien</button>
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
                <label class="flex items-center gap-2 text-xs text-[#171717] dark:text-[#f2efe8]"><input type="checkbox" name="is_primary" value="1"> Jadikan kontak utama</label>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Kontak</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="commModal" title="Catat Riwayat Komunikasi">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="commModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Klien</button>
            @else
            <form action="{{ route('clients.communications.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="cm-client" class="{{ $labelCls }}">Klien</label><select id="cm-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="cm-ch" class="{{ $labelCls }}">Kanal</label><select id="cm-ch" name="channel" class="{{ $inputCls }}"><option value="whatsapp">WhatsApp</option><option value="email">Email</option><option value="meeting">Meeting</option><option value="phone">Telepon</option><option value="other">Lainnya</option></select></div>
                    <div><label for="cm-dir" class="{{ $labelCls }}">Arah</label><select id="cm-dir" name="direction" class="{{ $inputCls }}"><option value="outbound">Outbound</option><option value="inbound">Inbound</option><option value="internal">Internal</option></select></div>
                </div>
                <div><label for="cm-subj" class="{{ $labelCls }}">Subjek</label><input id="cm-subj" name="subject" type="text" class="{{ $inputCls }}"></div>
                <div><label for="cm-sum" class="{{ $labelCls }}">Ringkasan</label><textarea id="cm-sum" name="summary" rows="3" required class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]"></textarea></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="cm-at" class="{{ $labelCls }}">Waktu Komunikasi</label><input id="cm-at" name="communicated_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required class="{{ $inputCls }}"></div>
                    <div><label for="cm-fu" class="{{ $labelCls }}">Jadwal Follow-up</label><input id="cm-fu" name="follow_up_at" type="datetime-local" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Komunikasi</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="reqModal" title="Catat Permintaan Layanan">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#735e46] underline dark:text-[#a18c72]">Direktori Klien</a>.</p>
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
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Permintaan</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="svcModal" title="Tambah Layanan Baru">
            <form action="{{ route('clients.services.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="sv-name" class="{{ $labelCls }}">Nama Layanan</label><input id="sv-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="sv-desc" class="{{ $labelCls }}">Deskripsi</label><textarea id="sv-desc" name="description" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Layanan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="pkgModal" title="Tambah Paket Layanan">
            @if ($services->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada layanan terdaftar. Tambahkan layanan terlebih dahulu melalui tombol + Layanan.</p>
                <button type="button" @click="pkgModal = false; svcModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Layanan</button>
            @else
            <form action="{{ route('clients.packages.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="pk-svc" class="{{ $labelCls }}">Layanan</label><select id="pk-svc" name="service_id" required class="{{ $inputCls }}">@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                <div><label for="pk-name" class="{{ $labelCls }}">Nama Paket</label><input id="pk-name" name="name" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pk-price" class="{{ $labelCls }}">Harga Dasar (Rp)</label><input id="pk-price" name="base_price" type="number" min="0" required class="{{ $inputCls }}"></div>
                    <div><label for="pk-days" class="{{ $labelCls }}">Estimasi Hari</label><input id="pk-days" name="estimated_days" type="number" min="1" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Paket</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="propModal" title="Buat Proposal Baru" subtitle="Mendukung banyak item pekerjaan. Nomor PRP otomatis." maxWidth="max-w-xl">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#735e46] underline dark:text-[#a18c72]">Direktori Klien</a>.</p>
            @else
            <form action="{{ route('clients.proposals.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="pr-client" class="{{ $labelCls }}">Klien</label><select id="pr-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div><label for="pr-title" class="{{ $labelCls }}">Judul Proposal</label><input id="pr-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pr-issue" class="{{ $labelCls }}">Tgl Terbit</label><input id="pr-issue" name="issued_at" type="date" value="{{ now()->toDateString() }}" required class="{{ $inputCls }}"></div>
                    <div><label for="pr-valid" class="{{ $labelCls }}">Berlaku Hingga</label><input id="pr-valid" name="valid_until" type="date" class="{{ $inputCls }}"></div>
                </div>

                <div class="space-y-2 border-t border-[#c6bbaa] pt-3 dark:border-[#33312e]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Daftar Item Proposal</span>
                        <button type="button" @click="propItems.push({ description: '', quantity: 1, unit_price: '' })" class="text-xs font-semibold text-[#735e46] hover:underline dark:text-[#a18c72]">+ Tambah Baris</button>
                    </div>
                    <template x-for="(item, idx) in propItems" :key="idx">
                        <div class="grid grid-cols-12 items-end gap-2">
                            <div class="col-span-12 sm:col-span-6"><input :name="'items[' + idx + '][description]'" type="text" x-model="item.description" required placeholder="Item pekerjaan" class="{{ $inputCls }}"></div>
                            <div class="col-span-4 sm:col-span-2"><input :name="'items[' + idx + '][quantity]'" type="number" step="0.01" min="0.01" x-model="item.quantity" required placeholder="Qty" class="{{ $inputCls }}"></div>
                            <div class="col-span-6 sm:col-span-3"><input :name="'items[' + idx + '][unit_price]'" type="number" min="0" x-model="item.unit_price" required placeholder="Harga" class="{{ $inputCls }}"></div>
                            <div class="col-span-2 sm:col-span-1"><button type="button" x-show="propItems.length > 1" @click="propItems.splice(idx, 1)" aria-label="Hapus item" class="min-h-[44px] w-full rounded-[4px] border border-[#a63228] text-xs font-semibold text-[#a63228] dark:border-[#f28b82] dark:text-[#f28b82]">×</button></div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="pr-disc" class="{{ $labelCls }}">Diskon (Rp)</label><input id="pr-disc" name="discount" type="number" min="0" value="0" class="{{ $inputCls }}"></div>
                    <div class="flex items-end pb-2.5"><label class="flex items-center gap-2 text-xs text-[#171717] dark:text-[#f2efe8]"><input type="checkbox" name="apply_tax" value="1"> Tambahkan PPN 11%</label></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Proposal</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="contractModal" title="Tambah Kontrak Kerja Sama">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di <a href="{{ route('clients.index', ['tab' => 'clients']) }}" class="font-semibold text-[#735e46] underline dark:text-[#a18c72]">Direktori Klien</a>.</p>
            @else
            <form action="{{ route('clients.contracts.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label for="kt-client" class="{{ $labelCls }}">Klien</label><select id="kt-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                <div><label for="kt-title" class="{{ $labelCls }}">Judul Kontrak</label><input id="kt-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="kt-val" class="{{ $labelCls }}">Nilai Kontrak (Rp)</label><input id="kt-val" name="contract_value" type="number" min="0" required class="{{ $inputCls }}"></div>
                    <div><label for="kt-st" class="{{ $labelCls }}">Status</label><select id="kt-st" name="status" class="{{ $inputCls }}"><option value="draft">Draft</option><option value="review">Review</option><option value="active">Active</option><option value="completed">Completed</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="kt-start" class="{{ $labelCls }}">Tgl Mulai</label><input id="kt-start" name="start_date" type="date" class="{{ $inputCls }}"></div>
                    <div><label for="kt-end" class="{{ $labelCls }}">Tgl Selesai</label><input id="kt-end" name="end_date" type="date" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Kontrak</button>
            </form>
            @endif
        </x-editorial-modal>

        <x-editorial-modal show="fbModal" title="Catat Feedback / Komplain Klien">
            @if ($allClients->isEmpty())
                <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada klien terdaftar. Tambahkan klien terlebih dahulu di Direktori Klien.</p>
                <button type="button" @click="fbModal = false; clientModal = true" class="mt-4 min-h-[40px] w-full rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Klien</button>
            @else
            <form action="{{ route('clients.feedback.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="fb-client" class="{{ $labelCls }}">Klien</label><select id="fb-client" name="client_id" required class="{{ $inputCls }}">@foreach ($allClients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select></div>
                    <div><label for="fb-type" class="{{ $labelCls }}">Tipe</label><select id="fb-type" name="feedback_type" class="{{ $inputCls }}"><option value="feedback">Feedback</option><option value="complaint">Complaint</option><option value="testimonial">Testimonial</option></select></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="fb-proj" class="{{ $labelCls }}">Proyek (Opsional)</label><select id="fb-proj" name="project_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                    <div><label for="fb-rat" class="{{ $labelCls }}">Rating (1-5)</label><input id="fb-rat" name="rating" type="number" min="1" max="5" class="{{ $inputCls }}"></div>
                </div>
                <div><label for="fb-subj" class="{{ $labelCls }}">Subjek</label><input id="fb-subj" name="subject" type="text" required class="{{ $inputCls }}"></div>
                <div><label for="fb-msg" class="{{ $labelCls }}">Pesan</label><textarea id="fb-msg" name="message" rows="3" required class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Feedback</button>
            </form>
            @endif
        </x-editorial-modal>
    </div>
@endsection