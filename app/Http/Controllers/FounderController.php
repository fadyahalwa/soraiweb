<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Founder;
use App\Models\FounderCapital;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\PayrollPayment;
use App\Models\Position;
use App\Models\ProfitDistribution;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use App\Services\PayrollService;
use App\Services\ProfitDistributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use RuntimeException;

class FounderController extends Controller
{
    public function index(Request $request, FinanceService $finance, ProfitDistributionService $profitService): View
    {
        $validTabs = [
            'founders', 'employees', 'organization', 'tasks_split',
            'ownership', 'distributions', 'payroll', 'payroll_history',
        ];
        $tab = (string) $request->query('tab', 'founders');
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'founders';
        }

        $user = $request->user();
        $founderId = $user?->founderId();

        $periods = $profitService->listGroupedByPeriod($founderId);
        $latestPeriod = $periods->first();

        $founders = Founder::with(['employee.user', 'employee.position', 'ownerships'])->orderBy('id')->get();
        $capitalSummary = $founders->map(function (Founder $founder) {
            return [
                'id' => $founder->id,
                'name' => $founder->employee?->user?->full_name ?? 'Founder',
                'total' => (float) FounderCapital::where('founder_id', $founder->id)->sum('amount'),
            ];
        });

        $contributions = FounderCapital::with(['founder.employee.user', 'account'])
            ->orderByDesc('contribution_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $employees = Employee::with(['user.role', 'position.department', 'additionalPositions', 'assignedTasks.project', 'projects'])
            ->orderBy('id')
            ->get();

        return view('founders.index', [
            'activeTab' => $tab,
            'periods' => $periods,
            'latestPeriod' => $latestPeriod,
            'founders' => $founders,
            'capitalSummary' => $capitalSummary,
            'totalCapital' => (float) $capitalSummary->sum('total'),
            'contributions' => $contributions,
            'employees' => $employees,
            'departments' => Department::with('positions')->orderBy('name')->get(),
            'positions' => Position::with('department')->orderBy('title')->get(),
            'roles' => Role::orderBy('id')->get(),
            'payrolls' => Payroll::with(['details.employee.user', 'details.payments', 'creator'])->orderByDesc('period_start')->get(),
            'payrollPayments' => PayrollPayment::with(['detail.employee.user', 'detail.payroll', 'account'])->orderByDesc('paid_at')->orderByDesc('id')->get(),
            'projects' => Project::with('members.user')->orderBy('name')->get(),
            'accounts' => $finance->accountsWithBalances(),
            'currentFounderId' => $founderId,
        ]);
    }

