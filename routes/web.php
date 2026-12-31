<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FounderController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/profil/avatar', [AuthController::class, 'updateAvatar'])->name('profile.avatar');

    Route::get('/cari', [GlobalSearchController::class, 'index'])->name('search.global');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Keuangan & Pembukuan (RBAC: super_admin, founder, admin)
    Route::middleware('finance_access')->prefix('keuangan')->name('finance.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::post('/transaksi', [TransactionController::class, 'store'])->name('transactions.store');
        Route::post('/transaksi/{transaction}/koreksi', [TransactionController::class, 'reverse'])->name('transactions.reverse');
        Route::post('/kategori', [TransactionController::class, 'storeCategory'])->name('categories.store');
        Route::post('/invoice', [TransactionController::class, 'storeInvoice'])->name('invoices.store');
        Route::get('/invoice/{invoice}/cetak', [TransactionController::class, 'printInvoice'])->name('invoices.print');
        Route::post('/invoice/{invoice}/bayar', [TransactionController::class, 'payInvoice'])->name('invoices.pay');
        Route::patch('/invoice/{invoice}/batal', [TransactionController::class, 'cancelInvoice'])->name('invoices.cancel');
        Route::post('/vendor', [TransactionController::class, 'storeVendor'])->name('vendors.store');
        Route::post('/tagihan', [TransactionController::class, 'storeBill'])->name('bills.store');
        Route::post('/tagihan/{bill}/bayar', [TransactionController::class, 'payBill'])->name('bills.pay');
        Route::patch('/tagihan/{bill}/batal', [TransactionController::class, 'cancelBill'])->name('bills.cancel');
        Route::post('/anggaran', [TransactionController::class, 'storeBudget'])->name('budgets.store');
        Route::post('/aset', [TransactionController::class, 'storeAsset'])->name('assets.store');
        Route::post('/cadangan', [TransactionController::class, 'storeReserve'])->name('reserves.store');
    });

    // Layanan Klien & CRM
    Route::prefix('klien')->name('clients.')->group(function () {
        Route::get('/', [ClientController::class, 'index'])->name('index');
        Route::post('/', [ClientController::class, 'store'])->name('store');
        Route::post('/kontak', [ClientController::class, 'storeContact'])->name('contacts.store');
        Route::post('/komunikasi', [ClientController::class, 'storeCommunication'])->name('communications.store');
        Route::post('/permintaan', [ClientController::class, 'storeServiceRequest'])->name('requests.store');
        Route::patch('/permintaan/{serviceRequest}/status', [ClientController::class, 'updateServiceRequestStatus'])->name('requests.status');
        Route::post('/layanan', [ClientController::class, 'storeService'])->name('services.store');
        Route::post('/paket', [ClientController::class, 'storePackage'])->name('packages.store');
        Route::post('/proposal', [ClientController::class, 'storeProposal'])->name('proposals.store');
        Route::get('/proposal/{proposal}/cetak', [ClientController::class, 'printProposal'])->name('proposals.print');
        Route::patch('/proposal/{proposal}/status', [ClientController::class, 'updateProposalStatus'])->name('proposals.status');
        Route::post('/kontrak', [ClientController::class, 'storeContract'])->name('contracts.store');
        Route::post('/feedback', [ClientController::class, 'storeFeedback'])->name('feedback.store');
        Route::patch('/feedback/{feedback}/status', [ClientController::class, 'updateFeedbackStatus'])->name('feedback.status');
        Route::get('/{client}', [ClientController::class, 'show'])->name('show');
        Route::put('/{client}', [ClientController::class, 'update'])->name('update');
    });

    // Proyek & Operasional
    Route::get('/proyek', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/proyek', [ProjectController::class, 'store'])->name('projects.store');
    Route::put('/proyek/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::patch('/proyek/{project}/status', [ProjectController::class, 'updateStatus'])->name('projects.status');
    Route::post('/proyek/{project}/anggota', [ProjectController::class, 'storeMember'])->name('projects.members.store');
    Route::post('/proyek/{project}/tugas', [ProjectController::class, 'storeTask'])->name('projects.tasks.store');
    Route::put('/tugas/{task}', [ProjectController::class, 'updateTask'])->name('tasks.update');
    Route::delete('/tugas/{task}', [ProjectController::class, 'destroyTask'])->name('tasks.destroy');
    Route::patch('/tugas/{task}/status', [ProjectController::class, 'updateTaskStatus'])->name('tasks.status');
    Route::post('/tugas/{task}/komentar', [ProjectController::class, 'storeTaskComment'])->name('tasks.comments.store');
    Route::post('/proyek/{project}/revisi', [ProjectController::class, 'storeRevision'])->name('projects.revisions.store');
    Route::patch('/revisi/{revision}/status', [ProjectController::class, 'updateRevisionStatus'])->name('revisions.status');
    Route::post('/proyek/{project}/file', [ProjectController::class, 'storeFile'])->name('projects.files.store');
    Route::get('/proyek/file/{projectFile}/download', [ProjectController::class, 'downloadFile'])->name('projects.files.download');
    Route::post('/proyek/{project}/evaluasi', [ProjectController::class, 'storeEvaluation'])->name('projects.evaluations.store');

    // Wiki Legal
    Route::get('/dokumen', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/dokumen', [DocumentController::class, 'store'])->name('documents.store');
    Route::post('/dokumen/kategori', [DocumentController::class, 'storeCategory'])->name('documents.categories.store');
    Route::get('/dokumen/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/dokumen/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Brand
    Route::prefix('brand')->name('brand.')->group(function () {
        Route::get('/', [BrandController::class, 'index'])->name('index');
        Route::post('/aset', [BrandController::class, 'storeAsset'])->name('assets.store');
        Route::put('/aset/{brandAsset}', [BrandController::class, 'updateAsset'])->name('assets.update');
        Route::delete('/aset/{brandAsset}', [BrandController::class, 'destroyAsset'])->name('assets.destroy');
        Route::get('/aset/{brandAsset}/download', [BrandController::class, 'downloadAsset'])->name('assets.download');
    });

    // Pengaturan
    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/perusahaan', [SettingsController::class, 'updateCompany'])->name('company.update');
        Route::post('/akun', [SettingsController::class, 'updateAccount'])->name('account.update');
        Route::post('/pengguna', [SettingsController::class, 'storeUser'])->name('users.store');
        Route::patch('/pengguna/{targetUser}', [SettingsController::class, 'updateUser'])->name('users.update');
        Route::post('/permission', [SettingsController::class, 'storePermission'])->name('permissions.store');
        Route::post('/hak-akses', [SettingsController::class, 'togglePermission'])->name('permissions.toggle');
    });

    // Founder & Payroll
    Route::middleware('founder')->prefix('pendiri')->name('founders.')->group(function () {
        Route::get('/', [FounderController::class, 'index'])->name('index');
        Route::post('/laba/draft', [FounderController::class, 'createProfitDraft'])->name('profit.draft');
        Route::post('/laba/{distribution}/persetujuan', [FounderController::class, 'approveProfit'])->name('profit.approve');
        Route::post('/laba/cairkan', [FounderController::class, 'executeProfit'])->name('profit.execute');
        Route::post('/modal', [FounderController::class, 'storeCapital'])->name('capital.store');
        Route::post('/karyawan', [FounderController::class, 'storeEmployee'])->name('employees.store');
        Route::put('/karyawan/{employee}', [FounderController::class, 'updateEmployee'])->name('employees.update');
        Route::post('/divisi', [FounderController::class, 'storeDepartment'])->name('departments.store');
        Route::post('/jabatan', [FounderController::class, 'storePosition'])->name('positions.store');
        Route::post('/payroll', [FounderController::class, 'storePayroll'])->name('payroll.store');
        Route::patch('/payroll/{payroll}/status', [FounderController::class, 'updatePayrollStatus'])->name('payroll.status');
        Route::patch('/payroll/detail/{payrollDetail}', [FounderController::class, 'updatePayrollDetail'])->name('payroll.detail.update');
        Route::post('/payroll/detail/{payrollDetail}/bayar', [FounderController::class, 'payPayrollDetail'])->name('payroll.pay');
    });
});
