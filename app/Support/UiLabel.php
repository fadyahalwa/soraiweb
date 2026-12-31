<?php

namespace App\Support;

class UiLabel
{
    private const MAP = [
        // Client & CRM
        'individual' => 'Individu',
        'company' => 'Perusahaan',
        'organization' => 'Organisasi',
        'prospect' => 'Prospek',
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'archived' => 'Arsip',
        'new' => 'Baru',
        'reviewing' => 'Ditinjau',
        'quoted' => 'Ditawarkan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'converted' => 'Dikonversi',
        'draft' => 'Draf',
        'sent' => 'Terkirim',
        'accepted' => 'Diterima',
        'expired' => 'Kedaluwarsa',
        'review' => 'Review',
        'completed' => 'Selesai',
        'terminated' => 'Dihentikan',
        'feedback' => 'Masukan',
        'complaint' => 'Komplain',
        'testimonial' => 'Testimoni',
        'open' => 'Terbuka',
        'in_review' => 'Ditinjau',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',

        // Projects & Tasks
        'planning' => 'Perencanaan',
        'in_progress' => 'Berjalan',
        'on_hold' => 'Ditunda',
        'cancelled' => 'Dibatalkan',
        'todo' => 'Menunggu',
        'done' => 'Selesai',
        'blocked' => 'Tertahan',
        'requested' => 'Diminta',
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'urgent' => 'Mendesak',
        'brief' => 'Brief',
        'design' => 'Desain',
        'source_code' => 'Kode Sumber',
        'delivery' => 'Serah Terima',
        'reference' => 'Referensi',
        'other' => 'Lainnya',

        // Finance
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'equity' => 'Modal',
        'transfer' => 'Transfer',
        'cash' => 'Tunai',
        'bank' => 'Bank',
        'bank_transfer' => 'Transfer Bank',
        'ewallet' => 'E-Wallet',
        'paid' => 'Lunas',
        'partial' => 'Sebagian',
        'unpaid' => 'Belum Lunas',
        'overdue' => 'Jatuh Tempo',
        'planned' => 'Direncanakan',
        'transferred' => 'Ditransfer',
        'operational' => 'Operasional',
        'project' => 'Proyek',
        'marketing' => 'Pemasaran',
        'payroll' => 'Penggajian',
        'equipment' => 'Perangkat',
        'software' => 'Perangkat Lunak',
        'subscription' => 'Langganan',
        'maintenance' => 'Perawatan',
        'disposed' => 'Dihapusbukukan',

        // Team & Payroll
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'staff' => 'Staf',
        'founder' => 'Founder',
        'full_time' => 'Penuh Waktu',
        'part_time' => 'Paruh Waktu',
        'contract' => 'Kontrak',
        'intern' => 'Magang',
        'resigned' => 'Berhenti',
        'pending' => 'Menunggu',

        // Documents & Brand
        'all' => 'Semua Tim',
        'management' => 'Manajemen',
        'founder_only' => 'Khusus Founder',
        'client' => 'Klien',
        'employee' => 'Karyawan',
        'finance' => 'Keuangan',
        'logo' => 'Logo',
        'color_palette' => 'Palet Warna',
        'typography' => 'Tipografi',
        'guideline' => 'Panduan Brand',
        'template' => 'Template',
        'graphic' => 'Grafis',
    ];

    public static function text(?string $value): string
    {
        $key = strtolower(trim((string) $value));
        if ($key === '') {
            return '-';
        }

        return self::MAP[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }
}
