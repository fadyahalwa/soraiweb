<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BrandAsset;
use App\Models\Client;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectRevision;
use App\Models\ProjectTask;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SoraiwebHubTest extends TestCase
{
    use DatabaseTransactions;

    private function founderUser(): User
    {
        $founder = User::whereHas('role', fn ($q) => $q->where('name', 'founder'))->first();
        $this->assertNotNull($founder, 'Expected seeded founder account in soraiweb_erd');
        return $founder;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders_cleanly(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SORAIWEB');
        $response->assertSee('SORAIWEB Internal');
        $response->assertSee('favicon.svg', false);
        $response->assertSee('_token', false);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'ihcsan2hanafi@gmail.com',
            'password' => 'wrong-password-for-test',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_founder_can_access_all_modules_and_tabs(): void
    {
        $this->actingAs($this->founderUser());

        $urls = [
            '/',
            '/?period=3m',
            '/?period=1m',
            '/keuangan',
            '/keuangan?tab=categories',
            '/keuangan?tab=invoices',
            '/keuangan?tab=payments',
            '/keuangan?tab=debts',
            '/keuangan?tab=budgets',
            '/keuangan?tab=project_finances',
            '/keuangan?tab=capital',
            '/keuangan?tab=reserves',
            '/keuangan?tab=reports',
            '/proyek',
            '/proyek?tab=list',
            '/proyek?tab=members',
            '/proyek?tab=tasks',
            '/proyek?tab=comments',
            '/proyek?tab=revisions',
            '/proyek?tab=files',
            '/proyek?tab=evaluations',
            '/klien',
            '/klien?tab=contacts',
            '/klien?tab=communications',
            '/klien?tab=requests',
            '/klien?tab=services',
            '/klien?tab=proposals',
            '/klien?tab=contracts',
            '/klien?tab=feedback',
            '/pendiri',
            '/pendiri?tab=employees',
            '/pendiri?tab=organization',
            '/pendiri?tab=tasks_split',
            '/pendiri?tab=ownership',
            '/pendiri?tab=distributions',
            '/pendiri?tab=payroll',
            '/pendiri?tab=payroll_history',
            '/dokumen',
            '/dokumen?tab=categories',
            '/brand',
            '/brand?tab=logo',
            '/brand?tab=colors',
            '/brand?tab=typography',
            '/brand?tab=guidelines',
            '/brand?tab=templates',
            '/pengaturan',
            '/pengaturan?tab=account',
            '/pengaturan?tab=users',
            '/pengaturan?tab=roles',
            '/pengaturan?tab=notifications',
        ];

        foreach ($urls as $path) {
            $this->get($path)->assertStatus(200);
        }

        $this->getJson('/cari?q=a')->assertStatus(200);
    }

    public function test_validation_rejects_invalid_transaction_payload(): void
    {
        $this->actingAs($this->founderUser());

        $response = $this->from('/keuangan')->post('/keuangan/transaksi', [
            'account_id' => 1,
            'type' => 'income',
            'category' => 'Uji',
            'amount' => -500,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertRedirect('/keuangan');
        $response->assertSessionHasErrors('amount');
    }

    public function test_client_project_and_operational_workflows(): void
    {
        $founder = $this->founderUser();
        $this->actingAs($founder);

        $this->post('/klien', [
            'name' => 'Test Klien Sementara',
            'client_type' => 'company',
            'status' => 'active',
        ])->assertSessionHas('success');

        $clientId = Client::where('name', 'Test Klien Sementara')->value('id');
        $this->assertNotNull($clientId);

        $this->post('/klien/kontak', [
            'client_id' => $clientId,
            'name' => 'Budi PIC',
            'is_primary' => 1,
        ])->assertSessionHas('success');

        $this->post('/klien/komunikasi', [
            'client_id' => $clientId,
            'channel' => 'meeting',
            'direction' => 'outbound',
            'subject' => 'Kickoff Call',
            'summary' => 'Bahas ruang lingkup landing page.',
            'communicated_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHas('success');

        $this->post('/klien/permintaan', [
            'client_id' => $clientId,
            'request_title' => 'Landing Page Q1',
            'budget_min' => 5000000,
            'budget_max' => 10000000,
        ])->assertSessionHas('success');

        $this->post('/klien/proposal', [
            'client_id' => $clientId,
            'title' => 'Proposal Landing Page',
            'issued_at' => now()->toDateString(),
            'item_description' => 'Desain & Development',
            'quantity' => 1,
            'unit_price' => 7500000,
            'apply_tax' => 1,
        ])->assertSessionHas('success');

        $this->post('/klien/feedback', [
            'client_id' => $clientId,
            'feedback_type' => 'feedback',
            'rating' => 5,
            'subject' => 'Respon cepat',
            'message' => 'Tim sangat responsif.',
        ])->assertSessionHas('success');

        $this->post('/proyek', [
            'client_id' => $clientId,
            'name' => 'Test Proyek Sementara',
            'priority' => 'medium',
            'status' => 'in_progress',
            'deadline' => now()->addDays(14)->toDateString(),
            'budget' => 5000000,
        ])->assertSessionHas('success');

        $project = Project::where('name', 'Test Proyek Sementara')->first();
        $this->assertNotNull($project);

        $empId = Employee::value('id');
        if ($empId) {
            $this->post("/proyek/{$project->id}/anggota", [
                'employee_id' => $empId,
                'project_role' => 'Lead',
            ])->assertSessionHas('success');
        }

        $this->post("/proyek/{$project->id}/tugas", [
            'title' => 'Setup wireframe landing',
            'priority' => 'high',
        ])->assertSessionHas('success');

        $task = ProjectTask::where('title', 'Setup wireframe landing')->first();
        $this->assertNotNull($task);

        $this->post("/tugas/{$task->id}/komentar", [
            'comment' => 'Wireframe selesai ditinjau.',
        ])->assertSessionHas('success');

        $this->patch("/tugas/{$task->id}/status", [
            'status' => 'done',
        ])->assertSessionHas('success');

        $this->assertSame(100, (int) $project->fresh()->progress_percent);

        $this->post("/proyek/{$project->id}/revisi", [
            'description' => 'Ubah warna tombol hero',
        ])->assertSessionHas('success');
        $this->assertSame(1, ProjectRevision::where('project_id', $project->id)->count());

        $this->post("/proyek/{$project->id}/evaluasi", [
            'score' => 92,
            'strengths' => 'Tepat waktu',
        ])->assertSessionHas('success');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Test Proyek Sementara')
            ->assertSee('Fokus Hari Ini')
            ->assertSee('Fokus Utama')
            ->assertSee('Kesehatan Proyek')
            ->assertSee('Mendatang')
            ->assertSee('15 minggu terakhir')
            ->assertSee('Pemasukan &amp; Pengeluaran Bulanan', false);
    }

    public function test_invoice_and_bill_payments_update_status_and_ledger(): void
    {
        $this->actingAs($this->founderUser());

        $this->post('/klien', [
            'name' => 'Klien Finance Test',
            'client_type' => 'company',
            'status' => 'active',
        ])->assertSessionHas('success');
        $clientId = Client::where('name', 'Klien Finance Test')->value('id');

        $this->post('/keuangan/invoice', [
            'client_id' => $clientId,
            'issued_at' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'item_description' => 'Pembuatan Website',
            'quantity' => 1,
            'unit_price' => 2000000,
        ])->assertSessionHas('success');

        $invoice = Invoice::where('client_id', $clientId)->first();
        $this->assertNotNull($invoice);

        $this->post("/keuangan/invoice/{$invoice->id}/bayar", [
            'account_id' => 1,
            'amount' => 2000000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertSessionHas('success');

        $this->assertSame('paid', $invoice->fresh()->status);

        $this->post('/keuangan/vendor', [
            'name' => 'Vendor Cloud Test',
        ])->assertSessionHas('success');
        $vendorId = Vendor::where('name', 'Vendor Cloud Test')->value('id');

        $this->post('/keuangan/tagihan', [
            'vendor_id' => $vendorId,
            'bill_date' => now()->toDateString(),
            'description' => 'Sewa VPS Bulanan',
            'total' => 250000,
        ])->assertSessionHas('success');

        $bill = Bill::where('vendor_id', $vendorId)->first();
        $this->assertNotNull($bill);

        $this->post("/keuangan/tagihan/{$bill->id}/bayar", [
            'account_id' => 1,
            'amount' => 250000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertSessionHas('success');

        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_payroll_brand_settings_and_rbac_guard(): void
    {
        $this->actingAs($this->founderUser());

        $this->post('/pendiri/payroll', [
            'period_start' => '2030-01-01',
            'period_end' => '2030-01-31',
        ])->assertSessionHas('success');

        $payroll = Payroll::where('period_start', '2030-01-01')->first();
        $this->assertNotNull($payroll);

        $detail = PayrollDetail::where('payroll_id', $payroll->id)->first();
        if ($detail && (float) $detail->net_salary > 0) {
            $this->post("/pendiri/payroll/detail/{$detail->id}/bayar", [
                'account_id' => 1,
                'paid_at' => '2030-01-31',
            ])->assertSessionHas('success');
        }

        $this->post('/brand/aset', [
            'name' => 'Template Proposal Test',
            'asset_type' => 'template',
            'version' => '1.0',
            'value_text' => 'Deck proposal resmi',
        ])->assertSessionHas('success');
        $this->assertTrue(BrandAsset::where('name', 'Template Proposal Test')->exists());

        $this->post('/pengaturan/perusahaan', [
            'brand_name' => 'SORAIWEB',
            'legal_name' => 'SORAIWEB Internal Studio',
            'email' => 'hello@soraiweb.test',
        ])->assertSessionHas('success');
        $this->assertSame('hello@soraiweb.test', CompanyProfile::first()?->email);

        $this->post('/pengaturan/permission', [
            'code' => 'test.manage_sample',
            'description' => 'Sample permission for test',
        ])->assertSessionHas('success');
        $perm = Permission::where('code', 'test.manage_sample')->first();
        $this->assertNotNull($perm);

        $staffRole = Role::where('name', 'staff')->firstOrFail();
        $this->post('/pengaturan/hak-akses', [
            'role_id' => $staffRole->id,
            'permission_id' => $perm->id,
        ])->assertSessionHas('success');
        $this->assertTrue($staffRole->fresh()->permissions->contains('id', $perm->id));

        // Verify non-founder staff user gets 403 on founder/admin-only routes
        $staffUser = User::create([
            'role_id' => $staffRole->id,
            'username' => 'staff_test_guard',
            'email' => 'staff_guard@soraiweb.test',
            'password_hash' => Hash::make('secret1234'),
            'full_name' => 'Staff Guard Test',
            'is_active' => true,
        ]);

        $this->actingAs($staffUser);
        $this->get('/pendiri')->assertStatus(403);
        $this->get('/keuangan')->assertStatus(403);
        $this->post('/keuangan/transaksi', [
            'account_id' => 1,
            'type' => 'income',
            'category' => 'Bypass',
            'amount' => 100,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(403);
        $this->post('/pengaturan/perusahaan', [
            'brand_name' => 'Hack',
            'legal_name' => 'Hack',
        ])->assertStatus(403);
        $this->post('/pengaturan/hak-akses', [
            'role_id' => $staffRole->id,
            'permission_id' => $perm->id,
        ])->assertStatus(403);
    }

    public function test_audit_hardening_features(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $founder = $this->founderUser();
        $this->actingAs($founder);

        // Editorial 404 page
        $this->get('/halaman-yang-tidak-ada-xyz')->assertStatus(404)->assertSee('Halaman tidak ditemukan');

        // Client create + 360 JSON + update
        $this->post('/klien', ['name' => 'Audit Klien', 'client_type' => 'company', 'status' => 'active'])->assertSessionHas('success');
        $client = Client::where('name', 'Audit Klien')->firstOrFail();
        $this->getJson("/klien/{$client->id}")->assertStatus(200)->assertJsonPath('name', 'Audit Klien');
        $this->put("/klien/{$client->id}", ['name' => 'Audit Klien Updated', 'client_type' => 'company', 'status' => 'active'])->assertSessionHas('success');
        $this->assertSame('Audit Klien Updated', $client->fresh()->name);

        // Complaint triggers automatic notification to other founders
        $this->post('/klien/feedback', [
            'client_id' => $client->id,
            'feedback_type' => 'complaint',
            'subject' => 'Bug Audit Test',
            'message' => 'Detail komplain untuk tes notifikasi.',
        ])->assertSessionHas('success');

        // Multi-item invoice + overpayment guard + print view
        $this->post('/keuangan/invoice', [
            'client_id' => $client->id,
            'issued_at' => now()->toDateString(),
            'items' => [
                ['description' => 'Desain UI', 'quantity' => 1, 'unit_price' => 1000000],
                ['description' => 'Frontend', 'quantity' => 2, 'unit_price' => 500000],
            ],
        ])->assertSessionHas('success');
        $invoice = Invoice::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals(2000000.0, (float) $invoice->total);
        $this->assertCount(2, $invoice->details);
        $this->get("/keuangan/invoice/{$invoice->id}/cetak")->assertStatus(200)->assertSee($invoice->invoice_number);

        // Overpayment must be rejected
        $this->post("/keuangan/invoice/{$invoice->id}/bayar", [
            'account_id' => 1,
            'amount' => 3000000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertSessionHas('error');
        $this->assertSame('sent', $invoice->fresh()->status);

        // Multi-item proposal + print view
        $this->post('/klien/proposal', [
            'client_id' => $client->id,
            'title' => 'Proposal Multi Audit',
            'issued_at' => now()->toDateString(),
            'items' => [
                ['description' => 'Discovery', 'quantity' => 1, 'unit_price' => 1500000],
                ['description' => 'Build', 'quantity' => 1, 'unit_price' => 3500000],
            ],
        ])->assertSessionHas('success');
        $proposal = \App\Models\Proposal::where('title', 'Proposal Multi Audit')->firstOrFail();
        $this->assertEquals(5000000.0, (float) $proposal->total);
        $this->get("/klien/proposal/{$proposal->id}/cetak")->assertStatus(200)->assertSee($proposal->proposal_number);

        // Payroll bonus/deduction edit recomputes net_salary
        $this->post('/pendiri/payroll', ['period_start' => '2031-02-01', 'period_end' => '2031-02-28'])->assertSessionHas('success');
        $payroll = Payroll::where('period_start', '2031-02-01')->firstOrFail();
        $detail = PayrollDetail::where('payroll_id', $payroll->id)->first();
        if ($detail) {
            $this->patch("/pendiri/payroll/detail/{$detail->id}", [
                'base_salary' => 5000000,
                'bonus' => 750000,
                'deduction' => 250000,
            ])->assertSessionHas('success');
            $this->assertEquals(5500000.0, (float) $detail->fresh()->net_salary);
        }

        // Brand asset edit & delete
        $this->post('/brand/aset', ['name' => 'Aset Audit', 'asset_type' => 'template', 'version' => '1.0'])->assertSessionHas('success');
        $asset = BrandAsset::where('name', 'Aset Audit')->firstOrFail();
        $this->put("/brand/aset/{$asset->id}", ['name' => 'Aset Audit Edit', 'asset_type' => 'template', 'version' => '1.1'])->assertSessionHas('success');
        $this->assertSame('Aset Audit Edit', $asset->fresh()->name);
        $this->delete("/brand/aset/{$asset->id}")->assertSessionHas('success');
        $this->assertFalse(BrandAsset::where('id', $asset->id)->exists());

        // Project edit + task edit + delete
        $this->post('/proyek', ['client_id' => $client->id, 'name' => 'Proyek Audit', 'priority' => 'medium', 'status' => 'planning'])->assertSessionHas('success');
        $project = Project::where('name', 'Proyek Audit')->firstOrFail();
        $this->put("/proyek/{$project->id}", ['name' => 'Proyek Audit Edit', 'priority' => 'high', 'status' => 'in_progress'])->assertSessionHas('success');
        $this->assertSame('Proyek Audit Edit', $project->fresh()->name);
        $this->post("/proyek/{$project->id}/tugas", ['title' => 'Tugas Edit Test', 'priority' => 'low'])->assertSessionHas('success');
        $task = ProjectTask::where('title', 'Tugas Edit Test')->firstOrFail();
        $this->put("/tugas/{$task->id}", ['title' => 'Tugas Sudah Diubah', 'priority' => 'urgent', 'status' => 'done'])->assertSessionHas('success');
        $this->assertSame(100, (int) $project->fresh()->progress_percent);
        $this->delete("/tugas/{$task->id}")->assertSessionHas('success');
        $this->assertFalse(ProjectTask::where('id', $task->id)->exists());

        // Re-draft cancelled profit distribution
        $this->post('/keuangan/transaksi', [
            'account_id' => 1,
            'type' => 'income',
            'category' => 'Audit Income',
            'amount' => 3000000,
            'transaction_date' => '2024-01-15',
        ])->assertSessionHas('success');
        $service = app(\App\Services\ProfitDistributionService::class);
        $service->createDraft('2024-01', $founder->id);
        $dist = \App\Models\ProfitDistribution::where('period_start', '2024-01-01')->firstOrFail();
        $fId = $founder->founderId();
        if ($fId) {
            $service->decideApproval($dist->id, $fId, 'rejected', 'Revisi audit', $founder->id);
            $this->assertSame('cancelled', $dist->fresh()->status);
            $service->createDraft('2024-01', $founder->id);
            $this->assertSame('planned', $dist->fresh()->status);
        }

        // Login rate limiter returns 429 on 6th attempt
        \Illuminate\Support\Facades\Auth::logout();
        \Illuminate\Support\Facades\RateLimiter::clear(request()->ip());
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'throttle@example.com', 'password' => 'bad']);
        }
        $this->post('/login', ['email' => 'throttle@example.com', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_staff_cannot_view_financial_data_or_perform_restricted_mutations(): void
    {
        $founder = $this->founderUser();
        $staffRole = Role::where('name', 'staff')->firstOrFail();

        $client = Client::create([
            'client_code' => 'CLN-SEC-001',
            'client_type' => 'company',
            'name' => 'Klien Privasi Audit',
            'status' => 'active',
        ]);

        Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-SECRET-999',
            'issued_at' => now()->toDateString(),
            'subtotal' => 9000000,
            'discount' => 0,
            'tax_amount' => 0,
            'total' => 9000000,
            'status' => 'sent',
        ]);

        $project = Project::create([
            'client_id' => $client->id,
            'project_code' => 'SRW-SEC-01',
            'name' => 'Proyek Privasi Audit',
            'status' => 'in_progress',
            'priority' => 'medium',
            'progress_percent' => 0,
            'budget' => 1000000,
        ]);

        $founderTask = ProjectTask::create([
            'project_id' => $project->id,
            'created_by' => $founder->id,
            'title' => 'Tugas Milik Founder',
            'status' => 'todo',
            'priority' => 'medium',
            'sort_order' => 1,
        ]);

        $staffUser = User::create([
            'role_id' => $staffRole->id,
            'username' => 'staff_audit_guard',
            'email' => 'staff_audit_guard@soraiweb.test',
            'password_hash' => Hash::make('secret1234'),
            'full_name' => 'Staff Audit Guard',
            'is_active' => true,
        ]);

        $this->actingAs($staffUser);

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Total Saldo Kas')
            ->assertDontSee('Pemasukan &amp; Pengeluaran Bulanan', false);

        $searchRes = $this->getJson('/cari?q=INV-SECRET-999')->assertStatus(200)->json();
        $this->assertSame([], array_values(array_filter($searchRes, fn ($r) => str_starts_with((string) ($r['meta'] ?? ''), 'Invoice'))));

        $this->getJson("/klien/{$client->id}")
            ->assertStatus(200)
            ->assertJsonPath('invoices', []);

        $this->post('/klien', ['name' => 'Bypass Klien', 'client_type' => 'company', 'status' => 'active'])->assertStatus(403);
        $this->post('/proyek', ['client_id' => $client->id, 'name' => 'Bypass Proyek', 'priority' => 'low', 'status' => 'planning'])->assertStatus(403);
        $this->delete("/tugas/{$founderTask->id}")->assertStatus(403);
    }

    public function test_admin_cannot_delete_founder_only_document(): void
    {
        $adminRole = Role::where('name', 'admin')->first();
        if (! $adminRole) {
            $this->markTestSkipped('Role admin tidak tersedia pada database uji.');
        }

        $founder = $this->founderUser();
        $catId = \App\Models\DocumentCategory::value('id') ?? \App\Models\DocumentCategory::create(['name' => 'Audit Legal'])->id;

        $doc = \App\Models\Document::create([
            'category_id' => $catId,
            'uploaded_by' => $founder->id,
            'title' => 'Dokumen Rahasia Founder',
            'version' => '1.0',
            'file_path' => 'storage/documents/nonexistent-audit.pdf',
            'related_type' => 'company',
            'status' => 'active',
            'access_level' => 'founder_only',
        ]);

        $adminUser = User::create([
            'role_id' => $adminRole->id,
            'username' => 'admin_doc_guard',
            'email' => 'admin_doc_guard@soraiweb.test',
            'password_hash' => Hash::make('secret1234'),
            'full_name' => 'Admin Doc Guard',
            'is_active' => true,
        ]);

        $this->actingAs($adminUser)
            ->delete("/dokumen/{$doc->id}")
            ->assertStatus(403);

        $this->assertTrue(\App\Models\Document::where('id', $doc->id)->exists());
    }

    public function test_transaction_reversal_is_idempotent_and_equity_reversal_preserves_pnl(): void
    {
        $founder = $this->founderUser();
        $this->actingAs($founder);

        $finance = app(\App\Services\FinanceService::class);
        $pnlBefore = $finance->profitLossByCategory('2025-05');

        $equityTx = $finance->recordTransaction([
            'account_id' => 1,
            'type' => 'equity',
            'category' => 'Modal Audit Reversal',
            'amount' => 1000000,
            'transaction_date' => '2025-05-10',
            'description' => 'Modal uji reversal',
        ], $founder->id);

        $this->post("/keuangan/transaksi/{$equityTx->id}/koreksi")->assertSessionHas('success');
        $this->post("/keuangan/transaksi/{$equityTx->id}/koreksi")->assertSessionHas('error');

        $reversalTx = \App\Models\Transaction::where('reference_number', 'REV-' . $equityTx->id)->firstOrFail();
        $this->post("/keuangan/transaksi/{$reversalTx->id}/koreksi")->assertSessionHas('error');

        $pnlAfter = $finance->profitLossByCategory(now()->format('Y-m'));
        $this->assertSame(
            $pnlAfter['expense']->where('category_name', \App\Services\FinanceService::EQUITY_REVERSAL_CATEGORY)->count(),
            0
        );
        $this->assertIsFloat($pnlBefore['total_expense']);
    }

    public function test_payroll_guards_against_cancelled_payment_and_invalid_status_transitions(): void
    {
        $this->actingAs($this->founderUser());

        $this->post('/pendiri/payroll', [
            'period_start' => '2032-03-01',
            'period_end' => '2032-03-31',
        ])->assertSessionHas('success');

        $payroll = Payroll::where('period_start', '2032-03-01')->firstOrFail();
        $detail = PayrollDetail::where('payroll_id', $payroll->id)->first();
        if (! $detail) {
            $this->markTestSkipped('Tidak ada karyawan aktif untuk slip payroll uji.');
        }

        // Seeded active employees may have base_salary = 0; set a non-zero slip amount first.
        $this->patch("/pendiri/payroll/detail/{$detail->id}", [
            'base_salary' => 3000000,
            'bonus' => 0,
            'deduction' => 0,
        ])->assertSessionHas('success');

        $this->patch("/pendiri/payroll/{$payroll->id}/status", ['status' => 'paid'])
            ->assertSessionHas('error');
        $this->assertSame('draft', $payroll->fresh()->status);

        $this->patch("/pendiri/payroll/{$payroll->id}/status", ['status' => 'cancelled'])
            ->assertSessionHas('success');

        $this->post("/pendiri/payroll/detail/{$detail->id}/bayar", [
            'account_id' => 1,
            'paid_at' => '2032-03-31',
        ])->assertSessionHas('error');

        $this->assertFalse(\App\Models\PayrollPayment::where('payroll_detail_id', $detail->id)->exists());
    }

    public function test_reserve_allocation_transferred_requires_distinct_accounts(): void
    {
        $this->actingAs($this->founderUser());

        $this->post('/keuangan/cadangan', [
            'period_start' => '2033-01-01',
            'period_end' => '2033-01-31',
            'amount' => 500000,
            'status' => 'transferred',
            'account_id' => 1,
        ])->assertSessionHasErrors('counter_account_id');

        $this->post('/keuangan/cadangan', [
            'period_start' => '2033-01-01',
            'period_end' => '2033-01-31',
            'amount' => 500000,
            'status' => 'transferred',
            'account_id' => 1,
            'counter_account_id' => 1,
        ])->assertSessionHasErrors('counter_account_id');
    }

    public function test_settings_brand_and_documents_render_tab_navigation(): void
    {
        $this->actingAs($this->founderUser());

        $this->get('/pengaturan')->assertStatus(200)->assertSee('?tab=account', false);
        $this->get('/brand')->assertStatus(200)->assertSee('?tab=logo', false);
        $this->get('/dokumen')->assertStatus(200)->assertSee('?tab=categories', false);
        $this->get('/pendiri')->assertStatus(200)->assertSee('?tab=equity', false)->assertSee('?tab=payroll', false);
    }

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $login = $this->get('/login');
        $login->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $this->actingAs($this->founderUser());
        $dash = $this->get('/');
        $dash->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_founder_can_manage_user_lifecycle_and_cannot_lock_self_out(): void
    {
        $founder = $this->founderUser();
        $this->actingAs($founder);

        $staffRole = Role::where('name', 'staff')->firstOrFail();
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $target = User::create([
            'role_id' => $staffRole->id,
            'username' => 'lifecycle_target_tmp',
            'email' => 'lifecycle_target@soraiweb.test',
            'password_hash' => Hash::make('OldPass123!'),
            'full_name' => 'Lifecycle Target',
            'is_active' => true,
        ]);

        // Self-lockout guards
        $this->patch("/pengaturan/pengguna/{$founder->id}", [
            'role_id' => $founder->role_id,
            'is_active' => 0,
        ])->assertSessionHas('error');
        $this->assertTrue((bool) $founder->fresh()->is_active);

        $this->patch("/pengaturan/pengguna/{$founder->id}", [
            'role_id' => $staffRole->id,
            'is_active' => 1,
        ])->assertSessionHas('error');
        $this->assertSame($founder->role_id, $founder->fresh()->role_id);

        // Update role, reset password, deactivate target
        $this->patch("/pengaturan/pengguna/{$target->id}", [
            'role_id' => $adminRole->id,
            'is_active' => 0,
            'new_password' => 'NewPass456!',
        ])->assertSessionHas('success');

        $target->refresh();
        $this->assertSame($adminRole->id, $target->role_id);
        $this->assertFalse((bool) $target->is_active);
        $this->assertTrue(Hash::check('NewPass456!', $target->password_hash));

        // Admin cannot manage users (403)
        $target->update(['is_active' => true]);
        $this->actingAs($target);
        $this->patch("/pengaturan/pengguna/{$founder->id}", [
            'role_id' => $staffRole->id,
            'is_active' => 0,
        ])->assertStatus(403);
    }

    public function test_create_user_command_and_database_seeder(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $exitCreate = \Illuminate\Support\Facades\Artisan::call('sorai:create-user', [
            'email' => 'cli_test_founder@soraiweb.test',
            '--name' => 'CLI Founder',
            '--role' => 'founder',
            '--password' => 'CliSecret123!',
        ]);
        $this->assertSame(0, $exitCreate);

        $created = User::where('email', 'cli_test_founder@soraiweb.test')->firstOrFail();
        $this->assertSame('founder', $created->role?->name);
        $this->assertTrue(Hash::check('CliSecret123!', $created->password_hash));

        $exitReset = \Illuminate\Support\Facades\Artisan::call('sorai:create-user', [
            'email' => 'cli_test_founder@soraiweb.test',
            '--reset-password' => true,
            '--password' => 'ResetSecret999!',
        ]);
        $this->assertSame(0, $exitReset);
        $this->assertTrue(Hash::check('ResetSecret999!', $created->fresh()->password_hash));
    }

    public function test_brand_logo_svg_assets_and_mark_render(): void
    {
        $svgFiles = [
            public_path('favicon.svg'),
            public_path('brand-assets/soraiweb-mark-obsidian.svg'),
            public_path('brand-assets/soraiweb-mark-ivory.svg'),
            public_path('brand-assets/soraiweb-mark-bronze.svg'),
            public_path('brand-assets/soraiweb-lockup-light.svg'),
            public_path('brand-assets/soraiweb-lockup-dark.svg'),
            public_path('brand-assets/soraiweb-pattern-grid.svg'),
        ];

        $masterPath = 'M10.6 26.8A21.4 23.2 0 0 1 53.4 26.8A21.4 19.6 0 0 0 10.6 26.8Z';

        $officialAssets = [
            public_path('brand-assets/soraiweb-logo-official.png'),
            public_path('brand-assets/soraiweb-logo-official.jpg'),
            public_path('brand-assets/soraiweb-logo-trimmed.png'),
        ];
        foreach ($officialAssets as $asset) {
            $this->assertFileExists($asset, "Missing official logo asset: {$asset}");
            $this->assertGreaterThan(0, filesize($asset));
        }

        foreach ($svgFiles as $file) {
            $this->assertFileExists($file, "Missing SVG asset: {$file}");
            $size = filesize($file);
            $this->assertGreaterThan(0, $size);
            $this->assertLessThan(60 * 1024, $size, "SVG exceeds 60 KB budget: {$file}");

            $content = (string) file_get_contents($file);
            $this->assertStringContainsString($masterPath, $content, "Master path missing in {$file}");
            $this->assertDoesNotMatchRegularExpression('/<\s*script\b|javascript\s*:|\bon[a-z]+\s*=|<\s*foreignObject\b/i', $content);

            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($content);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            $this->assertNotFalse($xml, "Invalid XML in SVG asset: {$file}");
            $this->assertSame('svg', $xml->getName(), "Root element must be svg in {$file}");
        }

        $login = $this->get('/login');
        $login->assertStatus(200)
            ->assertSee($masterPath, false)
            ->assertDontSee('>SW<', false);

        $this->actingAs($this->founderUser());

        $this->get('/')
            ->assertStatus(200)
            ->assertSee($masterPath, false)
            ->assertDontSee('>SW<', false);

        $this->get('/brand?tab=identity')
            ->assertStatus(200)
            ->assertSee($masterPath, false)
            ->assertDontSee('>SW<', false);

        $brandLogo = $this->get('/brand?tab=logo');
        $brandLogo->assertStatus(200)
            ->assertSee($masterPath, false)
            ->assertSee('brand-assets/soraiweb-lockup-light.svg', false)
            ->assertSee('brand-assets/soraiweb-lockup-dark.svg', false)
            ->assertSee('brand-assets/soraiweb-mark-obsidian.svg', false)
            ->assertSee('brand-assets/soraiweb-mark-ivory.svg', false)
            ->assertSee('brand-assets/soraiweb-mark-bronze.svg', false)
            ->assertSee('brand-assets/soraiweb-pattern-grid.svg', false)
            ->assertDontSee('>SW<', false);
    }
}
