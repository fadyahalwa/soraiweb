@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div x-data="{ userModal: false, permModal: false, editUserModal: false, editUserUrl: '', editUserName: '', editUserRole: '', editUserActive: '1', editUserPassword: '' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Konfigurasi Sistem</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Pengaturan</h1>
                <p class="mt-1 text-xs text-[#466482] dark:text-[#d6e4f2]">Kelola profil perusahaan, akun aktif, pengguna, matriks hak akses, dan riwayat notifikasi.</p>
            </div>
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#dfd295] pb-3 dark:border-[#4b79a6]" aria-label="Tab Pengaturan">
            @php
                $settingsTabs = [
                    ['key' => 'company', 'label' => 'Profil Perusahaan', 'show' => true],
                    ['key' => 'account', 'label' => 'Akun Saya', 'show' => true],
                    ['key' => 'users', 'label' => 'Pengguna', 'show' => $canManageCompany],
                    ['key' => 'roles', 'label' => 'Role & Hak Akses', 'show' => $canManageRbac],
                    ['key' => 'notifications', 'label' => 'Notifikasi', 'show' => true],
                ];
            @endphp
            @foreach ($settingsTabs as $st)
                @if ($st['show'])
                    <a
                        href="{{ route('settings.index', ['tab' => $st['key']]) }}"
                        @if ($activeTab === $st['key']) aria-current="page" @endif
                        class="inline-flex min-h-[38px] items-center rounded-[4px] border px-3.5 text-xs font-semibold transition-colors {{ $activeTab === $st['key']
                            ? 'border-[#336699] bg-[#336699] text-[#fff6ca] dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                            : 'border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]' }}"
                    >
                        {{ $st['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="mt-6">
            @if ($activeTab === 'company')
                <form action="{{ route('settings.company.update') }}" method="POST" class="max-w-2xl space-y-4 rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="co-brand" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Brand</label>
                            <input id="co-brand" name="brand_name" type="text" value="{{ old('brand_name', $profile?->brand_name ?: 'SORAIWEB') }}" @disabled(!$canManageCompany) required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="co-legal" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Badan Hukum</label>
                            <input id="co-legal" name="legal_name" type="text" value="{{ old('legal_name', $profile?->legal_name ?: 'SORAIWEB Studio') }}" @disabled(!$canManageCompany) required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <div>
                        <label for="co-tagline" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tagline</label>
                        <input id="co-tagline" name="tagline" type="text" value="{{ old('tagline', $profile?->tagline) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="co-email" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Email Perusahaan</label>
                            <input id="co-email" name="email" type="email" value="{{ old('email', $profile?->email) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="co-phone" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Telepon</label>
                            <input id="co-phone" name="phone" type="text" value="{{ old('phone', $profile?->phone) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="co-web" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Website</label>
                            <input id="co-web" name="website" type="text" value="{{ old('website', $profile?->website) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="co-tax" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">NPWP</label>
                            <input id="co-tax" name="tax_number" type="text" value="{{ old('tax_number', $profile?->tax_number) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <div>
                        <label for="co-address" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Alamat</label>
                        <textarea id="co-address" name="address" rows="2" @disabled(!$canManageCompany) class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm text-[#336699] disabled:opacity-60 dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">{{ old('address', $profile?->address) }}</textarea>
                    </div>
                    @if ($canManageCompany)
                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-5 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">
                            Simpan Profil Perusahaan
                        </button>
                    @endif
                </form>
            @elseif ($activeTab === 'account')
                <form action="{{ route('settings.account.update') }}" method="POST" class="max-w-xl space-y-4 rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    @csrf
                    <p class="border-b border-[#dfd295] pb-3 text-xs text-[#466482] dark:border-[#4b79a6] dark:text-[#d6e4f2]">
                        Akun aktif: <strong class="text-[#336699] dark:text-[#fff6ca]">{{ $user->username }}</strong> · {{ \App\Support\UiLabel::text($user->role?->name) }}
                    </p>
                    <div>
                        <label for="acc-name" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Lengkap</label>
                        <input id="acc-name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div>
                        <label for="acc-email" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Email</label>
                        <input id="acc-email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div>
                        <label for="acc-phone" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nomor Telepon</label>
                        <input id="acc-phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]">
                        <p class="mb-3 text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Ubah Kata Sandi (Opsional)</p>
                        <div class="space-y-3">
                            <div>
                                <label for="acc-cur" class="mb-1 block text-xs text-[#466482] dark:text-[#d6e4f2]">Kata Sandi Saat Ini</label>
                                <input id="acc-cur" name="current_password" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="acc-new" class="mb-1 block text-xs text-[#466482] dark:text-[#d6e4f2]">Kata Sandi Baru</label>
                                    <input id="acc-new" name="new_password" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                </div>
                                <div>
                                    <label for="acc-conf" class="mb-1 block text-xs text-[#466482] dark:text-[#d6e4f2]">Konfirmasi Sandi Baru</label>
                                    <input id="acc-conf" name="new_password_confirmation" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-5 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">
                        Simpan Perubahan Akun
                    </button>
                </form>
            @elseif ($activeTab === 'users')
                @if (!$canManageCompany)
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 text-xs text-[#466482] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">
                        Bagian manajemen pengguna hanya tersedia untuk founder dan admin.
                    </div>
                @else
                    <div class="space-y-4">
                        @if ($canManageRbac)
                            <div class="flex justify-end">
                                <button type="button" @click="userModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Pengguna</button>
                            </div>
                        @endif
                        <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                        <tr>
                                            <th class="px-4 py-2.5">Pengguna</th>
                                            <th class="px-3 py-2.5">Username</th>
                                            <th class="px-3 py-2.5">Role</th>
                                            <th class="px-3 py-2.5">Login Terakhir</th>
                                            <th class="px-4 py-2.5 text-right">Status</th>
                                            @if ($canManageRbac)
                                                <th class="px-4 py-2.5 text-right">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                        @foreach ($users as $u)
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $u->full_name }}</p>
                                                    <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $u->email }}</p>
                                                </td>
                                                <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $u->username }}</td>
                                                <td class="whitespace-nowrap px-3 py-3 text-[#336699] dark:text-[#fff6ca]">{{ \App\Support\UiLabel::text($u->role?->name) }}</td>
                                                <td class="whitespace-nowrap px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $u->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $u->is_active ? 'border-[#1f6b48] text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]' : 'border-[#a62b2b] text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]' }}">
                                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                @if ($canManageRbac)
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            @click="editUserUrl = @js(route('settings.users.update', $u)); editUserName = @js($u->full_name); editUserRole = @js((string) $u->role_id); editUserActive = @js($u->is_active ? '1' : '0'); editUserPassword = ''; editUserModal = true"
                                                            class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]"
                                                        >
                                                            Kelola
                                                        </button>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            @elseif ($activeTab === 'roles')
                @if (!$canManageRbac)
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-6 text-xs text-[#466482] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">
                        Pengaturan role dan hak akses hanya tersedia untuk founder atau super admin.
                    </div>
                @else
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Atur hak akses untuk setiap peran secara langsung.</p>
                            <button type="button" @click="permModal = true" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-3.5 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Tambah Permission</button>
                        </div>
                        <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                            @if ($permissions->isEmpty())
                                <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">
                                    Belum ada kode permission terdaftar. Klik "+ Tambah Permission" untuk mulai menyusun matriks RBAC.
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                            <tr>
                                                <th class="px-4 py-2.5">Permission</th>
                                                @foreach ($roles as $r)
                                                    <th class="px-4 py-2.5 text-center">{{ \App\Support\UiLabel::text($r->name) }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                            @foreach ($permissions as $perm)
                                                <tr>
                                                    <td class="px-4 py-3">
                                                        <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $perm->code }}</p>
                                                        <p class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $perm->description ?: '-' }}</p>
                                                    </td>
                                                    @foreach ($roles as $r)
                                                        @php $checked = $r->permissions->contains('id', $perm->id); @endphp
                                                        <td class="px-4 py-3 text-center">
                                                            <form action="{{ route('settings.permissions.toggle') }}" method="POST" class="inline-block">
                                                                @csrf
                                                                <input type="hidden" name="role_id" value="{{ $r->id }}">
                                                                <input type="hidden" name="permission_id" value="{{ $perm->id }}">
                                                                <button
                                                                    type="submit"
                                                                    aria-label="Toggle {{ $perm->code }} untuk {{ $r->name }}"
                                                                    class="min-h-[32px] min-w-[64px] rounded-[4px] border px-2 text-[10px] font-semibold uppercase {{ $checked
                                                                        ? 'border-[#1f6b48] bg-[#1f6b48] text-[#fff6ca] dark:border-[#c2f5d8] dark:bg-[#c2f5d8] dark:text-[#336699]'
                                                                        : 'border-[#617c96] bg-transparent text-[#466482] dark:border-[#9ec2e6] dark:text-[#d6e4f2]' }}"
                                                                >
                                                                    {{ $checked ? 'Aktif' : 'Nonaktif' }}
                                                                </button>
                                                            </form>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @else
                <div class="max-w-3xl overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="flex items-center justify-between border-b border-[#dfd295] px-5 py-3.5 dark:border-[#4b79a6]">
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Riwayat Notifikasi Anda</h2>
                        <form action="{{ route('notifications.readAll') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Tandai semua dibaca</button>
                        </form>
                    </div>
                    <div class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                        @forelse ($recentNotifications as $notif)
                            <div class="flex flex-wrap items-start justify-between gap-2 px-5 py-3.5 {{ $notif->read_at ? 'opacity-70' : '' }}">
                                <div>
                                    <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $notif->title }}</p>
                                    <p class="mt-0.5 text-[#466482] dark:text-[#d6e4f2]">{{ $notif->message }}</p>
                                    <p class="mt-1 text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $notif->created_at?->format('d M Y, H:i') }}</p>
                                </div>
                                @if (!$notif->read_at)
                                    <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="min-h-[34px] rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-[#466482] dark:text-[#d6e4f2]">Belum ada notifikasi untuk akun Anda.</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>

        @if ($canManageRbac)
            <x-editorial-modal show="userModal" title="Tambah Pengguna Baru" subtitle="Buat akun login baru untuk anggota tim internal.">
                <form action="{{ route('settings.users.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="u-name" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nama Lengkap</label>
                        <input id="u-name" name="full_name" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="u-username" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Username</label>
                            <input id="u-username" name="username" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="u-role" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Role</label>
                            <select id="u-role" name="role_id" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}">{{ \App\Support\UiLabel::text($r->name) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="u-email" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Email</label>
                            <input id="u-email" name="email" type="email" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                        <div>
                            <label for="u-pass" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kata Sandi Awal</label>
                            <input id="u-pass" name="password" type="password" minlength="8" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Pengguna</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="editUserModal" title="Kelola Pengguna" subtitle="Ubah role, status aktif, atau reset kata sandi pengguna.">
                <form :action="editUserUrl" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Pengguna: <strong class="text-[#336699] dark:text-[#fff6ca]" x-text="editUserName"></strong></p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="eu-role" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Role</label>
                            <select id="eu-role" name="role_id" x-model="editUserRole" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}">{{ \App\Support\UiLabel::text($r->name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="eu-active" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Status Akun</label>
                            <select id="eu-active" name="is_active" x-model="editUserActive" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="eu-pass" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Reset Kata Sandi (Opsional)</label>
                        <input id="eu-pass" name="new_password" type="password" minlength="8" x-model="editUserPassword" placeholder="Kosongkan jika tidak diubah" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Perubahan</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="permModal" title="Tambah Permission" subtitle="Tambahkan kode hak akses baru untuk matriks peran.">
                <form action="{{ route('settings.permissions.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="p-code" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kode Permission</label>
                        <input id="p-code" name="code" type="text" placeholder="contoh: finance.manage" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div>
                        <label for="p-desc" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Deskripsi</label>
                        <input id="p-desc" name="description" type="text" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Permission</button>
                </form>
            </x-editorial-modal>
        @endif
    </div>
@endsection