    public function createProfitDraft(Request $request, ProfitDistributionService $profitService): RedirectResponse
    {
        $validated = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ], [
            'period.required' => 'Periode wajib dipilih.',
            'period.regex' => 'Format periode harus YYYY-MM.',
        ]);

        try {
            $result = $profitService->createDraft($validated['period'], (int) $request->user()->id);
            return redirect()->route('founders.index', ['tab' => 'distributions'])->with(
                'success',
                'Draft pembagian laba periode ' . $validated['period'] . ' dibuat (Laba bersih Rp ' .
                number_format($result['net_profit'], 0, ',', '.') . ').'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approveProfit(
        Request $request,
        ProfitDistribution $distribution,
        ProfitDistributionService $profitService
    ): RedirectResponse {
        $founderId = $request->user()->founderId();
        if (! $founderId) {
            return back()->with('error', 'Akun Anda tidak terhubung dengan data pendiri.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $message = $profitService->decideApproval(
                $distribution->id,
                $founderId,
                $validated['decision'],
                $validated['notes'] ?? null,
                (int) $request->user()->id
            );
            return back()->with('success', $message);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function executeProfit(Request $request, ProfitDistributionService $profitService): RedirectResponse
    {
        $validated = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        try {
            $profitService->executePeriod($validated['period'], (int) $request->user()->id);
            return back()->with('success', 'Pembagian laba dan dana cadangan periode ' . $validated['period'] . ' berhasil dicairkan.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeCapital(Request $request, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'founder_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'contribution_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'founder_id.required' => 'Pilih pendiri.',
            'account_id.required' => 'Pilih akun tujuan.',
            'amount.gt' => 'Nominal setoran harus lebih dari 0.',
            'contribution_date.required' => 'Tanggal setoran wajib diisi.',
        ]);

        try {
            $finance->recordFounderCapital($validated, (int) $request->user()->id);
            return redirect()->route('founders.index', ['tab' => 'ownership'])->with('success', 'Setoran modal founder berhasil dicatat ke buku besar.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'employment_type' => ['required', 'in:founder,full_time,part_time,contract,intern'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'hire_date' => ['nullable', 'date'],
        ], [
            'email.unique' => 'Email sudah terdaftar.',
            'password.min' => 'Kata sandi awal minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $baseUsername = preg_replace('/[^a-z0-9_]/', '', strtolower(explode('@', $validated['email'])[0])) ?: 'user';
            $username = $baseUsername;
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $suffix;
                $suffix++;
            }

            $user = User::create([
                'role_id' => (int) $validated['role_id'],
                'username' => $username,
                'email' => $validated['email'],
                'password_hash' => Hash::make($validated['password']),
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            $seq = Employee::count() + 1;
            $code = sprintf('EMP-%03d', $seq);
            while (Employee::where('employee_code', $code)->exists()) {
                $seq++;
                $code = sprintf('EMP-%03d', $seq);
            }

            $emp = Employee::create([
                'user_id' => $user->id,
                'position_id' => $validated['position_id'] ?? null,
                'employee_code' => $code,
                'employment_type' => $validated['employment_type'],
                'base_salary' => $validated['base_salary'],
                'hire_date' => $validated['hire_date'] ?? now()->toDateString(),
                'employment_status' => 'active',
            ]);

            ActivityLogger::log($request->user()->id, 'create_employee', 'employee', $emp->id, "Menambahkan karyawan baru: {$user->full_name} ({$code})");
        });

        return redirect()->route('founders.index', ['tab' => 'employees'])->with('success', 'Data karyawan dan akun login berhasil dibuat.');
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'position_id' => ['nullable', 'exists:positions,id'],
            'employment_type' => ['required', 'in:founder,full_time,part_time,contract,intern'],
            'employment_status' => ['required', 'in:active,inactive,resigned'],
            'base_salary' => ['required', 'numeric', 'min:0'],
        ]);

        $employee->update($validated);
        ActivityLogger::log($request->user()->id, 'update_employee', 'employee', $employee->id, "Memperbarui data karyawan {$employee->employee_code}");

        return redirect()->route('founders.index', ['tab' => 'employees'])->with('success', "Data karyawan {$employee->employee_code} diperbarui.");
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $dept = Department::create($validated);
        ActivityLogger::log($request->user()->id, 'create_department', 'department', $dept->id, "Menambahkan divisi: {$dept->name}");

        return redirect()->route('founders.index', ['tab' => 'organization'])->with('success', "Divisi {$dept->name} ditambahkan.");
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $pos = Position::create($validated);
        ActivityLogger::log($request->user()->id, 'create_position', 'position', $pos->id, "Menambahkan jabatan: {$pos->title}");

        return redirect()->route('founders.index', ['tab' => 'organization'])->with('success', "Jabatan {$pos->title} ditambahkan.");
    }

    public function storePayroll(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payrollService->createPayrollPeriod($validated, (int) $request->user()->id);
            return redirect()->route('founders.index', ['tab' => 'payroll'])->with('success', 'Periode penggajian baru berhasil dibuat.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function updatePayrollStatus(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,approved,paid,cancelled'],
        ]);

        $payroll->update(['status' => $validated['status']]);
        ActivityLogger::log($request->user()->id, 'update_payroll_status', 'payroll', $payroll->id, "Mengubah status payroll #{$payroll->id} menjadi {$validated['status']}");

        return redirect()->route('founders.index', ['tab' => 'payroll'])->with('success', 'Status periode payroll diperbarui.');
    }

    public function updatePayrollDetail(Request $request, PayrollDetail $payrollDetail, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'base_salary' => ['required', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payrollService->updatePayrollDetail($payrollDetail, $validated, (int) $request->user()->id);
            return redirect()->route('founders.index', ['tab' => 'payroll'])->with('success', 'Komponen slip gaji berhasil diperbarui.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function payPayrollDetail(Request $request, PayrollDetail $payrollDetail, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'paid_at' => ['required', 'date'],
        ]);

        try {
            $payrollService->payPayrollDetail($payrollDetail, (int) $validated['account_id'], $validated['paid_at'], (int) $request->user()->id);
            return redirect()->route('founders.index', ['tab' => 'payroll'])->with('success', 'Slip gaji dibayarkan & dicatat ke buku besar.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
