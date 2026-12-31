@extends('layouts.app')

@section('title', 'Wiki Legal')

@section('content')
    <div x-data="{ uploadModal: false, catModal: false }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Arsip Legal &amp; SOP</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Wiki Legal</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Dokumen perusahaan, perjanjian founder, kontrak klien, NDA, dan kebijakan privasi.</p>
            </div>
            @if ($canManage)
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="catModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] bg-transparent px-4 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]">
                        + Kategori
                    </button>
                    <button type="button" @click="uploadModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">
                        + Unggah Dokumen
                    </button>
                </div>
            @endif
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]" aria-label="Tab Wiki Legal">
            @foreach (['all' => 'Semua Dokumen', 'categories' => 'Kategori'] as $dtKey => $dtLabel)
                <a
                    href="{{ route('documents.index', ['tab' => $dtKey]) }}"
                    @if ($activeTab === $dtKey) aria-current="page" @endif
                    class="inline-flex min-h-[38px] items-center rounded-[4px] border px-3.5 text-xs font-semibold transition-colors {{ $activeTab === $dtKey
                        ? 'border-[#336699] bg-[#336699] text-[#fff6ca] dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                        : 'border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]' }}"
                >
                    {{ $dtLabel }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6">
            @if ($activeTab === 'categories')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($categories as $cat)
                        <a
                            href="{{ route('documents.index', ['category_id' => $cat->id]) }}"
                            class="sorai-neu-card block rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 hover:border-[#336699] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:hover:border-[#fff6ca]"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $cat->name }}</h2>
                                <span class="text-xs text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $cat->documents_count }} dok</span>
                            </div>
                            <p class="mt-1.5 text-xs leading-relaxed text-[#466482] dark:text-[#d6e4f2]">{{ $cat->description ?: 'Tanpa deskripsi kategori.' }}</p>
                        </a>
                    @empty
                        <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada kategori dokumen.</p>
                    @endforelse
                </div>
            @else
                <form method="GET" action="{{ route('documents.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-auto">
                        <label for="doc-filter-cat" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Kategori</label>
                        <select id="doc-filter-cat" name="category_id" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] sm:w-auto dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]">
                            <option value="0">Semua kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full min-w-0 sm:min-w-[200px] sm:flex-1">
                        <label for="doc-filter-q" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Cari</label>
                        <input id="doc-filter-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Judul atau nomor dokumen..." class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                    </div>
                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terapkan</button>
                </form>

                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($documents->isEmpty())
                        <div class="px-5 py-10 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">
                            Belum ada dokumen yang sesuai filter atau tingkat akses Anda.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Dokumen</th>
                                        <th class="px-3 py-2.5">Kategori</th>
                                        <th class="px-3 py-2.5">Versi</th>
                                        <th class="px-3 py-2.5">Tgl Terbit</th>
                                        <th class="px-3 py-2.5">Akses</th>
                                        <th class="px-4 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($documents as $doc)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $doc->title }}</p>
                                                <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $doc->document_number ?: 'Tanpa nomor' }} · {{ \App\Support\UiLabel::text($doc->related_type) }}</p>
                                            </td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $doc->category?->name ?? '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">v{{ $doc->version }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $doc->issue_date ? \Carbon\Carbon::parse($doc->issue_date)->format('d M Y') : '-' }}</td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-[2px] border border-[#617c96] px-1.5 py-0.5 text-[10px] font-semibold uppercase text-[#466482] dark:border-[#9ec2e6] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($doc->access_level) }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a href="{{ route('documents.download', $doc) }}" class="inline-flex min-h-[34px] items-center px-1.5 font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Unduh</a>
                                                    @if ($canManage)
                                                        <form action="{{ route('documents.destroy', $doc) }}" method="POST" onsubmit="return confirm('Hapus dokumen ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="inline-flex min-h-[34px] items-center px-1.5 font-semibold text-[#a62b2b] hover:underline dark:text-[#ffe0e0]">Hapus</button>
                                                        </form>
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
            @endif
        </div>

        @if ($canManage)
            <x-editorial-modal show="uploadModal" title="Unggah Dokumen Legal" subtitle="Format didukung: PDF, JPG, PNG, DOC, DOCX (maks 10 MB).">
                <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="doc-title" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Judul Dokumen</label>
                        <input id="doc-title" name="title" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="doc-cat" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kategori</label>
                            <select id="doc-cat" name="category_id" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="doc-num" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">No. Dokumen</label>
                            <input id="doc-num" name="document_number" type="text" placeholder="DOC/2026/001" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="doc-access" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tingkat Akses</label>
                            <select id="doc-access" name="access_level" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                <option value="all">Semua Tim</option>
                                <option value="management">Manajemen</option>
                                <option value="founder_only">Khusus Founder</option>
                            </select>
                        </div>
                        <div>
                            <label for="doc-rel" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Terkait Dengan</label>
                            <select id="doc-rel" name="related_type" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                <option value="company">Perusahaan</option>
                                <option value="founder">Founder</option>
                                <option value="client">Klien</option>
                                <option value="project">Proyek</option>
                                <option value="employee">Karyawan</option>
                                <option value="finance">Keuangan</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="doc-issue" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tanggal Terbit</label>
                            <input id="doc-issue" name="issue_date" type="date" value="{{ now()->toDateString() }}" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="doc-expiry" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kedaluwarsa (Opsional)</label>
                            <input id="doc-expiry" name="expiry_date" type="date" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <div>
                        <label for="doc-file" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Pilih File</label>
                        <input id="doc-file" name="file" type="file" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 py-2 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Unggah Dokumen</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="catModal" title="Tambah Kategori Dokumen" subtitle="Kelompokkan arsip legal agar mudah ditemukan.">
                <form action="{{ route('documents.categories.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="dc-name" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Kategori</label>
                        <input id="dc-name" name="name" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div>
                        <label for="dc-desc" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Deskripsi</label>
                        <input id="dc-desc" name="description" type="text" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Kategori</button>
                </form>
            </x-editorial-modal>
        @endif
    </div>
@endsection
