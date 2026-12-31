<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use App\Models\Role;
use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin' => 'Akses penuh seluruh sistem',
            'founder' => 'Akses operasional, keuangan, SDM, dan persetujuan bagi hasil',
            'admin' => 'Akses operasional dan keuangan harian',
            'staff' => 'Akses terbatas proyek dan dokumen umum',
        ];
        foreach ($roles as $name => $desc) {
            Role::firstOrCreate(['name' => $name], ['description' => $desc]);
        }

        $docCategories = [
            'Legalitas Perusahaan',
            'Perjanjian Founder',
            'Kontrak Klien',
            'NDA & Kerahasiaan',
            'SOP & Kebijakan',
        ];
        foreach ($docCategories as $name) {
            DocumentCategory::firstOrCreate(['name' => $name]);
        }

        $txCategories = [
            ['Pendapatan Jasa', 'income'],
            ['Pembayaran Proyek', 'income'],
            ['Biaya Operasional', 'expense'],
            ['Server & Domain', 'expense'],
            ['Gaji & Payroll', 'expense'],
            ['Modal Pendiri', 'equity'],
            ['Transfer Antar Akun', 'transfer'],
        ];
        foreach ($txCategories as [$name, $type]) {
            TransactionCategory::firstOrCreate(
                ['name' => $name, 'transaction_type' => $type],
                ['is_active' => true]
            );
        }

        $this->command?->info('Data referensi master siap. Buat akun awal dengan: php artisan sorai:create-user email@domain.com --name="Nama" --role=founder');
    }
}
