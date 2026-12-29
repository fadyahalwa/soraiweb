<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Client;
use App\Models\CompanyAsset;
use App\Models\CompanyReserveAllocation;
use App\Models\Founder;
use App\Models\FounderCapital;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectFinance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TransactionController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $validTabs = [
            'summary', 'income', 'expense', 'transactions', 'categories',
            'invoices', 'payments', 'debts', 'budgets', 'project_finances',
            'capital', 'reserves', 'reports',
        ];
        $tab = (string) $request->query('tab', 'summary');
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'summary';
        }

        $month = trim((string) $request->query('month', ''));
        $type = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Transaction::with(['account', 'counterAccount', 'category', 'creator']);

        if ($month !== '' && preg_match('/^(\d{4})-(\d{2})$/', $month, $m) && checkdate((int) $m[2], 1, (int) $m[1])) {
            $start = sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]);
            $end = date('Y-m-d', strtotime($start . ' +1 month'));
            $query->where('transaction_date', '>=', $start)->where('transaction_date', '<', $end);
        } else {
            $month = '';
        }

        if ($tab === 'income') {
            $query->where('transaction_type', 'income');
        } elseif ($tab === 'expense') {
            $query->where('transaction_type', 'expense');
        } elseif (in_array($type, ['income', 'expense', 'equity', 'transfer'], true)) {
            $query->where('transaction_type', $type);
        } else {
            $type = '';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $accounts = $finance->accountsWithBalances();
        $summary = $finance->monthlySummary($month !== '' ? $month : null);

        $invoicesQuery = Invoice::with(['client', 'project', 'payments', 'details'])->orderByDesc('issued_at')->orderByDesc('id');
        if ($search !== '' && $tab === 'invoices') {
            $invoicesQuery->where('invoice_number', 'like', "%{$search}%");
        }

        $invoices = $invoicesQuery->get();
        $bills = Bill::with(['vendor', 'project', 'payments'])->orderByDesc('bill_date')->orderByDesc('id')->get();
        $projectFinances = ProjectFinance::with(['project', 'transaction.category'])->orderByDesc('id')->get();

        $projectSummaries = Project::with(['finances.transaction'])->orderByDesc('id')->get()->map(function (Project $p) {
            $income = (float) $p->finances->where('finance_role', 'project_income')->sum(fn ($f) => (float) ($f->transaction?->amount ?? 0));
            $expense = (float) $p->finances->where('finance_role', 'project_expense')->sum(fn ($f) => (float) ($f->transaction?->amount ?? 0));
            return [
                'project' => $p,
                'income' => $income,
                'expense' => $expense,
                'profit' => $income - $expense,
            ];
        });

        return view('finance.index', [
            'activeTab' => $tab,
            'transactions' => $transactions,
            'accounts' => $accounts,
            'totalCash' => (float) $accounts->sum('current_balance'),
            'summary' => $summary,
            'categories' => TransactionCategory::orderBy('transaction_type')->orderBy('name')->get(),
            'invoices' => $invoices,
            'payments' => Payment::with(['invoice.client', 'account'])->orderByDesc('payment_date')->orderByDesc('id')->get(),
            'vendors' => Vendor::orderBy('name')->get(),
            'bills' => $bills,
            'budgets' => Budget::with(['category', 'project'])->orderByDesc('period_start')->get(),
            'projectFinances' => $projectFinances,
            'projectSummaries' => $projectSummaries,
            'capitalContributions' => FounderCapital::with(['founder.employee.user', 'account'])->orderByDesc('contribution_date')->orderByDesc('id')->get(),
            'founders' => Founder::with('employee.user')->orderBy('id')->get(),
            'reserves' => CompanyReserveAllocation::with('account')->orderByDesc('period_start')->get(),
            'assets' => CompanyAsset::orderByDesc('purchase_date')->orderByDesc('id')->get(),
            'pnl' => $finance->profitLossByCategory($month !== '' ? $month : null),
            'clients' => Client::orderBy('name')->get(),
            'projects' => Project::orderBy('name')->get(),
            'tabCounts' => [
                'invoices' => $invoices->count(),
                'debts' => $bills->whereIn('status', ['unpaid', 'partial'])->count(),
            ],
            'filters' => [
                'month' => $month,
                'type' => $type,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'counter_account_id' => ['nullable', 'integer'],
            'type' => ['required', 'in:income,expense,equity,transfer'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'account_id.required' => 'Akun keuangan wajib dipilih.',
            'type.required' => 'Tipe transaksi wajib dipilih.',
            'category.required' => 'Kategori transaksi wajib diisi.',
            'amount.gt' => 'Nominal harus lebih dari 0.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
        ]);

        try {
            $tx = $finance->recordTransaction($validated, (int) $request->user()->id);
            return back()->with('success', "Transaksi berhasil disimpan ({$tx->reference_number}).");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'transaction_type' => ['required', 'in:income,expense,equity,transfer'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if (TransactionCategory::where('name', $validated['name'])->where('transaction_type', $validated['transaction_type'])->exists()) {
            return back()->with('error', 'Kategori dengan tipe tersebut sudah terdaftar.');
        }

        $cat = TransactionCategory::create([...$validated, 'is_active' => true]);
        ActivityLogger::log($request->user()->id, 'create_transaction_category', 'transaction_category', $cat->id, "Menambahkan kategori transaksi: {$cat->name}");

        return redirect()->route('finance.index', ['tab' => 'categories'])->with('success', "Kategori {$cat->name} berhasil ditambahkan.");
    }

    public function storeInvoice(Request $request, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'invoice_number' => ['nullable', 'string', 'max:50', 'unique:invoices,invoice_number'],
            'issued_at' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'item_description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'apply_tax' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:draft,sent'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $invoice = $finance->createInvoice($validated, (int) $request->user()->id);
            return redirect()->route('finance.index', ['tab' => 'invoices'])->with('success', "Invoice {$invoice->invoice_number} berhasil diterbitkan.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function payInvoice(Request $request, Invoice $invoice, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,bank_transfer,ewallet,other'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $finance->recordInvoicePayment($invoice, $validated, (int) $request->user()->id);
            return redirect()->route('finance.index', ['tab' => 'invoices'])->with('success', "Pembayaran invoice {$invoice->invoice_number} tercatat.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $vendor = Vendor::create($validated);
        ActivityLogger::log($request->user()->id, 'create_vendor', 'vendor', $vendor->id, "Menambahkan vendor: {$vendor->name}");

        return redirect()->route('finance.index', ['tab' => 'debts'])->with('success', "Vendor {$vendor->name} berhasil ditambahkan.");
    }

    public function storeBill(Request $request, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'bill_number' => ['nullable', 'string', 'max:50', 'unique:bills,bill_number'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'total' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $bill = $finance->createBill($validated, (int) $request->user()->id);
            return redirect()->route('finance.index', ['tab' => 'debts'])->with('success', "Tagihan vendor {$bill->bill_number} berhasil dicatat.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function payBill(Request $request, Bill $bill, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_at' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,bank_transfer,ewallet,other'],
        ]);

        try {
            $finance->recordBillPayment($bill, $validated, (int) $request->user()->id);
            return redirect()->route('finance.index', ['tab' => 'debts'])->with('success', "Pembayaran tagihan {$bill->bill_number} tercatat.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:transaction_categories,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:150'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'budget_type' => ['required', 'in:operational,project,marketing,payroll,other'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $budget = Budget::create([...$validated, 'created_by' => $request->user()->id]);
        ActivityLogger::log($request->user()->id, 'create_budget', 'budget', $budget->id, "Menambahkan anggaran: {$budget->name}");

        return redirect()->route('finance.index', ['tab' => 'budgets'])->with('success', "Anggaran {$budget->name} berhasil disimpan.");
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'asset_type' => ['required', 'in:equipment,software,subscription,other'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['required', 'numeric', 'min:0'],
            'current_value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,maintenance,disposed'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $asset = CompanyAsset::create($validated);
        ActivityLogger::log($request->user()->id, 'create_company_asset', 'company_asset', $asset->id, "Menambahkan aset perusahaan: {$asset->name}");

        return redirect()->route('finance.index', ['tab' => 'reserves'])->with('success', "Aset {$asset->name} berhasil ditambahkan.");
    }

    public function storeReserve(Request $request, FinanceService $finance): RedirectResponse
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'account_id' => ['nullable', 'integer'],
            'allocation_date' => ['nullable', 'date'],
            'status' => ['required', 'in:planned,transferred,cancelled'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $finance->createReserveAllocation($validated, (int) $request->user()->id);
            return redirect()->route('finance.index', ['tab' => 'reserves'])->with('success', 'Alokasi dana cadangan berhasil disimpan.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
