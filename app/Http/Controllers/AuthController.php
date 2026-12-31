<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => 1,
        ])) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai, atau akun sedang nonaktif.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();
        $user?->update(['last_login_at' => now()]);

        ActivityLogger::log(
            $user?->id,
            'login',
            'user',
            $user?->id,
            'Masuk ke SORAIWEB Internal Hub'
        );

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih file gambar terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = $request->user();
        $oldAvatarPath = $user->avatar_path;
        $file = $request->file('avatar');
        $ext = strtolower($file->extension());
        $dir = public_path('uploads/avatars');
        File::ensureDirectoryExists($dir);

        $filename = 'user_' . $user->id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $file->move($dir, $filename);

        $user->update(['avatar_path' => 'uploads/avatars/' . $filename]);

        if (! empty($oldAvatarPath)) {
            $avatarsRoot = realpath($dir);
            $oldFullPath = realpath(public_path(ltrim((string) $oldAvatarPath, '/\\')));
            if ($avatarsRoot && $oldFullPath && str_starts_with($oldFullPath, $avatarsRoot . DIRECTORY_SEPARATOR) && is_file($oldFullPath)) {
                @unlink($oldFullPath);
            }
        }

        ActivityLogger::log($user->id, 'update_avatar', 'user', $user->id, 'Memperbarui foto profil');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }
}
