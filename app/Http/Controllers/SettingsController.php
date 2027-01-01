<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'company');
        if (! in_array($tab, ['company', 'account', 'users', 'roles', 'notifications'], true)) {
            $tab = 'company';
        }

        $roleName = (string) ($request->user()?->role?->name ?? '');
        $canManageCompany = in_array($roleName, ['super_admin', 'founder', 'admin'], true);
        $canManageRbac = in_array($roleName, ['super_admin', 'founder'], true);

        return view('settings.index', [
            'activeTab' => $tab,
            'profile' => $tab === 'company' ? CompanyProfile::first() : null,
            'user' => $request->user()->load('role'),
            'users' => ($tab === 'users' && $canManageCompany) ? User::with('role')->orderBy('id')->get() : collect(),
            'roles' => match (true) {
                $tab === 'roles' && $canManageRbac => Role::with('permissions')->orderBy('id')->get(),
                $tab === 'users' && $canManageRbac => Role::orderBy('id')->get(),
                default => collect(),
            },
            'permissions' => ($tab === 'roles' && $canManageRbac) ? Permission::orderBy('code')->get() : collect(),
            'recentNotifications' => $tab === 'notifications'
                ? $request->user()->notifications()->orderByDesc('created_at')->limit(20)->get()
                : collect(),
            'canManageCompany' => $canManageCompany,
            'canManageRbac' => $canManageRbac,
        ]);
    }

    public function updateCompany(Request $request): RedirectResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin mengubah profil perusahaan.');
        }

        $validated = $request->validate([
            'legal_name' => ['required', 'string', 'max:180'],
            'brand_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:190'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'legal_name.required' => 'Nama badan hukum wajib diisi.',
            'brand_name.required' => 'Nama brand wajib diisi.',
        ]);

        $profile = CompanyProfile::first();
        if ($profile) {
            $profile->update($validated);
        } else {
            $profile = CompanyProfile::create($validated);
        }
        Cache::forget('sorai.company_profile');

        ActivityLogger::log($request->user()->id, 'update_company_profile', 'company_profile', $profile->id, 'Memperbarui profil perusahaan.');

        return redirect()->route('settings.index', ['tab' => 'company'])->with('success', 'Profil perusahaan berhasil diperbarui.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $updates = [
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password_hash)) {
                return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])->withInput();
            }
            $updates['password_hash'] = Hash::make($validated['new_password']);
        }

        $user->update($updates);
        ActivityLogger::log($user->id, 'update_account', 'user', $user->id, 'Memperbarui informasi akun pribadi.');

        return redirect()->route('settings.index', ['tab' => 'account'])->with('success', 'Informasi akun Anda berhasil diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        if (! $request->user()?->isFounder()) {
            abort(403, 'Hanya founder atau super admin yang dapat menambahkan pengguna.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Kata sandi awal minimal 8 karakter.',
        ]);

        $user = User::create([
            'role_id' => (int) $validated['role_id'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        ActivityLogger::log($request->user()->id, 'create_user', 'user', $user->id, "Menambahkan pengguna baru: {$user->full_name}");

        return redirect()->route('settings.index', ['tab' => 'users'])->with('success', "Pengguna {$user->full_name} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $targetUser): RedirectResponse
    {
        if (! $request->user()?->isFounder()) {
            abort(403, 'Hanya founder atau super admin yang dapat mengelola pengguna.');
        }

        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ], [
            'role_id.required' => 'Role wajib dipilih.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $newRole = Role::findOrFail((int) $validated['role_id']);
        $isActive = (bool) $validated['is_active'];

        if ((int) $targetUser->id === (int) $request->user()->id) {
            if (! $isActive) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            if (! in_array($newRole->name, ['super_admin', 'founder'], true)) {
                return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
            }
        }

        $updates = [
            'role_id' => $newRole->id,
            'is_active' => $isActive,
        ];
        if (! empty($validated['new_password'])) {
            $updates['password_hash'] = Hash::make($validated['new_password']);
        }

        $targetUser->update($updates);

        ActivityLogger::log(
            $request->user()->id,
            'update_user',
            'user',
            $targetUser->id,
            "Memperbarui akun {$targetUser->full_name} (role: {$newRole->name}, aktif: " . ($isActive ? 'ya' : 'tidak') . ')'
        );

        return redirect()->route('settings.index', ['tab' => 'users'])->with('success', "Akun {$targetUser->full_name} berhasil diperbarui.");
    }

    public function storePermission(Request $request): RedirectResponse
    {
        if (! $request->user()?->isFounder()) {
            abort(403, 'Hanya founder atau super admin yang dapat mengelola permission.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:permissions,code'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'code.unique' => 'Kode permission sudah ada.',
        ]);

        $perm = Permission::create($validated);
        ActivityLogger::log($request->user()->id, 'create_permission', 'permission', $perm->id, "Menambahkan permission: {$perm->code}");

        return redirect()->route('settings.index', ['tab' => 'roles'])->with('success', "Permission {$perm->code} berhasil ditambahkan.");
    }

    public function togglePermission(Request $request): RedirectResponse
    {
        if (! $request->user()?->isFounder()) {
            abort(403, 'Hanya founder atau super admin yang dapat mengubah hak akses.');
        }

        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'permission_id' => ['required', 'exists:permissions,id'],
        ]);

        $role = Role::findOrFail((int) $validated['role_id']);
        $permissionId = (int) $validated['permission_id'];

        $exists = $role->permissions()->where('permissions.id', $permissionId)->exists();
        if ($exists) {
            $role->permissions()->detach($permissionId);
        } else {
            $role->permissions()->attach($permissionId);
        }

        ActivityLogger::log($request->user()->id, 'toggle_role_permission', 'role', $role->id, "Mengubah hak akses untuk role {$role->name}");

        return redirect()->route('settings.index', ['tab' => 'roles'])->with('success', "Hak akses role {$role->name} diperbarui.");
    }
}
