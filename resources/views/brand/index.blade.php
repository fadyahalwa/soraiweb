@extends('layouts.app')

@section('title', 'Brand')

@section('content')
    @php
        $paletteSwatches = [
            ['name' => 'Obsidian', 'hex' => '#171717', 'role' => 'Teks utama, permukaan gelap, tombol utama'],
            ['name' => 'Warm Ivory', 'hex' => '#F2EFE8', 'role' => 'Latar utama dan permukaan terang'],
            ['name' => 'Surface', 'hex' => '#EAE5DC', 'role' => 'Permukaan panel, kartu, dan sidebar'],
            ['name' => 'Muted Sand', 'hex' => '#C6BBAA', 'role' => 'Garis pemisah dekoratif non-interaktif'],
            ['name' => 'Stone Grey', 'hex' => '#8B877E', 'role' => 'Border interaktif di permukaan Obsidian'],
            ['name' => 'Muted Bronze', 'hex' => '#A18C72', 'role' => 'Aksen editorial di permukaan Obsidian'],
        ];
    @endphp

    <div x-data="{ assetModal: false, editAssetModal: false, editAssetUrl: '', editAssetName: '', editAssetType: 'template', editAssetVersion: '1.0', editAssetValue: '', copiedHex: '' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#c6bbaa] pb-5 dark:border-[#33312e]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">Identitas Visual</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Brand</h1>
                <p class="mt-1 text-xs text-[#66625b] dark:text-[#b5b0a6]">Identitas perusahaan, variasi logo, palet warna, tipografi, panduan brand, dan template.</p>
            </div>
            @if ($canManage)
                <button
                    type="button"
                    @click="assetModal = true"
                    class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717] dark:hover:bg-[#eae5dc]"
                >
                    + Tambah Aset Brand
                </button>
            @endif
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#c6bbaa] pb-3 dark:border-[#33312e]" aria-label="Tab Brand">
            @foreach ([
                'identity' => 'Identitas',
                'logo' => 'Logo',
                'colors' => 'Palet Warna',
                'typography' => 'Tipografi',
                'guidelines' => 'Panduan Brand',
                'templates' => 'Template & Aset',
            ] as $btKey => $btLabel)
                <a
                    href="{{ route('brand.index', ['tab' => $btKey]) }}"
                    @if ($activeTab === $btKey) aria-current="page" @endif
                    class="inline-flex min-h-[38px] items-center rounded-[4px] border px-3.5 text-xs font-semibold transition-colors {{ $activeTab === $btKey
                        ? 'border-[#171717] bg-[#171717] text-[#f2efe8] dark:border-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]'
                        : 'border-[#857a69] bg-transparent text-[#171717] hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]' }}"
                >
                    {{ $btLabel }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6">
            @if ($activeTab === 'identity')
                <div class="max-w-3xl rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    <div class="flex items-center gap-4 border-b border-[#c6bbaa] pb-5 dark:border-[#33312e]">
                        <div class="font-heading grid h-12 w-12 shrink-0 place-items-center rounded-[4px] border border-[#171717] bg-[#171717] text-base font-semibold text-[#f2efe8] dark:border-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">
                            SW
                        </div>
                        <div>
                            <h2 class="font-heading text-xl font-medium text-[#171717] dark:text-[#f2efe8]">{{ $profile?->brand_name ?: 'SORAIWEB' }}</h2>
                            <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">{{ $profile?->legal_name ?: 'Belum dikonfigurasi di Pengaturan' }}</p>
                        </div>
                    </div>
                    <dl class="mt-5 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="text-[#66625b] dark:text-[#b5b0a6]">Tagline</dt>
                            <dd class="mt-0.5 font-medium text-[#171717] dark:text-[#f2efe8]">{{ $profile?->tagline ?: 'Designed with Purpose. Built with Precision.' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#66625b] dark:text-[#b5b0a6]">Email Resmi</dt>
                            <dd class="mt-0.5 font-medium text-[#171717] dark:text-[#f2efe8]">{{ $profile?->email ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#66625b] dark:text-[#b5b0a6]">Telepon</dt>
                            <dd class="mt-0.5 font-medium text-[#171717] tabular-nums dark:text-[#f2efe8]">{{ $profile?->phone ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#66625b] dark:text-[#b5b0a6]">Website</dt>
                            <dd class="mt-0.5 font-medium text-[#171717] dark:text-[#f2efe8]">{{ $profile?->website ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#66625b] dark:text-[#b5b0a6]">NPWP</dt>
                            <dd class="mt-0.5 font-medium text-[#171717] tabular-nums dark:text-[#f2efe8]">{{ $profile?->tax_number ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            @elseif ($activeTab === 'logo')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex h-40 items-center justify-center border-b border-[#c6bbaa] bg-[#f2efe8] dark:border-[#33312e]">
                            <div class="flex items-center gap-3">
                                <span class="font-heading grid h-9 w-9 place-items-center rounded-[2px] bg-[#171717] text-sm font-semibold text-[#f2efe8]">SW</span>
                                <span class="font-heading text-xl font-semibold tracking-[0.06em] text-[#171717]">SORAIWEB</span>
                            </div>
                        </div>
                        <div class="p-4 text-xs">
                            <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">Logo Utama (Warm Ivory)</p>
                            <p class="mt-0.5 text-[#66625b] dark:text-[#b5b0a6]">Untuk permukaan terang #F2EFE8 dan #EAE5DC.</p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex h-40 items-center justify-center border-b border-[#c6bbaa] bg-[#171717] dark:border-[#33312e]">
                            <div class="flex items-center gap-3">
                                <span class="font-heading grid h-9 w-9 place-items-center rounded-[2px] bg-[#f2efe8] text-sm font-semibold text-[#171717]">SW</span>
                                <span class="font-heading text-xl font-semibold tracking-[0.06em] text-[#f2efe8]">SORAIWEB</span>
                            </div>
                        </div>
                        <div class="p-4 text-xs">
                            <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">Variasi Invers (Obsidian)</p>
                            <p class="mt-0.5 text-[#66625b] dark:text-[#b5b0a6]">Untuk permukaan gelap #171717.</p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex h-40 items-center justify-center border-b border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#22211e]">
                            <span class="font-heading grid h-16 w-16 place-items-center rounded-[4px] border-2 border-[#171717] bg-[#171717] text-2xl font-semibold text-[#f2efe8]">SW</span>
                        </div>
                        <div class="p-4 text-xs">
                            <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">Monogram SW</p>
                            <p class="mt-0.5 text-[#66625b] dark:text-[#b5b0a6]">Favicon, avatar aplikasi, dan cap dokumen.</p>
                        </div>
                    </div>
                </div>

                @php $logoAssets = $assets->where('asset_type', 'logo'); @endphp
                @if ($logoAssets->isNotEmpty())
                    <div class="mt-6 overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="border-b border-[#c6bbaa] px-4 py-3 text-xs font-semibold text-[#171717] dark:border-[#33312e] dark:text-[#f2efe8]">Arsip File Logo</div>
                        <div class="divide-y divide-[#c6bbaa] text-xs dark:divide-[#33312e]">
                            @foreach ($logoAssets as $item)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                    <div>
                                        <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $item->name }}</p>
                                        <p class="text-[#66625b] dark:text-[#b5b0a6]">{{ $item->value_text ?: '-' }} · v{{ $item->version }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($item->file_path)
                                            <a href="{{ route('brand.assets.download', $item) }}" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]">Unduh</a>
                                        @endif
                                        @if ($canManage)
                                            <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $item)); editAssetName = @js($item->name); editAssetType = @js($item->asset_type); editAssetVersion = @js($item->version ?? '1.0'); editAssetValue = @js($item->value_text ?? ''); editAssetModal = true" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]">Ubah</button>
                                            <form action="{{ route('brand.assets.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus file logo ini?');" class="inline-block">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a63228] px-3 text-xs font-semibold text-[#a63228] hover:bg-[#a63228] hover:text-[#f2efe8] dark:border-[#f28b82] dark:text-[#f28b82]">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @elseif ($activeTab === 'colors')
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($paletteSwatches as $swatch)
                        <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <div class="h-24 border-b border-[#c6bbaa] dark:border-[#33312e]" style="background-color: {{ $swatch['hex'] }};"></div>
                            <div class="flex items-start justify-between gap-3 p-4 text-xs">
                                <div>
                                    <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $swatch['name'] }}</p>
                                    <p class="mt-0.5 font-semibold text-[#735e46] tabular-nums dark:text-[#a18c72]">{{ $swatch['hex'] }}</p>
                                    <p class="mt-1 text-[#66625b] dark:text-[#b5b0a6]">{{ $swatch['role'] }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="navigator.clipboard?.writeText('{{ $swatch['hex'] }}'); copiedHex = '{{ $swatch['hex'] }}'; setTimeout(() => copiedHex = '', 1800)"
                                    class="min-h-[36px] shrink-0 rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]"
                                >
                                    <span x-text="copiedHex === '{{ $swatch['hex'] }}' ? 'Disalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif ($activeTab === 'typography')
                <div class="space-y-4">
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex items-center justify-between border-b border-[#c6bbaa] pb-3 text-xs dark:border-[#33312e]">
                            <span class="font-heading font-semibold text-[#171717] dark:text-[#f2efe8]">General Sans (Primary)</span>
                            <span class="text-[#66625b] dark:text-[#b5b0a6]">500 / 600</span>
                        </div>
                        <p class="font-heading mt-4 text-3xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Designed with Purpose. Built with Precision.</p>
                        <p class="mt-2 text-xs text-[#66625b] dark:text-[#b5b0a6]">Digunakan untuk heading utama, navigasi, dan angka ringkasan.</p>
                    </div>

                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex items-center justify-between border-b border-[#c6bbaa] pb-3 text-xs dark:border-[#33312e]">
                            <span class="font-heading font-semibold text-[#171717] dark:text-[#f2efe8]">Instrument Serif (Editorial Accent)</span>
                            <span class="text-[#66625b] dark:text-[#b5b0a6]">400 / Italic</span>
                        </div>
                        <p class="font-editorial mt-4 text-4xl italic text-[#171717] dark:text-[#a18c72]">Contemporary Premium Editorial, 29 Des 2026</p>
                        <p class="mt-2 text-xs text-[#66625b] dark:text-[#b5b0a6]">Digunakan terbatas untuk aksen editorial, tanggal penting, dan kutipan.</p>
                    </div>

                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex items-center justify-between border-b border-[#c6bbaa] pb-3 text-xs dark:border-[#33312e]">
                            <span class="font-heading font-semibold text-[#171717] dark:text-[#f2efe8]">Manrope (Functional Body)</span>
                            <span class="text-[#66625b] dark:text-[#b5b0a6]">400 / 500 / 600</span>
                        </div>
                        <p class="mt-4 text-base text-[#171717] tabular-nums dark:text-[#f2efe8]">Aa Bb Cc 0123456789 · Rp 128.000.000</p>
                        <p class="mt-2 text-xs text-[#66625b] dark:text-[#b5b0a6]">Digunakan untuk teks isi, formulir, tabel, dan label fungsional dengan tabular-nums.</p>
                    </div>
                </div>
            @elseif ($activeTab === 'guidelines')
                @php $guidelines = $assets->where('asset_type', 'guideline'); @endphp
                <div class="space-y-3">
                    @forelse ($guidelines as $g)
                        <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-5 text-xs dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-heading text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $g->name }}</h3>
                                <span class="text-[#66625b] dark:text-[#b5b0a6]">v{{ $g->version }}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">{{ $g->value_text ?: 'Tidak ada ringkasan teks.' }}</p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @if ($g->file_path)
                                    <a href="{{ route('brand.assets.download', $g) }}" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-3 font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]">Unduh Panduan</a>
                                @endif
                                @if ($canManage)
                                    <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $g)); editAssetName = @js($g->name); editAssetType = @js($g->asset_type); editAssetVersion = @js($g->version ?? '1.0'); editAssetValue = @js($g->value_text ?? ''); editAssetModal = true" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-3 font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]">Ubah</button>
                                    <form action="{{ route('brand.assets.destroy', $g) }}" method="POST" onsubmit="return confirm('Hapus panduan brand ini?');" class="inline-block">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a63228] px-3 font-semibold text-[#a63228] hover:bg-[#a63228] hover:text-[#f2efe8] dark:border-[#f28b82] dark:text-[#f28b82]">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">
                            Belum ada dokumen brand guideline tersimpan. Tambahkan melalui tombol "+ Tambah Aset Brand".
                        </div>
                    @endforelse
                </div>
            @else
                @php $templateAssets = $assets->whereIn('asset_type', ['template', 'graphic', 'other']); @endphp
                <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @if ($templateAssets->isEmpty())
                        <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">
                            Belum ada template atau aset visual lainnya tersimpan.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                    <tr>
                                        <th class="px-4 py-2.5">Nama Aset</th>
                                        <th class="px-3 py-2.5">Tipe</th>
                                        <th class="px-3 py-2.5">Deskripsi</th>
                                        <th class="px-3 py-2.5">Versi</th>
                                        <th class="px-4 py-2.5 text-right">File</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                    @foreach ($templateAssets as $asset)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $asset->name }}</td>
                                            <td class="px-3 py-3 text-[#66625b] uppercase dark:text-[#b5b0a6]">{{ $asset->asset_type }}</td>
                                            <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $asset->value_text ?: '-' }}</td>
                                            <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">v{{ $asset->version }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-2">
                                                    @if ($asset->file_path)
                                                        <a href="{{ route('brand.assets.download', $asset) }}" class="font-semibold text-[#735e46] hover:underline dark:text-[#a18c72]">Unduh</a>
                                                    @endif
                                                    @if ($canManage)
                                                        <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $asset)); editAssetName = @js($asset->name); editAssetType = @js($asset->asset_type); editAssetVersion = @js($asset->version ?? '1.0'); editAssetValue = @js($asset->value_text ?? ''); editAssetModal = true" class="font-semibold text-[#171717] hover:underline dark:text-[#f2efe8]">Ubah</button>
                                                        <form action="{{ route('brand.assets.destroy', $asset) }}" method="POST" onsubmit="return confirm('Hapus aset brand ini?');" class="inline-block">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="font-semibold text-[#a63228] hover:underline dark:text-[#f28b82]">Hapus</button>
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
            <x-editorial-modal show="editAssetModal" title="Ubah Aset Brand">
                <form :action="editAssetUrl" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div><label for="eba-name" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Aset</label><input id="eba-name" name="name" type="text" x-model="editAssetName" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="eba-type" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Jenis Aset</label><select id="eba-type" name="asset_type" x-model="editAssetType" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"><option value="logo">Logo</option><option value="color_palette">Palet Warna</option><option value="typography">Tipografi</option><option value="guideline">Brand Guideline</option><option value="template">Template</option><option value="graphic">Grafis</option><option value="other">Lainnya</option></select></div>
                        <div><label for="eba-ver" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Versi</label><input id="eba-ver" name="version" type="text" x-model="editAssetVersion" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></div>
                    </div>
                    <div><label for="eba-val" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Keterangan</label><textarea id="eba-val" name="value_text" rows="2" x-model="editAssetValue" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Perubahan</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="assetModal" title="Tambah Aset Brand" subtitle="Menyimpan metadata dan lampiran opsional ke tabel brand_assets.">
                <form action="{{ route('brand.assets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="brand-name" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Aset</label>
                        <input id="brand-name" name="name" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="brand-type" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Jenis Aset</label>
                            <select id="brand-type" name="asset_type" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                <option value="logo">Logo</option>
                                <option value="color_palette">Palet Warna</option>
                                <option value="typography">Tipografi</option>
                                <option value="guideline">Brand Guideline</option>
                                <option value="template">Template</option>
                                <option value="graphic">Grafis</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="brand-version" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Versi</label>
                            <input id="brand-version" name="version" type="text" value="1.0" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                    </div>
                    <div>
                        <label for="brand-value" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Keterangan / Nilai</label>
                        <textarea id="brand-value" name="value_text" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]"></textarea>
                    </div>
                    <div>
                        <label for="brand-file" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">File Lampiran (Opsional)</label>
                        <input id="brand-file" name="file" type="file" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 py-2 text-xs text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Aset</button>
                </form>
            </x-editorial-modal>
        @endif
    </div>
@endsection
