@extends('layouts.app')

@section('title', 'Brand')

@section('content')
    @php
        $brandName = $profile?->brand_name ?: 'SORAIWEB';
        $paletteSwatches = [
            ['name' => 'Baltic Blue', 'hex' => '#336699', 'role' => 'Teks utama, permukaan gelap, tombol utama'],
            ['name' => 'Lemon Chiffon', 'hex' => '#FFF6CA', 'role' => 'Latar utama dan permukaan terang'],
            ['name' => 'Chiffon Surface', 'hex' => '#F5E9B2', 'role' => 'Permukaan panel, kartu, dan sidebar'],
            ['name' => 'Sand Chiffon', 'hex' => '#DFD295', 'role' => 'Garis pemisah dekoratif non-interaktif'],
            ['name' => 'Sky Baltic', 'hex' => '#9EC2E6', 'role' => 'Border interaktif di permukaan Baltic Blue'],
            ['name' => 'Warm Lemon', 'hex' => '#FFE885', 'role' => 'Aksen editorial di permukaan Baltic Blue'],
        ];
    @endphp

    <div x-data="{ assetModal: false, editAssetModal: false, editAssetUrl: '', editAssetName: '', editAssetType: 'template', editAssetVersion: '1.0', editAssetValue: '', copiedHex: '' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Identitas Visual</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Brand</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Identitas perusahaan, variasi logo, palet warna, tipografi, panduan brand, dan template.</p>
            </div>
            @if ($canManage)
                <button
                    type="button"
                    @click="assetModal = true"
                    class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699] dark:hover:bg-[#f5e9b2]"
                >
                    + Tambah Aset Brand
                </button>
            @endif
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]" aria-label="Tab Brand">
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
                        ? 'border-[#336699] bg-[#336699] text-[#fff6ca] dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                        : 'border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]' }}"
                >
                    {{ $btLabel }}
                </a>
            @endforeach
        </nav>

        <div class="mt-6">
            @if ($activeTab === 'identity')
                <div class="max-w-3xl rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="flex items-center gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
                        <div class="grid h-12 w-16 shrink-0 place-items-center rounded-[4px] border border-[#617c96] bg-[#fff6ca] dark:border-[#9ec2e6] dark:bg-[#336699]">
                            <x-brand-mark class="h-6 w-12 text-[#336699] dark:text-[#fff6ca]" />
                        </div>
                        <div>
                            <h2 class="font-heading text-xl font-medium text-[#336699] dark:text-[#fff6ca]">{{ $brandName }}</h2>
                            <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">{{ $profile?->legal_name ?: 'Belum dikonfigurasi di Pengaturan' }}</p>
                        </div>
                    </div>
                    <dl class="mt-5 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="text-[#466482] dark:text-[#d6e4f2]">Tagline</dt>
                            <dd class="mt-0.5 font-medium text-[#336699] dark:text-[#fff6ca]">{{ $profile?->tagline ?: 'Designed with Purpose. Built with Precision.' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#466482] dark:text-[#d6e4f2]">Email Resmi</dt>
                            <dd class="mt-0.5 font-medium text-[#336699] dark:text-[#fff6ca]">{{ $profile?->email ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#466482] dark:text-[#d6e4f2]">Telepon</dt>
                            <dd class="mt-0.5 font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $profile?->phone ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#466482] dark:text-[#d6e4f2]">Website</dt>
                            <dd class="mt-0.5 font-medium text-[#336699] dark:text-[#fff6ca]">{{ $profile?->website ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#466482] dark:text-[#d6e4f2]">NPWP</dt>
                            <dd class="mt-0.5 font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $profile?->tax_number ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            @elseif ($activeTab === 'logo')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="flex flex-col overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex h-44 items-center justify-center border-b border-[#dfd295] bg-[#fffdf5] p-5 dark:border-[#4b79a6]">
                            <img src="{{ asset('brand-assets/soraiweb-logo-trimmed.png') }}" alt="Logo Resmi {{ $brandName }}" class="max-h-28 w-auto object-contain">
                        </div>
                        <div class="flex flex-1 flex-col justify-between gap-3 p-4 text-xs">
                            <div>
                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">Logo Resmi (PNG Transparan)</p>
                                <p class="mt-0.5 text-[#466482] dark:text-[#d6e4f2]">File master Sky Arch, Horizon & Crescent Moon dengan wordmark soraiweb.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ asset('brand-assets/soraiweb-logo-official.png') }}" download="soraiweb-logo-official.png" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">PNG Resmi</a>
                                <a href="{{ asset('brand-assets/soraiweb-logo-official.jpg') }}" download="soraiweb-logo-official.jpg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">JPG Resmi</a>
                                <a href="{{ asset('brand-assets/soraiweb-lockup-light.svg') }}" download="soraiweb-lockup-light.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Lockup Light SVG</a>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex h-44 items-center justify-center border-b border-[#dfd295] bg-[#336699] p-5 dark:border-[#4b79a6]">
                            <div class="flex flex-col items-center gap-1.5">
                                <x-brand-mark class="h-10 w-20 text-[#fff6ca]" crescent-class="fill-[#f6e3a9]" />
                                <span class="font-heading text-2xl leading-none font-semibold tracking-[-0.02em] text-[#fff6ca] lowercase">{{ strtolower($brandName) }}</span>
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col justify-between gap-3 p-4 text-xs">
                            <div>
                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">Variasi Invers (Baltic Blue)</p>
                                <p class="mt-0.5 text-[#466482] dark:text-[#d6e4f2]">Stacked lockup vektor untuk permukaan gelap #336699.</p>
                            </div>
                            <a href="{{ asset('brand-assets/soraiweb-lockup-dark.svg') }}" download="soraiweb-lockup-dark.svg" class="inline-flex min-h-[36px] w-fit items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Unduh SVG</a>
                        </div>
                    </div>

                    <div class="flex flex-col overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex h-44 items-end justify-center gap-5 border-b border-[#dfd295] bg-[#fff6ca] pb-9 dark:border-[#4b79a6] dark:bg-[#244b73]">
                            <div class="flex flex-col items-center gap-1.5">
                                <x-brand-mark class="h-8 w-16 text-[#336699] dark:text-[#fff6ca]" />
                                <span class="text-[10px] font-medium text-[#466482] tabular-nums dark:text-[#d6e4f2]">64px</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5">
                                <x-brand-mark class="h-5 w-10 text-[#336699] dark:text-[#fff6ca]" />
                                <span class="text-[10px] font-medium text-[#466482] tabular-nums dark:text-[#d6e4f2]">40px</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5">
                                <x-brand-mark class="h-3 w-6 text-[#336699] dark:text-[#fff6ca]" />
                                <span class="text-[10px] font-medium text-[#466482] tabular-nums dark:text-[#d6e4f2]">24px</span>
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col justify-between gap-3 p-4 text-xs">
                            <div>
                                <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">Mark Tunggal (Sky Arch & Crescent)</p>
                                <p class="mt-0.5 text-[#466482] dark:text-[#d6e4f2]">Uji skala optik untuk favicon, avatar, dan cap dokumen.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ asset('brand-assets/soraiweb-mark-obsidian.svg') }}" download="soraiweb-mark-obsidian.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Baltic Blue SVG</a>
                                <a href="{{ asset('brand-assets/soraiweb-mark-ivory.svg') }}" download="soraiweb-mark-ivory.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Lemon Chiffon SVG</a>
                                <a href="{{ asset('brand-assets/soraiweb-mark-bronze.svg') }}" download="soraiweb-mark-bronze.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Warm Lemon SVG</a>
                                <a href="{{ asset('favicon.svg') }}" download="favicon.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Favicon SVG</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 text-xs md:grid-cols-12 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="md:col-span-7">
                        <h3 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Konstruksi Grid, Clear Space & Pola Turunan</h3>
                        <p class="mt-1.5 leading-relaxed text-[#466482] dark:text-[#d6e4f2]">
                            Simbol resmi Sky Arch, Horizon & Crescent Moon dibangun pada grid 64x32 unit (rasio 2:1) dengan lengkung langit meruncing, garis cakrawala lentikular, dan bulan sabit aksen.
                        </p>
                        <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-[2px] border border-[#dfd295] bg-[#fff6ca] p-2.5 dark:border-[#4b79a6] dark:bg-[#336699]">
                                <dt class="text-[10px] font-semibold tracking-[0.04em] text-[#466482] uppercase dark:text-[#d6e4f2]">Grid Master</dt>
                                <dd class="mt-0.5 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">64 x 32 unit</dd>
                            </div>
                            <div class="rounded-[2px] border border-[#dfd295] bg-[#fff6ca] p-2.5 dark:border-[#4b79a6] dark:bg-[#336699]">
                                <dt class="text-[10px] font-semibold tracking-[0.04em] text-[#466482] uppercase dark:text-[#d6e4f2]">Sky Arch</dt>
                                <dd class="mt-0.5 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Meruncing</dd>
                            </div>
                            <div class="rounded-[2px] border border-[#dfd295] bg-[#fff6ca] p-2.5 dark:border-[#4b79a6] dark:bg-[#336699]">
                                <dt class="text-[10px] font-semibold tracking-[0.04em] text-[#466482] uppercase dark:text-[#d6e4f2]">Horizon</dt>
                                <dd class="mt-0.5 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">Lentikular</dd>
                            </div>
                            <div class="rounded-[2px] border border-[#dfd295] bg-[#fff6ca] p-2.5 dark:border-[#4b79a6] dark:bg-[#336699]">
                                <dt class="text-[10px] font-semibold tracking-[0.04em] text-[#466482] uppercase dark:text-[#d6e4f2]">Clear Space</dt>
                                <dd class="mt-0.5 font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">1x tinggi sabit</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="flex flex-col justify-between gap-3 md:col-span-5">
                        <div class="h-24 w-full rounded-[2px] border border-[#dfd295] bg-[#fff6ca] dark:border-[#4b79a6]" style="background-image: url('{{ asset('brand-assets/soraiweb-pattern-grid.svg') }}'); background-size: 96px 64px;" aria-label="Pratinjau pola Sky Arch dan Horizon turunan logo"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[#466482] dark:text-[#d6e4f2]">Pola berulang Sky Arch & Horizon (opasitas rendah).</span>
                            <a href="{{ asset('brand-assets/soraiweb-pattern-grid.svg') }}" download="soraiweb-pattern-grid.svg" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Unduh Pola SVG</a>
                        </div>
                    </div>
                </div>

                @php $logoAssets = $assets->where('asset_type', 'logo'); @endphp
                @if ($logoAssets->isNotEmpty())
                    <div class="mt-6 overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="border-b border-[#dfd295] px-4 py-3 text-xs font-semibold text-[#336699] dark:border-[#4b79a6] dark:text-[#fff6ca]">Arsip File Logo</div>
                        <div class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                            @foreach ($logoAssets as $item)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                    <div>
                                        <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $item->name }}</p>
                                        <p class="text-[#466482] dark:text-[#d6e4f2]">{{ $item->value_text ?: '-' }} · v{{ $item->version }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($item->file_path)
                                            <a href="{{ route('brand.assets.download', $item) }}" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Unduh</a>
                                        @endif
                                        @if ($canManage)
                                            <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $item)); editAssetName = @js($item->name); editAssetType = @js($item->asset_type); editAssetVersion = @js($item->version ?? '1.0'); editAssetValue = @js($item->value_text ?? ''); editAssetModal = true" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Ubah</button>
                                            <form action="{{ route('brand.assets.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus file logo ini?');" class="inline-block">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a62b2b] px-3 text-xs font-semibold text-[#a62b2b] hover:bg-[#a62b2b] hover:text-[#fff6ca] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Hapus</button>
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
                        <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="h-24 border-b border-[#dfd295] dark:border-[#4b79a6]" style="background-color: {{ $swatch['hex'] }};"></div>
                            <div class="flex items-start justify-between gap-3 p-4 text-xs">
                                <div>
                                    <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $swatch['name'] }}</p>
                                    <p class="mt-0.5 font-semibold text-[#204b75] tabular-nums dark:text-[#ffe885]">{{ $swatch['hex'] }}</p>
                                    <p class="mt-1 text-[#466482] dark:text-[#d6e4f2]">{{ $swatch['role'] }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="navigator.clipboard?.writeText('{{ $swatch['hex'] }}'); copiedHex = '{{ $swatch['hex'] }}'; setTimeout(() => copiedHex = '', 1800)"
                                    class="min-h-[36px] shrink-0 rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]"
                                >
                                    <span x-text="copiedHex === '{{ $swatch['hex'] }}' ? 'Disalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif ($activeTab === 'typography')
                <div class="space-y-4">
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex items-center justify-between border-b border-[#dfd295] pb-3 text-xs dark:border-[#4b79a6]">
                            <span class="font-heading font-semibold text-[#336699] dark:text-[#fff6ca]">General Sans (Primary)</span>
                            <span class="text-[#466482] dark:text-[#d6e4f2]">500 / 600</span>
                        </div>
                        <p class="font-heading mt-4 text-3xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Designed with Purpose. Built with Precision.</p>
                        <p class="mt-2 text-xs text-[#466482] dark:text-[#d6e4f2]">Digunakan untuk heading utama, navigasi, dan angka ringkasan.</p>
                    </div>

                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex items-center justify-between border-b border-[#dfd295] pb-3 text-xs dark:border-[#4b79a6]">
                            <span class="font-heading font-semibold text-[#336699] dark:text-[#fff6ca]">Instrument Serif (Editorial Accent)</span>
                            <span class="text-[#466482] dark:text-[#d6e4f2]">400 / Italic</span>
                        </div>
                        <p class="font-editorial mt-4 text-4xl italic text-[#336699] dark:text-[#ffe885]">Contemporary Premium Editorial, {{ now()->translatedFormat('d M Y') }}</p>
                        <p class="mt-2 text-xs text-[#466482] dark:text-[#d6e4f2]">Digunakan terbatas untuk aksen editorial, tanggal penting, dan kutipan.</p>
                    </div>

                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex items-center justify-between border-b border-[#dfd295] pb-3 text-xs dark:border-[#4b79a6]">
                            <span class="font-heading font-semibold text-[#336699] dark:text-[#fff6ca]">Manrope (Functional Body)</span>
                            <span class="text-[#466482] dark:text-[#d6e4f2]">400 / 500 / 600</span>
                        </div>
                        <p class="mt-4 text-base text-[#336699] tabular-nums dark:text-[#fff6ca]">Aa Bb Cc 0123456789 · Rp 128.000.000</p>
                        <p class="mt-2 text-xs text-[#466482] dark:text-[#d6e4f2]">Digunakan untuk teks isi, formulir, tabel, dan label fungsional dengan tabular-nums.</p>
                    </div>
                </div>
            @elseif ($activeTab === 'guidelines')
                @php $guidelines = $assets->where('asset_type', 'guideline'); @endphp
                <div class="space-y-3">
                    @forelse ($guidelines as $g)
                        <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 text-xs dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $g->name }}</h3>
                                <span class="text-[#466482] dark:text-[#d6e4f2]">v{{ $g->version }}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-[#466482] dark:text-[#d6e4f2]">{{ $g->value_text ?: 'Tidak ada ringkasan teks.' }}</p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @if ($g->file_path)
                                    <a href="{{ route('brand.assets.download', $g) }}" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-3 font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Unduh Panduan</a>
                                @endif
                                @if ($canManage)
                                    <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $g)); editAssetName = @js($g->name); editAssetType = @js($g->asset_type); editAssetVersion = @js($g->version ?? '1.0'); editAssetValue = @js($g->value_text ?? ''); editAssetModal = true" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-3 font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Ubah</button>
                                    <form action="{{ route('brand.assets.destroy', $g) }}" method="POST" onsubmit="return confirm('Hapus panduan brand ini?');" class="inline-block">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#a62b2b] px-3 font-semibold text-[#a62b2b] hover:bg-[#a62b2b] hover:text-[#fff6ca] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">
                            Belum ada dokumen brand guideline tersimpan. Tambahkan melalui tombol "+ Tambah Aset Brand".
                        </div>
                    @endforelse
                </div>
            @else
                @php $templateAssets = $assets->whereIn('asset_type', ['template', 'graphic', 'other']); @endphp
                <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @if ($templateAssets->isEmpty())
                        <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">
                            Belum ada template atau aset visual lainnya tersimpan.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                    <tr>
                                        <th class="px-4 py-2.5">Nama Aset</th>
                                        <th class="px-3 py-2.5">Tipe</th>
                                        <th class="px-3 py-2.5">Deskripsi</th>
                                        <th class="px-3 py-2.5">Versi</th>
                                        <th class="px-4 py-2.5 text-right">File</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                    @foreach ($templateAssets as $asset)
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $asset->name }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($asset->asset_type) }}</td>
                                            <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $asset->value_text ?: '-' }}</td>
                                            <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">v{{ $asset->version }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-2">
                                                    @if ($asset->file_path)
                                                        <a href="{{ route('brand.assets.download', $asset) }}" class="font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Unduh</a>
                                                    @endif
                                                    @if ($canManage)
                                                        <button type="button" @click="editAssetUrl = @js(route('brand.assets.update', $asset)); editAssetName = @js($asset->name); editAssetType = @js($asset->asset_type); editAssetVersion = @js($asset->version ?? '1.0'); editAssetValue = @js($asset->value_text ?? ''); editAssetModal = true" class="font-semibold text-[#336699] hover:underline dark:text-[#fff6ca]">Ubah</button>
                                                        <form action="{{ route('brand.assets.destroy', $asset) }}" method="POST" onsubmit="return confirm('Hapus aset brand ini?');" class="inline-block">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="font-semibold text-[#a62b2b] hover:underline dark:text-[#ffe0e0]">Hapus</button>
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
                    <div><label for="eba-name" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Aset</label><input id="eba-name" name="name" type="text" x-model="editAssetName" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="eba-type" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Jenis Aset</label><select id="eba-type" name="asset_type" x-model="editAssetType" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"><option value="logo">Logo</option><option value="color_palette">Palet Warna</option><option value="typography">Tipografi</option><option value="guideline">Brand Guideline</option><option value="template">Template</option><option value="graphic">Grafis</option><option value="other">Lainnya</option></select></div>
                        <div><label for="eba-ver" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Versi</label><input id="eba-ver" name="version" type="text" x-model="editAssetVersion" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></div>
                    </div>
                    <div><label for="eba-val" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Keterangan</label><textarea id="eba-val" name="value_text" rows="2" x-model="editAssetValue" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Perubahan</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="assetModal" title="Tambah Aset Brand" subtitle="Menyimpan metadata dan lampiran opsional ke tabel brand_assets.">
                <form action="{{ route('brand.assets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="brand-name" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Aset</label>
                        <input id="brand-name" name="name" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="brand-type" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Jenis Aset</label>
                            <select id="brand-type" name="asset_type" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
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
                            <label for="brand-version" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Versi</label>
                            <input id="brand-version" name="version" type="text" value="1.0" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <div>
                        <label for="brand-value" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Keterangan / Nilai</label>
                        <textarea id="brand-value" name="value_text" rows="2" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"></textarea>
                    </div>
                    <div>
                        <label for="brand-file" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">File Lampiran (Opsional)</label>
                        <input id="brand-file" name="file" type="file" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 py-2 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Aset</button>
                </form>
            </x-editorial-modal>
        @endif
    </div>
@endsection
