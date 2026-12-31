<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('sorai:create-user {email} {--name=} {--username=} {--role=founder} {--password=} {--reset-password}', function () {
    $email = strtolower(trim((string) $this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Format email tidak valid.');

        return 1;
    }

    $password = (string) ($this->option('password') ?? '');
    if ($password === '' && $this->input->isInteractive()) {
        $password = (string) $this->secret('Kata sandi (min. 8 karakter)');
    }
    if (mb_strlen($password) < 8) {
        $this->error('Kata sandi wajib minimal 8 karakter.');

        return 1;
    }

    if ($this->option('reset-password')) {
        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("Pengguna dengan email {$email} tidak ditemukan.");

            return 1;
        }
        $user->update([
            'password_hash' => Hash::make($password),
            'is_active' => true,
        ]);
        $this->info("Kata sandi untuk {$email} berhasil direset dan akun diaktifkan.");

        return 0;
    }

    if (User::where('email', $email)->exists()) {
        $this->error("Email {$email} sudah terdaftar. Gunakan --reset-password untuk mengganti kata sandi.");

        return 1;
    }

    $roleName = trim((string) $this->option('role')) ?: 'founder';
    $role = Role::where('name', $roleName)->first();
    if (! $role) {
        $this->error("Role '{$roleName}' tidak ditemukan. Jalankan DatabaseSeeder atau impor database/schema.sql terlebih dahulu.");

        return 1;
    }

    $rawUsername = trim((string) ($this->option('username') ?: explode('@', $email)[0]));
    $baseUsername = preg_replace('/[^a-z0-9_]/', '', strtolower($rawUsername)) ?: 'user';
    $username = $baseUsername;
    $suffix = 1;
    while (User::where('username', $username)->exists()) {
        $username = $baseUsername . $suffix;
        $suffix++;
    }

    $fullName = trim((string) ($this->option('name') ?: ucfirst($baseUsername)));

    $user = User::create([
        'role_id' => $role->id,
        'username' => $username,
        'email' => $email,
        'password_hash' => Hash::make($password),
        'full_name' => $fullName,
        'is_active' => true,
    ]);

    $this->info("Akun berhasil dibuat: {$user->email} (username: {$user->username}, role: {$role->name}).");

    return 0;
})->purpose('Buat akun pengguna internal baru atau reset kata sandi untuk setup produksi');
