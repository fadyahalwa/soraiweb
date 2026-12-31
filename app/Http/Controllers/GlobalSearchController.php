<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '' || mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $like = '%' . $q . '%';
        $roleName = (string) ($request->user()?->role?->name ?? '');
        $results = [];

        foreach (Project::where('name', 'like', $like)->orWhere('project_code', 'like', $like)->limit(4)->get() as $p) {
            $results[] = [
                'label' => $p->name,
                'meta' => 'Proyek · ' . $p->project_code,
                'url' => route('projects.index', ['selected' => $p->id]),
            ];
        }

        foreach (Client::where('name', 'like', $like)->orWhere('client_code', 'like', $like)->orWhere('company_name', 'like', $like)->limit(4)->get() as $c) {
            $results[] = [
                'label' => $c->name,
                'meta' => 'Klien · ' . $c->client_code,
                'url' => route('clients.index', ['tab' => 'clients', 'q' => $c->client_code]),
            ];
        }

        foreach (ProjectTask::where('title', 'like', $like)->limit(3)->get() as $t) {
            $results[] = [
                'label' => $t->title,
                'meta' => 'Tugas Proyek',
                'url' => route('projects.index', ['tab' => 'tasks', 'selected' => $t->project_id]),
            ];
        }

        if ($request->user()?->hasFinanceAccess()) {
            foreach (Invoice::where('invoice_number', 'like', $like)->limit(3)->get() as $inv) {
                $results[] = [
                    'label' => $inv->invoice_number,
                    'meta' => 'Invoice · Rp ' . number_format((float) $inv->total, 0, ',', '.'),
                    'url' => route('finance.index', ['tab' => 'billing', 'q' => $inv->invoice_number]),
                ];
            }
        }

        $docs = Document::where(function ($query) use ($like) {
            $query->where('title', 'like', $like)->orWhere('document_number', 'like', $like);
        })->limit(5)->get();

        foreach ($docs as $doc) {
            if ($doc->canBeAccessedBy($roleName)) {
                $results[] = [
                    'label' => $doc->title,
                    'meta' => 'Dokumen Legal' . ($doc->document_number ? ' · ' . $doc->document_number : ''),
                    'url' => route('documents.index', ['q' => $doc->title]),
                ];
            }
        }

        if ($request->user()?->isFounder()) {
            foreach (User::where('full_name', 'like', $like)->orWhere('email', 'like', $like)->limit(3)->get() as $u) {
                $results[] = [
                    'label' => $u->full_name,
                    'meta' => 'Anggota Tim · ' . $u->email,
                    'url' => route('founders.index', ['tab' => 'team']),
                ];
            }
        }

        return response()->json(array_slice($results, 0, 10));
    }
}
