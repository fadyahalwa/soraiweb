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
}
