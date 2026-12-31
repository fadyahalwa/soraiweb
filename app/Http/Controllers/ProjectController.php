<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectEvaluation;
use App\Models\ProjectFile;
use App\Models\ProjectRevision;
use App\Models\ProjectTask;
use App\Models\Service;
use App\Models\TaskComment;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use App\Support\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $rawTab = (string) $request->query('tab', 'board');
        $tab = $rawTab === 'tasks' ? 'tasks' : 'board';
        $initialViewMode = ($rawTab === 'list' || $request->query('view') === 'list') ? 'list' : 'board';
        $inspectorAlias = ['members' => 'members', 'revisions' => 'revisions', 'files' => 'files', 'evaluations' => 'evaluations'];
        $inspector = (string) $request->query('inspector', $inspectorAlias[$rawTab] ?? 'tasks');
        if (! in_array($inspector, ['tasks', 'members', 'revisions', 'files', 'evaluations'], true)) {
            $inspector = 'tasks';
        }

        if (! in_array($status, ['planning', 'in_progress', 'on_hold', 'review', 'completed', 'cancelled'], true)) {
            $status = '';
        }

        $selectedId = 0;
        $projects = collect();
        $allTasks = collect();
        $allComments = collect();

        if ($tab === 'board') {
            $baseQuery = Project::with([
                'client',
                'service',
                'members.user',
                'tasks' => fn ($q) => $q->with(['assignee.user', 'comments.user', 'parent'])->orderBy('sort_order')->orderBy('id'),
                'revisions.handledByEmployee.user',
                'files.uploader',
                'evaluations.evaluator',
            ])->orderByRaw('deadline IS NULL, deadline ASC')->orderByDesc('id');

            if ($status !== '') {
                $baseQuery->where('status', $status);
            }
            if ($search !== '') {
                $baseQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%");
                });
            }

            $allProjects = $baseQuery->get();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 20;
            $projects = new LengthAwarePaginator(
                $allProjects->forPage($page, $perPage)->values(),
                $allProjects->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $allTasks = $allProjects->flatMap(fn ($p) => $p->tasks->each(fn ($t) => $t->setRelation('project', $p)))->values();

            $selectedId = (int) ($request->session()->get('selected_project') ?: $request->query('selected', 0));
            if ($selectedId > 0 && ! $allProjects->contains('id', $selectedId)) {
                $selectedId = 0;
            }
            if ($selectedId === 0 && $allProjects->isNotEmpty()) {
                $selectedId = (int) $allProjects->first()->id;
            }
        } else {
            $allProjects = Project::orderBy('name')->get(['id', 'name', 'project_code']);
            $allTasks = ProjectTask::with(['project', 'assignee.user', 'parent', 'comments.user'])->orderByRaw('due_date IS NULL, due_date ASC')->orderByDesc('id')->get();
            $allComments = TaskComment::with(['task.project', 'user'])->orderByDesc('created_at')->limit(30)->get();
        }

        return view('projects.index', [
            'canManageProjects' => (bool) ($request->user()?->hasFinanceAccess() || $request->user()?->hasPermission('projects.manage')),
            'allProjects' => $allProjects,
            'projects' => $projects,
            'selectedProjectId' => $selectedId,
            'activeTab' => $tab,
            'initialViewMode' => $initialViewMode,
            'initialInspectorTab' => $inspector,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'client_code']),
            'services' => Service::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'employees' => Employee::with(['user', 'position'])->where('employment_status', 'active')->orderBy('id')->get(),
            'clientContacts' => ClientContact::with('client')->orderBy('name')->get(),
            'allTasks' => $allTasks,
            'allComments' => $allComments,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }
    private function ensureCanManageProjects(Request $request): void
    {
        $user = $request->user();
        if (! $user || (! $user->hasFinanceAccess() && ! $user->hasPermission('projects.manage'))) {
            abort(403, 'Anda tidak memiliki izin mengelola proyek ini.');
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManageProjects($request);

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'name' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:planning,in_progress,on_hold,review,completed'],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'client_id.required' => 'Pilih klien terlebih dahulu.',
            'name.required' => 'Nama proyek wajib diisi.',
        ]);

        $project = CodeGenerator::createWithUniqueCode(
            Project::class,
            'project_code',
            fn (int $seq) => sprintf('SRW-%s-%02d', now()->format('Y'), $seq),
            fn (string $code) => Project::create([
                ...$validated,
                'project_code' => $code,
                'budget' => $validated['budget'] ?? 0,
                'progress_percent' => $validated['status'] === 'completed' ? 100 : 0,
                'completed_at' => $validated['status'] === 'completed' ? now() : null,
            ])
        );

        ActivityLogger::log(
            $request->user()->id,
            'create_project',
            'project',
            $project->id,
            "Membuat proyek baru: {$project->name} ({$project->project_code})"
        );

        return redirect()
            ->route('projects.index', ['selected' => $project->id])
            ->with('success', "Proyek {$project->name} berhasil dibuat ({$project->project_code}).");
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->ensureCanManageProjects($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:planning,in_progress,on_hold,review,completed,cancelled'],
            'deadline' => ['nullable', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = $project->completed_at ?? now();
            $validated['progress_percent'] = 100;
        }

        $project->update($validated);
        ActivityLogger::log($request->user()->id, 'update_project', 'project', $project->id, "Memperbarui proyek {$project->project_code}");

        return back()->with('selected_project', $project->id)->with('success', "Proyek {$project->project_code} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Project $project): RedirectResponse
    {
        $this->ensureCanManageProjects($request);

        $validated = $request->validate([
            'status' => ['required', 'in:planning,in_progress,on_hold,review,completed,cancelled'],
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'completed') {
            $updates['completed_at'] = now();
            $updates['progress_percent'] = 100;
        }

        $project->update($updates);

        ActivityLogger::log(
            $request->user()->id,
            'update_project_status',
            'project',
            $project->id,
            "Mengubah status proyek {$project->project_code} menjadi {$validated['status']}"
        );

        return back()
            ->with('selected_project', $project->id)
            ->with('success', "Status proyek {$project->project_code} diperbarui.");
    }

    public function storeMember(Request $request, Project $project): RedirectResponse
    {
        $this->ensureCanManageProjects($request);

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'project_role' => ['required', 'string', 'max:100'],
        ]);

        DB::table('project_members')->updateOrInsert(
            ['project_id' => $project->id, 'employee_id' => (int) $validated['employee_id']],
            ['project_role' => $validated['project_role'], 'assigned_at' => now()]
        );

        ActivityLogger::log(
            $request->user()->id,
            'assign_project_member',
            'project',
            $project->id,
            "Menugaskan anggota sebagai {$validated['project_role']} pada {$project->project_code}"
        );

        return back()
            ->with('selected_project', $project->id)
            ->with('success', "Anggota tim ditambahkan ke {$project->project_code}.");
    }

    public function storeTask(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'due_date' => ['nullable', 'date'],
            'parent_task_id' => ['nullable', 'exists:project_tasks,id'],
            'assigned_to' => ['nullable', 'exists:employees,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
        ]);

        $task = ProjectTask::create([
            'project_id' => $project->id,
            'parent_task_id' => $validated['parent_task_id'] ?? null,
            'assigned_to' => $validated['assigned_to'] ?? null,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'todo',
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'sort_order' => (int) $project->tasks()->max('sort_order') + 1,
        ]);

        $this->recalculateProgress($project);

        if (! empty($validated['assigned_to'])) {
            $assigneeUserId = Employee::where('id', (int) $validated['assigned_to'])->value('user_id');
            if ($assigneeUserId && (int) $assigneeUserId !== (int) $request->user()->id) {
                NotificationService::notify(
                    (int) $assigneeUserId,
                    'Tugas Baru Ditugaskan',
                    "Anda ditugaskan pada '{$task->title}' ({$project->project_code}).",
                    'task',
                    'project_task',
                    $task->id
                );
            }
        }

        ActivityLogger::log(
            $request->user()->id,
            'create_task',
            'project_task',
            $task->id,
            "Menambahkan tugas '{$task->title}' pada {$project->project_code}"
        );

        return back()
            ->with('selected_project', $project->id)
            ->with('success', "Tugas '{$task->title}' ditambahkan ke {$project->project_code}.");
    }

    public function updateTask(Request $request, ProjectTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['required', 'in:todo,in_progress,review,done,blocked'],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'exists:employees,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['completed_at'] = $validated['status'] === 'done' ? ($task->completed_at ?? now()) : null;
        $task->update($validated);
        if ($task->project) {
            $this->recalculateProgress($task->project);
        }

        ActivityLogger::log($request->user()->id, 'update_task', 'project_task', $task->id, "Memperbarui tugas '{$task->title}'");

        return back()->with('selected_project', $task->project_id)->with('success', "Tugas '{$task->title}' diperbarui.");
    }

    public function destroyTask(Request $request, ProjectTask $task): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->hasFinanceAccess() && ! $user->hasPermission('projects.manage') && (int) $task->created_by !== (int) $user->id)) {
            abort(403, 'Anda tidak memiliki izin menghapus tugas ini.');
        }

        $project = $task->project;
        $title = $task->title;
        $id = $task->id;
        $task->delete();

        if ($project) {
            $this->recalculateProgress($project);
        }

        ActivityLogger::log($request->user()->id, 'delete_task', 'project_task', $id, "Menghapus tugas '{$title}'");

        return back()->with('success', "Tugas '{$title}' dihapus.");
    }

    public function updateTaskStatus(Request $request, ProjectTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,review,done,blocked'],
        ]);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'done' ? now() : null,
        ]);

        $project = $task->project;
        if ($project) {
            $this->recalculateProgress($project);
        }

        ActivityLogger::log(
            $request->user()->id,
            'update_task_status',
            'project_task',
            $task->id,
            "Mengubah status tugas '{$task->title}' menjadi {$validated['status']}"
        );

        return back()
            ->with('selected_project', $task->project_id)
            ->with('success', "Status tugas diperbarui menjadi {$validated['status']}.");
    }

    public function storeTaskComment(Request $request, ProjectTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ], [
            'comment.required' => 'Isi komentar tidak boleh kosong.',
        ]);

        TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
        ]);

        ActivityLogger::log(
            $request->user()->id,
            'comment_task',
            'project_task',
            $task->id,
            "Menambahkan komentar pada tugas '{$task->title}'"
        );

        return back()
            ->with('selected_project', $task->project_id)
            ->with('success', 'Komentar tugas berhasil disimpan.');
    }

    public function storeRevision(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'requested_by_client_contact_id' => ['nullable', 'exists:client_contacts,id'],
            'handled_by_employee_id' => ['nullable', 'exists:employees,id'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $revision = DB::transaction(function () use ($project, $validated) {
            $nextNumber = (int) ProjectRevision::where('project_id', $project->id)->max('revision_number') + 1;

            return ProjectRevision::create([
                'project_id' => $project->id,
                'requested_by_client_contact_id' => $validated['requested_by_client_contact_id'] ?? null,
                'handled_by_employee_id' => $validated['handled_by_employee_id'] ?? null,
                'revision_number' => $nextNumber,
                'description' => $validated['description'],
                'status' => 'requested',
                'requested_at' => now(),
            ]);
        });

        ActivityLogger::log(
            $request->user()->id,
            'create_revision',
            'project_revision',
            $revision->id,
            "Mencatat revisi #{$revision->revision_number} pada {$project->project_code}"
        );

        return redirect()->route('projects.index', ['selected' => $project->id, 'inspector' => 'revisions'])->with('success', "Revisi #{$revision->revision_number} berhasil dicatat.");
    }

    public function updateRevisionStatus(Request $request, ProjectRevision $revision): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:requested,in_progress,completed,rejected'],
        ]);

        $revision->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        ActivityLogger::log(
            $request->user()->id,
            'update_revision_status',
            'project_revision',
            $revision->id,
            "Mengubah status revisi #{$revision->revision_number} menjadi {$validated['status']}"
        );

        return back()->with('success', "Status revisi #{$revision->revision_number} diperbarui.");
    }

    public function storeFile(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'file_category' => ['required', 'in:brief,design,source_code,delivery,reference,other'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,zip,fig,svg', 'max:20480'],
        ]);

        $file = $request->file('file');
        CodeGenerator::assertSafeSvg($file);
        $storageDir = storage_path('project_files');
        File::ensureDirectoryExists($storageDir);

        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $storedName = bin2hex(random_bytes(20)) . '.' . $ext;
        $mime = $file->getMimeType();
        $size = $file->getSize();
        $file->move($storageDir, $storedName);

        $record = ProjectFile::create([
            'project_id' => $project->id,
            'uploaded_by' => $request->user()->id,
            'file_name' => $originalName,
            'file_path' => 'storage/project_files/' . $storedName,
            'mime_type' => $mime,
            'file_size' => $size,
            'file_category' => $validated['file_category'],
            'uploaded_at' => now(),
        ]);

        ActivityLogger::log($request->user()->id, 'upload_project_file', 'project_file', $record->id, "Mengunggah file {$originalName} ke {$project->project_code}");

        return redirect()->route('projects.index', ['selected' => $project->id, 'inspector' => 'files'])->with('success', "File '{$originalName}' berhasil diunggah.");
    }

    public function downloadFile(Request $request, ProjectFile $projectFile): BinaryFileResponse
    {
        $user = $request->user();
        $canDownload = $user?->hasFinanceAccess();
        if (! $canDownload) {
            $employeeId = $user?->employee?->id;
            $canDownload = $employeeId && DB::table('project_members')
                ->where('project_id', $projectFile->project_id)
                ->where('employee_id', $employeeId)
                ->exists();
        }
        if (! $canDownload) {
            abort(403, 'Anda tidak memiliki akses ke file proyek ini.');
        }

        $storageRoot = realpath(storage_path('project_files'));
        $fullPath = realpath(base_path(ltrim((string) $projectFile->file_path, '/\\')));

        if (! $storageRoot || ! $fullPath || ! str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
            abort(404, 'File proyek tidak tersedia di server.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) ?: 'bin';
        return response()->download($fullPath, 'proyek-file-' . $projectFile->id . '.' . $ext, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeEvaluation(Request $request, Project $project): RedirectResponse
    {
        $this->ensureCanManageProjects($request);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'strengths' => ['nullable', 'string', 'max:2000'],
            'issues' => ['nullable', 'string', 'max:2000'],
            'lessons_learned' => ['nullable', 'string', 'max:2000'],
        ]);

        $eval = ProjectEvaluation::create([
            'project_id' => $project->id,
            'evaluated_by' => $request->user()->id,
            'score' => $validated['score'],
            'strengths' => $validated['strengths'] ?? null,
            'issues' => $validated['issues'] ?? null,
            'lessons_learned' => $validated['lessons_learned'] ?? null,
            'evaluated_at' => now(),
        ]);

        ActivityLogger::log($request->user()->id, 'create_project_evaluation', 'project_evaluation', $eval->id, "Mencatat evaluasi proyek {$project->project_code} (skor {$eval->score})");

        return redirect()->route('projects.index', ['selected' => $project->id, 'inspector' => 'evaluations'])->with('success', "Evaluasi proyek {$project->project_code} berhasil disimpan.");
    }

    private function recalculateProgress(Project $project): void
    {
        $total = $project->tasks()->count();
        if ($total === 0) {
            return;
        }
        $done = $project->tasks()->where('status', 'done')->count();
        $project->update([
            'progress_percent' => (int) round(($done / $total) * 100),
        ]);
    }
}
