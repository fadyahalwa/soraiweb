@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div x-data="{ userModal: false, permModal: false, editUserModal: false, editUserUrl: '', editUserName: '', editUserRole: '', editUserActive: '1', editUserPassword: '' }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#c6bbaa] pb-5 dark:border-[#33312e]">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">Konfigurasi Sistem</p>
                <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Pengaturan</h1>
                <p class="mt-1 text-xs text-[#66625b] dark:text-[#b5b0a6]">Kelola profil perusahaan, akun aktif, pengguna, matriks hak akses, dan riwayat notifikasi.</p>
            </div>
        </div>

        <nav class="mt-5 flex flex-wrap gap-2 border-b border-[#c6bbaa] pb-3 dark:border-[#33312e]" aria-label="Tab Pengaturan">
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
                            ? 'border-[#171717] bg-[#171717] text-[#f2efe8] dark:border-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]'
                            : 'border-[#857a69] bg-transparent text-[#171717] hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]' }}"
                    >
                        {{ $st['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="mt-6">
            @if ($activeTab === 'company')
                <form action="{{ route('settings.company.update') }}" method="POST" class="max-w-2xl space-y-4 rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="co-brand" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Brand</label>
                            <input id="co-brand" name="brand_name" type="text" value="{{ old('brand_name', $profile?->brand_name ?: 'SORAIWEB') }}" @disabled(!$canManageCompany) required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="co-legal" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Badan Hukum</label>
                            <input id="co-legal" name="legal_name" type="text" value="{{ old('legal_name', $profile?->legal_name ?: 'SORAIWEB Studio') }}" @disabled(!$canManageCompany) required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                    </div>
                    <div>
                        <label for="co-tagline" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Tagline</label>
                        <input id="co-tagline" name="tagline" type="text" value="{{ old('tagline', $profile?->tagline) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="co-email" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Email Perusahaan</label>
                            <input id="co-email" name="email" type="email" value="{{ old('email', $profile?->email) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="co-phone" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Telepon</label>
                            <input id="co-phone" name="phone" type="text" value="{{ old('phone', $profile?->phone) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="co-web" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Website</label>
                            <input id="co-web" name="website" type="text" value="{{ old('website', $profile?->website) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="co-tax" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">NPWP</label>
                            <input id="co-tax" name="tax_number" type="text" value="{{ old('tax_number', $profile?->tax_number) }}" @disabled(!$canManageCompany) class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                    </div>
                    <div>
                        <label for="co-address" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Alamat</label>
                        <textarea id="co-address" name="address" rows="2" @disabled(!$canManageCompany) class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm text-[#171717] disabled:opacity-60 dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">{{ old('address', $profile?->address) }}</textarea>
                    </div>
                    @if ($canManageCompany)
                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-5 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]">
                            Simpan Profil Perusahaan
                        </button>
                    @endif
                </form>
            @elseif ($activeTab === 'account')
                <form action="{{ route('settings.account.update') }}" method="POST" class="max-w-xl space-y-4 rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    @csrf
                    <p class="border-b border-[#c6bbaa] pb-3 text-xs text-[#66625b] dark:border-[#33312e] dark:text-[#b5b0a6]">
                        Akun aktif: <strong class="text-[#171717] dark:text-[#f2efe8]">{{ $user->username }}</strong> · {{ $user->role?->name }}
                    </p>
                    <div>
                        <label for="acc-name" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Lengkap</label>
                        <input id="acc-name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div>
                        <label for="acc-email" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Email</label>
                        <input id="acc-email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div>
                        <label for="acc-phone" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nomor Telepon</label>
                        <input id="acc-phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div class="border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                        <p class="mb-3 text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Ubah Kata Sandi (Opsional)</p>
                        <div class="space-y-3">
                            <div>
                                <label for="acc-cur" class="mb-1 block text-xs text-[#66625b] dark:text-[#b5b0a6]">Kata Sandi Saat Ini</label>
                                <input id="acc-cur" name="current_password" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="acc-new" class="mb-1 block text-xs text-[#66625b] dark:text-[#b5b0a6]">Kata Sandi Baru</label>
                                    <input id="acc-new" name="new_password" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                </div>
                                <div>
                                    <label for="acc-conf" class="mb-1 block text-xs text-[#66625b] dark:text-[#b5b0a6]">Konfirmasi Sandi Baru</label>
                                    <input id="acc-conf" name="new_password_confirmation" type="password" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-5 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]">
                        Simpan Perubahan Akun
                    </button>
                </form>
            @elseif ($activeTab === 'users')
                @if (!$canManageCompany)
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 text-xs text-[#66625b] dark:border-[#33312e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">
                        Bagian manajemen pengguna hanya tersedia untuk founder dan admin.
                    </div>
                @else
                    <div class="space-y-4">
                        @if ($canManageRbac)
                            <div class="flex justify-end">
                                <button type="button" @click="userModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Pengguna</button>
                            </div>
                        @endif
                        <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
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
                                    <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                        @foreach ($users as $u)
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $u->full_name }}</p>
                                                    <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $u->email }}</p>
                                                </td>
                                                <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $u->username }}</td>
                                                <td class="px-3 py-3 text-[#171717] dark:text-[#f2efe8]">{{ $u->role?->name ?? '-' }}</td>
                                                <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $u->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $u->is_active ? 'border-[#2d5e40] text-[#2d5e40] dark:border-[#7cc494] dark:text-[#7cc494]' : 'border-[#a63228] text-[#a63228] dark:border-[#f28b82] dark:text-[#f28b82]' }}">
                                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>
                                                @if ($canManageRbac)
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <button
                                                            type="button"
                                                            @click="editUserUrl = @js(route('settings.users.update', $u)); editUserName = @js($u->full_name); editUserRole = @js((string) $u->role_id); editUserActive = @js($u->is_active ? '1' : '0'); editUserPassword = ''; editUserModal = true"
                                                            class="min-h-[32px] rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]"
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
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-6 text-xs text-[#66625b] dark:border-[#33312e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">
                        Pengaturan role dan hak akses hanya tersedia untuk founder atau super admin.
                    </div>
                @else
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Atur matriks izin langsung pada tabel roles, permissions, dan role_permissions.</p>
                            <button type="button" @click="permModal = true" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#171717] px-3.5 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Tambah Permission</button>
                        </div>
                        <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                            @if ($permissions->isEmpty())
                                <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">
                                    Belum ada kode permission terdaftar. Klik "+ Tambah Permission" untuk mulai menyusun matriks RBAC.
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                            <tr>
                                                <th class="px-4 py-2.5">Permission</th>
                                                @foreach ($roles as $r)
                                                    <th class="px-4 py-2.5 text-center">{{ $r->name }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                            @foreach ($permissions as $perm)
                                                <tr>
                                                    <td class="px-4 py-3">
                                                        <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $perm->code }}</p>
                                                        <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $perm->description ?: '-' }}</p>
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
                                                                        ? 'border-[#2d5e40] bg-[#2d5e40] text-[#f2efe8] dark:border-[#7cc494] dark:bg-[#7cc494] dark:text-[#171717]'
                                                                        : 'border-[#857a69] bg-transparent text-[#66625b] dark:border-[#8b877e] dark:text-[#b5b0a6]' }}"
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
                <div class="max-w-3xl overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    <div class="flex items-center justify-between border-b border-[#c6bbaa] px-5 py-3.5 dark:border-[#33312e]">
                        <h2 class="font-heading text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Riwayat Notifikasi Anda</h2>
                        <form action="{{ route('notifications.readAll') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-[#735e46] hover:underline dark:text-[#a18c72]">Tandai semua dibaca</button>
                        </form>
                    </div>
                    <div class="divide-y divide-[#c6bbaa] text-xs dark:divide-[#33312e]">
                        @forelse ($recentNotifications as $notif)
                            <div class="flex flex-wrap items-start justify-between gap-2 px-5 py-3.5 {{ $notif->read_at ? 'opacity-70' : '' }}">
                                <div>
                                    <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $notif->title }}</p>
                                    <p class="mt-0.5 text-[#66625b] dark:text-[#b5b0a6]">{{ $notif->message }}</p>
                                    <p class="mt-1 text-[11px] text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $notif->created_at?->format('d M Y, H:i') }}</p>
                                </div>
                                @if (!$notif->read_at)
                                    <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="min-h-[34px] rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-[#66625b] dark:text-[#b5b0a6]">Belum ada notifikasi untuk akun Anda.</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>

        @if ($canManageRbac)
            <x-editorial-modal show="userModal" title="Tambah Pengguna Baru" subtitle="Membuat akun login baru pada tabel users.">
                <form action="{{ route('settings.users.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="u-name" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nama Lengkap</label>
                        <input id="u-name" name="full_name" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="u-username" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Username</label>
                            <input id="u-username" name="username" type="text" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="u-role" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Role</label>
                            <select id="u-role" name="role_id" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="u-email" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Email</label>
                            <input id="u-email" name="email" type="email" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                        <div>
                            <label for="u-pass" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Kata Sandi Awal</label>
                            <input id="u-pass" name="password" type="password" minlength="8" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        </div>
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Pengguna</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="editUserModal" title="Kelola Pengguna" subtitle="Ubah role, status aktif, atau reset kata sandi pengguna.">
                <form :action="editUserUrl" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Pengguna: <strong class="text-[#171717] dark:text-[#f2efe8]" x-text="editUserName"></strong></p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="eu-role" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Role</label>
                            <select id="eu-role" name="role_id" x-model="editUserRole" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="eu-active" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Status Akun</label>
                            <select id="eu-active" name="is_active" x-model="editUserActive" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="eu-pass" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Reset Kata Sandi (Opsional)</label>
                        <input id="eu-pass" name="new_password" type="password" minlength="8" x-model="editUserPassword" placeholder="Kosongkan jika tidak diubah" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Perubahan</button>
                </form>
            </x-editorial-modal>

            <x-editorial-modal show="permModal" title="Tambah Permission" subtitle="Kode hak akses baru pada tabel permissions.">
                <form action="{{ route('settings.permissions.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="p-code" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Kode Permission</label>
                        <input id="p-code" name="code" type="text" placeholder="contoh: finance.manage" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <div>
                        <label for="p-desc" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Deskripsi</label>
                        <input id="p-desc" name="description" type="text" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Permission</button>
                </form>
            </x-editorial-modal>
        @endif
    </div>
@endsection
