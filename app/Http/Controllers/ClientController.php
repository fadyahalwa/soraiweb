<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\ClientFeedback;
use App\Models\Communication;
use App\Models\CompanyProfile;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\ServiceRequest;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $validTabs = ['clients', 'contacts', 'communications', 'requests', 'services', 'proposals', 'contracts', 'feedback'];
        $tab = (string) $request->query('tab', 'clients');
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'clients';
        }

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Client::withCount('projects')->orderByDesc('created_at');

        if (in_array($status, ['prospect', 'active', 'inactive', 'archived'], true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('client_code', 'like', "%{$search}%");
            });
        }

        return view('clients.index', [
            'activeTab' => $tab,
            'clients' => $query->paginate(20)->withQueryString(),
            'allClients' => Client::orderBy('name')->get(),
            'contacts' => ClientContact::with('client')->orderByDesc('is_primary')->orderBy('name')->get(),
            'communications' => Communication::with(['client', 'contact', 'user'])->orderByDesc('communicated_at')->limit(50)->get(),
            'serviceRequests' => ServiceRequest::with(['client', 'service', 'package'])->orderByDesc('created_at')->get(),
            'services' => Service::with('packages')->orderBy('name')->get(),
            'packages' => ServicePackage::with('service')->orderBy('name')->get(),
            'proposals' => Proposal::with(['client', 'serviceRequest', 'items'])->orderByDesc('issued_at')->orderByDesc('id')->get(),
            'contracts' => Contract::with(['client', 'proposal', 'document'])->orderByDesc('signed_date')->orderByDesc('id')->get(),
            'feedbacks' => ClientFeedback::with(['client', 'project', 'handler'])->orderByDesc('submitted_at')->get(),
            'projects' => Project::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'client_type' => ['required', 'in:individual,company,organization'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'source' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:prospect,active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Nama klien wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $seq = Client::count() + 1;
        $code = sprintf('CLN-%s-%03d', now()->format('Y'), $seq);
        while (Client::where('client_code', $code)->exists()) {
            $seq++;
            $code = sprintf('CLN-%s-%03d', now()->format('Y'), $seq);
        }

        $client = Client::create([
            ...$validated,
            'client_code' => $code,
        ]);

        ActivityLogger::log(
            $request->user()->id,
            'create_client',
            'client',
            $client->id,
            "Menambahkan klien baru: {$client->name} ({$client->client_code})"
        );

        return back()->with('success', "Klien {$client->name} berhasil ditambahkan ({$client->client_code}).");
    }

    public function show(Client $client): JsonResponse
    {
        $client->load([
            'contacts',
            'projects' => fn ($q) => $q->orderByDesc('id')->limit(10),
            'invoices' => fn ($q) => $q->orderByDesc('issued_at')->limit(10),
            'communications' => fn ($q) => $q->orderByDesc('communicated_at')->limit(10),
        ]);

        return response()->json([
            'id' => $client->id,
            'code' => $client->client_code,
            'name' => $client->name,
            'company_name' => $client->company_name,
            'client_type' => $client->client_type,
            'email' => $client->email,
            'phone' => $client->phone,
            'status' => $client->status,
            'notes' => $client->notes,
            'contacts' => $client->contacts,
            'projects' => $client->projects->map(fn ($p) => [
                'name' => $p->name,
                'code' => $p->project_code,
                'status' => $p->status,
                'progress' => (int) $p->progress_percent,
                'url' => route('projects.index', ['selected' => $p->id]),
            ]),
            'invoices' => $client->invoices->map(fn ($i) => [
                'number' => $i->invoice_number,
                'total' => (float) $i->total,
                'status' => $i->status,
            ]),
            'communications' => $client->communications->map(fn ($cm) => [
                'subject' => $cm->subject ?: ucfirst($cm->channel),
                'channel' => $cm->channel,
                'date' => $cm->communicated_at?->format('d M Y'),
            ]),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'client_type' => ['required', 'in:individual,company,organization'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:prospect,active,inactive,archived'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $client->update($validated);
        ActivityLogger::log($request->user()->id, 'update_client', 'client', $client->id, "Memperbarui data klien {$client->client_code}");

        return redirect()->route('clients.index', ['tab' => 'clients'])->with('success', "Data klien {$client->name} diperbarui.");
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:150'],
            'role_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $contact = ClientContact::create([
            ...$validated,
            'is_primary' => (bool) ($validated['is_primary'] ?? false),
        ]);

        ActivityLogger::log($request->user()->id, 'create_client_contact', 'client_contact', $contact->id, "Menambahkan kontak klien: {$contact->name}");

        return redirect()->route('clients.index', ['tab' => 'contacts'])->with('success', "Kontak {$contact->name} berhasil disimpan.");
    }

    public function storeCommunication(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'client_contact_id' => ['nullable', 'exists:client_contacts,id'],
            'channel' => ['required', 'in:email,whatsapp,phone,meeting,other'],
            'direction' => ['required', 'in:inbound,outbound,internal'],
            'subject' => ['nullable', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:2000'],
            'communicated_at' => ['required', 'date'],
            'follow_up_at' => ['nullable', 'date'],
        ]);

        $comm = Communication::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        ActivityLogger::log($request->user()->id, 'create_communication', 'communication', $comm->id, 'Mencatat komunikasi klien: ' . ($comm->subject ?: $comm->channel));

        return redirect()->route('clients.index', ['tab' => 'communications'])->with('success', 'Riwayat komunikasi klien berhasil dicatat.');
    }

    public function storeServiceRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'package_id' => ['nullable', 'exists:service_packages,id'],
            'request_title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0'],
            'desired_deadline' => ['nullable', 'date'],
        ]);

        $reqItem = ServiceRequest::create([
            ...$validated,
            'status' => 'new',
        ]);

        ActivityLogger::log($request->user()->id, 'create_service_request', 'service_request', $reqItem->id, "Permintaan layanan baru: {$reqItem->request_title}");

        return redirect()->route('clients.index', ['tab' => 'requests'])->with('success', "Permintaan layanan '{$reqItem->request_title}' tercatat.");
    }

    public function updateServiceRequestStatus(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,reviewing,quoted,approved,rejected,converted'],
        ]);

        $serviceRequest->update(['status' => $validated['status']]);
        ActivityLogger::log($request->user()->id, 'update_service_request_status', 'service_request', $serviceRequest->id, "Mengubah status permintaan layanan menjadi {$validated['status']}");

        return back()->with('success', 'Status permintaan layanan diperbarui.');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:services,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $service = Service::create([...$validated, 'is_active' => true]);
        ActivityLogger::log($request->user()->id, 'create_service', 'service', $service->id, "Menambahkan layanan: {$service->name}");

        return redirect()->route('clients.index', ['tab' => 'services'])->with('success', "Layanan {$service->name} ditambahkan.");
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'estimated_days' => ['nullable', 'integer', 'min:1'],
        ]);

        $package = ServicePackage::create([...$validated, 'is_active' => true]);
        ActivityLogger::log($request->user()->id, 'create_service_package', 'service_package', $package->id, "Menambahkan paket layanan: {$package->name}");

        return redirect()->route('clients.index', ['tab' => 'services'])->with('success', "Paket {$package->name} ditambahkan.");
    }

    public function storeProposal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'service_request_id' => ['nullable', 'exists:service_requests,id'],
            'title' => ['required', 'string', 'max:180'],
            'issued_at' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'item_description' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'apply_tax' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $proposal = DB::transaction(function () use ($validated) {
            $seq = Proposal::count() + 1;
            $number = sprintf('PRP-%s-%03d', now()->format('Y'), $seq);
            while (Proposal::where('proposal_number', $number)->exists()) {
                $seq++;
                $number = sprintf('PRP-%s-%03d', now()->format('Y'), $seq);
            }

            $items = [];
            if (! empty($validated['items']) && is_array($validated['items'])) {
                foreach ($validated['items'] as $row) {
                    $desc = trim((string) ($row['description'] ?? ''));
                    $q = max(0.01, (float) ($row['quantity'] ?? 1));
                    $u = max(0, (float) ($row['unit_price'] ?? 0));
                    if ($desc !== '') {
                        $items[] = ['description' => $desc, 'quantity' => $q, 'unit_price' => $u, 'line_total' => round($q * $u, 2)];
                    }
                }
            }
            if (empty($items)) {
                $qty = max(0.01, (float) ($validated['quantity'] ?? 1));
                $unit = max(0, (float) ($validated['unit_price'] ?? 0));
                $items[] = ['description' => trim((string) ($validated['item_description'] ?? 'Layanan digital')), 'quantity' => $qty, 'unit_price' => $unit, 'line_total' => round($qty * $unit, 2)];
            }

            $subtotal = round(array_sum(array_column($items, 'line_total')), 2);
            $discount = max(0, min($subtotal, (float) ($validated['discount'] ?? 0)));
            $tax = ! empty($validated['apply_tax']) ? round(($subtotal - $discount) * 0.11, 2) : 0;
            $total = round($subtotal - $discount + $tax, 2);

            $proposal = Proposal::create([
                'client_id' => (int) $validated['client_id'],
                'service_request_id' => $validated['service_request_id'] ?? null,
                'proposal_number' => $number,
                'title' => $validated['title'],
                'issued_at' => $validated['issued_at'],
                'valid_until' => $validated['valid_until'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $tax,
                'total' => $total,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                ProposalItem::create([
                    'proposal_id' => $proposal->id,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);
            }

            return $proposal;
        });

        ActivityLogger::log($request->user()->id, 'create_proposal', 'proposal', $proposal->id, "Membuat proposal {$proposal->proposal_number}");

        return redirect()->route('clients.index', ['tab' => 'proposals'])->with('success', "Proposal {$proposal->proposal_number} berhasil dibuat.");
    }

    public function printProposal(Proposal $proposal): View
    {
        $proposal->load(['client', 'items']);
        return view('clients.proposal-print', [
            'proposal' => $proposal,
            'profile' => CompanyProfile::first(),
        ]);
    }

    public function updateProposalStatus(Request $request, Proposal $proposal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,sent,accepted,rejected,expired'],
        ]);

        $proposal->update(['status' => $validated['status']]);
        ActivityLogger::log($request->user()->id, 'update_proposal_status', 'proposal', $proposal->id, "Mengubah status proposal {$proposal->proposal_number} menjadi {$validated['status']}");

        return back()->with('success', "Status proposal {$proposal->proposal_number} diperbarui.");
    }

    public function storeContract(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'proposal_id' => ['nullable', 'exists:proposals,id'],
            'document_id' => ['nullable', 'exists:documents,id'],
            'title' => ['required', 'string', 'max:180'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'signed_date' => ['nullable', 'date'],
            'contract_value' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:draft,review,active,completed,terminated,expired'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $seq = Contract::count() + 1;
        $number = sprintf('KTR-%s-%03d', now()->format('Y'), $seq);
        while (Contract::where('contract_number', $number)->exists()) {
            $seq++;
            $number = sprintf('KTR-%s-%03d', now()->format('Y'), $seq);
        }

        $contract = Contract::create([...$validated, 'contract_number' => $number]);
        ActivityLogger::log($request->user()->id, 'create_contract', 'contract', $contract->id, "Menambahkan kontrak {$contract->contract_number}");

        return redirect()->route('clients.index', ['tab' => 'contracts'])->with('success', "Kontrak {$contract->contract_number} berhasil disimpan.");
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'feedback_type' => ['required', 'in:feedback,complaint,testimonial'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $fb = ClientFeedback::create([
            ...$validated,
            'handled_by' => $request->user()->id,
            'status' => 'open',
            'submitted_at' => now(),
        ]);

        ActivityLogger::log($request->user()->id, 'create_client_feedback', 'client_feedback', $fb->id, "Mencatat {$fb->feedback_type}: {$fb->subject}");

        if ($fb->feedback_type === 'complaint') {
            NotificationService::notifyFounders(
                'Komplain Klien Baru',
                "Komplain: {$fb->subject}",
                'feedback',
                'client_feedback',
                $fb->id,
                $request->user()->id
            );
        }

        return redirect()->route('clients.index', ['tab' => 'feedback'])->with('success', 'Feedback klien berhasil dicatat.');
    }

    public function updateFeedbackStatus(Request $request, ClientFeedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_review,resolved,closed'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $feedback->update([
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? $feedback->resolution_notes,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
            'handled_by' => $request->user()->id,
        ]);

        ActivityLogger::log($request->user()->id, 'update_feedback_status', 'client_feedback', $feedback->id, "Mengubah status feedback menjadi {$validated['status']}");

        return back()->with('success', 'Status feedback klien diperbarui.');
    }
}
