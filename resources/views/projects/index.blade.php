@extends('layouts.app')

@section('title', 'Proyek & Operasional')

@section('content')
    @php
        $kanbanColumns = [
            ['key' => 'planning', 'label' => 'Perencanaan', 'badge' => 'border-[#617c96] text-[#466482] dark:border-[#9ec2e6] dark:text-[#d6e4f2]'],
            ['key' => 'in_progress', 'label' => 'Berjalan', 'badge' => 'border-[#204b75] text-[#204b75] dark:border-[#ffe885] dark:text-[#ffe885]'],
            ['key' => 'review', 'label' => 'Review', 'badge' => 'border-[#854d0e] text-[#854d0e] dark:border-[#ffe082] dark:text-[#ffe082]'],
            ['key' => 'completed', 'label' => 'Selesai', 'badge' => 'border-[#1f6b48] text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]'],
        ];

        $projectsPayload = $activeTab === 'board' ? $allProjects->map(function ($p) {
            return [
                'id' => $p->id,
                'code' => $p->project_code,
                'name' => $p->name,
                'client' => $p->client?->name ?? '-',
                'service' => $p->service?->name ?? '-',
                'status' => $p->status,
                'priority' => $p->priority,
                'progress' => (int) $p->progress_percent,
                'budget' => (float) $p->budget,
                'start_date' => $p->start_date?->format('d M Y') ?? '-',
                'deadline' => $p->deadline?->format('d M Y') ?? '-',
                'deadline_raw' => $p->deadline?->format('Y-m-d') ?? '',
                'description' => $p->description ?: '',
                'update_url' => route('projects.update', $p),
                'status_url' => route('projects.status', $p),
                'task_store_url' => route('projects.tasks.store', $p),
                'member_store_url' => route('projects.members.store', $p),
                'revision_store_url' => route('projects.revisions.store', $p),
                'file_store_url' => route('projects.files.store', $p),
                'evaluation_store_url' => route('projects.evaluations.store', $p),
                'members' => $p->members->map(fn ($e) => [
                    'id' => $e->id,
                    'name' => $e->user?->full_name ?? $e->employee_code,
                    'role' => $e->pivot->project_role ?: 'Anggota',
                ])->values(),
                'tasks' => $p->tasks->map(fn ($t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'status' => $t->status,
                    'priority' => $t->priority,
                    'due_date' => $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d M Y') : null,
                    'due_date_raw' => $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('Y-m-d') : '',
                    'assignee_name' => $t->assignee?->user?->full_name ?? 'Belum ditugaskan',
                    'status_url' => route('tasks.status', $t),
                    'update_url' => route('tasks.update', $t),
                    'delete_url' => route('tasks.destroy', $t),
                    'comment_store_url' => route('tasks.comments.store', $t),
                    'comments' => $t->comments->map(fn ($c) => [
                        'user' => $c->user?->full_name ?? 'Sistem',
                        'comment' => $c->comment,
                        'date' => $c->created_at?->format('d M H:i'),
                    ])->values(),
                ])->values(),
                'revisions' => $p->revisions->sortByDesc('revision_number')->map(fn ($r) => [
                    'id' => $r->id,
                    'number' => $r->revision_number,
                    'description' => $r->description,
                    'status' => $r->status,
                    'handler' => $r->handledByEmployee?->user?->full_name ?? '-',
                    'status_url' => route('revisions.status', $r),
                ])->values(),
                'files' => $p->files->map(fn ($f) => [
                    'id' => $f->id,
                    'name' => $f->file_name,
                    'category' => \App\Support\UiLabel::text($f->file_category),
                    'uploader' => $f->uploader?->full_name ?? '-',
                    'download_url' => route('projects.files.download', $f),
                ])->values(),
                'evaluations' => $p->evaluations->map(fn ($ev) => [
                    'id' => $ev->id,
                    'score' => number_format((float) $ev->score, 0),
                    'strengths' => $ev->strengths,
                    'issues' => $ev->issues,
                    'lessons_learned' => $ev->lessons_learned,
                    'evaluator' => $ev->evaluator?->full_name ?? '-',
                ])->values(),
            ];
        })->values() : collect();

        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]';
    @endphp

    <div
        x-data="{
            showCreate: {{ $errors->has('client_id') || $errors->has('name') ? 'true' : 'false' }},
            editProjModal: false, editProjUrl: '', editProjName: '', editProjPriority: 'medium', editProjStatus: 'planning', editProjDeadline: '', editProjBudget: 0, editProjDesc: '',
            openEditProject() {
                if (!this.selected) return;
                this.editProjUrl = this.selected.update_url;
                this.editProjName = this.selected.name;
                this.editProjPriority = this.selected.priority;
                this.editProjStatus = this.selected.status;
                this.editProjDeadline = this.selected.deadline_raw;
                this.editProjBudget = this.selected.budget;
                this.editProjDesc = this.selected.description;
                this.editProjModal = true;
            },
            editTaskModal: false, editTaskUrl: '', editTaskTitle: '', editTaskPriority: 'medium', editTaskStatus: 'todo', editTaskDue: '',
            memberModal: false, memberProjUrl: '',
            taskModal: false, taskProjUrl: '',
            commentModal: false, commentTaskUrl: '',
            revModal: false, revProjUrl: '',
            fileModal: false, fileProjUrl: '',
            evalModal: false, evalProjUrl: '',
            projects: @js($projectsPayload),
            selectedId: {{ $selectedProjectId }},
            viewMode: '{{ $initialViewMode }}',
            inspector: '{{ $initialInspectorTab }}',
            openComments: null,
            firstProjId: {{ $allProjects->first()?->id ?? 0 }},
            drawerOpen: false,
            get selected() {
                return this.projects.find(p => p.id === this.selectedId) || this.projects[0] || null;
            },
            selectProject(id) {
                this.selectedId = id;
                if (window.innerWidth < 1280) this.drawerOpen = true;
            },
            fmtRp(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(val || 0));
            }
        }"
        @keydown.escape.window="drawerOpen = false"
        class="space-y-6"
    >
        <section class="flex flex-wrap items-end justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div class="flex flex-wrap items-end gap-6 sm:gap-10">
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Operasional Studio</p>
                    <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Proyek &amp; Operasional</h1>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Tanggal Hari Ini</p>
                    <p class="font-editorial mt-0.5 text-2xl leading-none italic text-[#336699] dark:text-[#ffe885]">{{ now()->translatedFormat('d M Y') }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($activeTab === 'board')
                    <div class="inline-flex rounded-[4px] border border-[#617c96] p-0.5 dark:border-[#9ec2e6]" role="group" aria-label="Tampilan proyek">
                        <button type="button" @click="viewMode = 'board'" :aria-pressed="(viewMode === 'board').toString()" :class="viewMode === 'board' ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]' : 'text-[#336699] dark:text-[#fff6ca]'" class="min-h-[40px] rounded-[2px] px-3.5 text-xs font-semibold">Board</button>
                        <button type="button" @click="viewMode = 'list'" :aria-pressed="(viewMode === 'list').toString()" :class="viewMode === 'list' ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]' : 'text-[#336699] dark:text-[#fff6ca]'" class="min-h-[40px] rounded-[2px] px-3.5 text-xs font-semibold">Daftar</button>
                    </div>
                @elseif ($activeTab === 'tasks' && $allProjects->isNotEmpty())
                    <button type="button" @click="taskProjUrl = '{{ route('projects.tasks.store', $allProjects->first()) }}'; taskModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Tambah Tugas</button>
                    @if ($allTasks->isNotEmpty())
                        <button type="button" @click="commentTaskUrl = '{{ route('tasks.comments.store', $allTasks->first()) }}'; commentModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-4 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Komentar</button>
                    @endif
                @endif
                @if ($canManageProjects ?? true)
                <button
                    type="button"
                    @click="showCreate = !showCreate"
                    class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]"
                >
                    <span x-text="showCreate ? 'Tutup Form' : '+ Buat Proyek'">+ Buat Proyek</span>
                </button>
                @endif
            </div>
        </section>

        {{-- Collapsible Create Project Form --}}
        <form x-show="showCreate" x-cloak action="{{ route('projects.store') }}" method="POST" class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
            @csrf
            <h2 class="font-heading mb-4 text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Buat Proyek Baru</h2>
            @if ($clients->isEmpty())
                <p class="text-sm text-[#a62b2b] dark:text-[#ffe0e0]">Tambahkan klien terlebih dahulu di halaman <a href="{{ route('clients.index') }}" class="underline">Layanan Klien &amp; CRM</a>.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div><label for="prj-client" class="{{ $labelCls }}">Klien</label><select id="prj-client" name="client_id" required class="{{ $inputCls }}">@foreach ($clients as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->client_code }})</option>@endforeach</select></div>
                    <div><label for="prj-name" class="{{ $labelCls }}">Nama Proyek</label><input id="prj-name" name="name" type="text" required placeholder="Website Company Profile" class="{{ $inputCls }}"></div>
                    <div><label for="prj-service" class="{{ $labelCls }}">Layanan</label><select id="prj-service" name="service_id" class="{{ $inputCls }}"><option value="">Opsional</option>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div><label for="prj-new-status" class="{{ $labelCls }}">Status Awal</label><select id="prj-new-status" name="status" required class="{{ $inputCls }}"><option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="review">Review</option><option value="on_hold">Ditunda</option><option value="completed">Selesai</option></select></div>
                    <div><label for="prj-priority" class="{{ $labelCls }}">Prioritas</label><select id="prj-priority" name="priority" required class="{{ $inputCls }}"><option value="low">Rendah</option><option value="medium" selected>Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                    <div><label for="prj-deadline" class="{{ $labelCls }}">Deadline</label><input id="prj-deadline" name="deadline" type="date" class="{{ $inputCls }}"></div>
                    <div><label for="prj-budget" class="{{ $labelCls }}">Anggaran (Rp)</label><input id="prj-budget" name="budget" type="number" min="0" step="0.01" placeholder="0" class="{{ $inputCls }}"></div>
                    <div class="flex items-end"><button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Proyek</button></div>
                </div>
            @endif
        </form>

        @if ($activeTab === 'board')
            <form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="view" :value="viewMode">
                <div>
                    <label for="prj-filter-status" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Status</label>
                    <select id="prj-filter-status" name="status" class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]">
                        <option value="">Semua status</option>
                        @foreach (['planning' => 'Perencanaan', 'in_progress' => 'Berjalan', 'on_hold' => 'Ditunda', 'review' => 'Review', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $sv => $sl)
                            <option value="{{ $sv }}" @selected($filters['status'] === $sv)>{{ $sl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[200px] flex-1">
                    <label for="prj-filter-q" class="mb-1 block text-[11px] font-semibold text-[#466482] uppercase dark:text-[#d6e4f2]">Cari Proyek</label>
                    <input id="prj-filter-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama atau kode proyek..." class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                </div>
                <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Terapkan</button>
            </form>
        @endif

        @if ($activeTab === 'board')
            @if ($allProjects->isEmpty())
                <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] px-6 py-14 text-center dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                    <p class="text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Belum ada proyek terdaftar.</p>
                    <button type="button" @click="showCreate = true" class="mt-4 min-h-[40px] rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">+ Buat Proyek Pertama</button>
                </div>
            @else
                <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-12">
                    <div class="min-w-0 xl:col-span-8">
                        <div x-show="viewMode === 'board'">
                            <div class="overflow-x-auto pb-2">
                                <div class="grid min-w-[660px] grid-cols-4 divide-x divide-[#dfd295] rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] xl:min-w-0 dark:divide-[#4b79a6] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                                    @foreach ($kanbanColumns as $col)
                                        @php $colProjects = $allProjects->where('status', $col['key']); @endphp
                                        <div class="min-h-[340px] min-w-0 p-2.5">
                                            <div class="mb-3 flex items-center justify-between px-1">
                                                <span class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">{{ $col['label'] }}</span>
                                                <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold tabular-nums {{ $col['badge'] }}">{{ $colProjects->count() }}</span>
                                            </div>
                                            <div class="space-y-2.5">
                                                @forelse ($colProjects as $p)
                                                    <button
                                                        type="button"
                                                        data-no-press
                                                        @click="selectProject({{ $p->id }})"
                                                        :class="selected && selected.id === {{ $p->id }}
                                                            ? 'border-[#336699] bg-[#336699] text-[#fff6ca] dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                                                            : 'border-[#dfd295] bg-[#fff6ca] text-[#336699] hover:border-[#617c96] dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#fff6ca] dark:hover:border-[#9ec2e6]'"
                                                        class="w-full rounded-[4px] border p-3 text-left transition-colors duration-150"
                                                    >
                                                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                                                            <span :class="selected && selected.id === {{ $p->id }} ? 'text-[#ffe885] dark:text-[#204b75]' : 'text-[#466482] dark:text-[#d6e4f2]'" class="text-[11px] font-semibold whitespace-nowrap tabular-nums">{{ $p->project_code }}</span>
                                                            <span class="text-[10px] font-semibold uppercase opacity-80">{{ \App\Support\UiLabel::text($p->priority) }}</span>
                                                        </div>
                                                        <p class="font-heading mt-1.5 text-sm leading-snug font-medium">{{ $p->name }}</p>
                                                        <div class="mt-3 flex items-center justify-between gap-2 text-[11px]">
                                                            <span class="truncate opacity-80">{{ $p->client?->name ?? '-' }}</span>
                                                            <span class="shrink-0 font-semibold tabular-nums">{{ (int) $p->progress_percent }}%</span>
                                                        </div>
                                                    </button>
                                                @empty
                                                    <p class="px-1 py-4 text-xs text-[#466482] dark:text-[#d6e4f2]">Kosong</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div x-show="viewMode === 'list'" x-cloak>
                            <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b border-[#dfd295] text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:text-[#d6e4f2]">
                                            <tr><th class="px-4 py-3">Proyek</th><th class="px-4 py-3">Klien</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3 text-right">Progres</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                            @foreach ($projects as $project)
                                                <tr @click="selectProject({{ $project->id }})" class="cursor-pointer hover:bg-[#fff6ca] dark:hover:bg-[#336699]">
                                                    <td class="px-4 py-3 font-medium">{{ $project->name }}</td>
                                                    <td class="px-4 py-3 opacity-85">{{ $project->client?->name ?? '-' }}</td>
                                                    <td class="px-4 py-3 text-xs font-semibold tabular-nums">{{ $project->project_code }}</td>
                                                    <td class="px-4 py-3 text-xs tabular-nums">{{ $project->deadline?->format('d M Y') ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-right text-xs font-semibold tabular-nums">{{ (int) $project->progress_percent }}%</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="border-t border-[#dfd295] px-4 py-3 dark:border-[#4b79a6]">{{ $projects->links() }}</div>
                            </div>
                        </div>
                    </div>

                    <div x-show="drawerOpen" x-cloak @click="drawerOpen = false" class="sorai-glass-backdrop fixed inset-0 z-40 bg-[#336699]/65 xl:hidden" aria-hidden="true"></div>
                    <aside
                        x-show="selected"
                        :class="drawerOpen ? 'translate-x-0' : 'translate-x-full xl:translate-x-0'"
                        class="fixed inset-y-0 right-0 z-50 w-full max-w-sm overflow-y-auto border-l border-[#dfd295] bg-[#f5e9b2] p-5 transition-transform duration-200 xl:static xl:z-auto xl:col-span-4 xl:max-w-none xl:rounded-[4px] xl:border dark:border-[#4b79a6] dark:bg-[#2a5682]"
                        aria-label="Detail proyek terpilih"
                    >
                        <template x-if="selected">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold text-[#204b75] uppercase tabular-nums dark:text-[#ffe885]" x-text="selected.code"></p>
                                        <h2 class="font-heading mt-0.5 text-base font-semibold text-[#336699] dark:text-[#fff6ca]" x-text="selected.name"></h2>
                                    </div>
                                    @if ($canManageProjects ?? true)
                                    <button type="button" @click="openEditProject()" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-[11px] font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Ubah</button>
                                    @endif
                                    <button type="button" @click="drawerOpen = false" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#617c96] px-2.5 text-xs font-semibold text-[#336699] xl:hidden dark:border-[#9ec2e6] dark:text-[#fff6ca]">Tutup</button>
                                </div>

                                <div class="space-y-2.5 border-t border-[#dfd295] pt-4 text-xs dark:border-[#4b79a6]">
                                    <div class="flex justify-between"><span class="text-[#466482] dark:text-[#d6e4f2]">Klien</span><span class="font-semibold" x-text="selected.client"></span></div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#466482] dark:text-[#d6e4f2]">Status</span>
                                        <form :action="selected.status_url" method="POST">
                                            @csrf @method('PATCH')
                                            <select name="status" :value="selected.status" onchange="this.form.submit()" aria-label="Status proyek" class="min-h-[34px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                                <option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="on_hold">Ditunda</option><option value="review">Review</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option>
                                            </select>
                                        </form>
                                    </div>
                                    <div class="flex justify-between"><span class="text-[#466482] dark:text-[#d6e4f2]">Anggaran</span><span class="font-semibold tabular-nums" x-text="fmtRp(selected.budget)"></span></div>
                                    <div class="flex justify-between"><span class="text-[#466482] dark:text-[#d6e4f2]">Deadline</span><span class="font-semibold tabular-nums" x-text="selected.deadline"></span></div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-[2px] bg-[#dfd295]/60 dark:bg-[#4b79a6]"><div class="h-full bg-[#336699] dark:bg-[#ffe885]" :style="'width:' + selected.progress + '%'"></div></div>
                                </div>

                                <div class="flex flex-wrap gap-1.5 border-t border-[#dfd295] pt-4 dark:border-[#4b79a6]" role="tablist" aria-label="Bagian proyek">
                                    <template x-for="sec in [['tasks', 'Tugas'], ['members', 'Tim'], ['revisions', 'Revisi'], ['files', 'File'], ['evaluations', 'Evaluasi']]" :key="sec[0]">
                                        <button type="button" role="tab" @click="inspector = sec[0]" :aria-selected="(inspector === sec[0]).toString()" :class="inspector === sec[0] ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]' : 'border border-[#617c96] text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]'" class="min-h-[34px] rounded-[4px] px-2.5 text-[11px] font-semibold">
                                            <span x-text="sec[1]"></span> <span class="tabular-nums opacity-80" x-text="selected[sec[0]].length"></span>
                                        </button>
                                    </template>
                                </div>

                                {{-- Tugas --}}
                                <div x-show="inspector === 'tasks'" class="space-y-3">
                                    <ul class="space-y-2">
                                        <template x-for="task in selected.tasks" :key="task.id">
                                            <li class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] px-3 py-2 dark:border-[#4b79a6] dark:bg-[#336699]">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span :class="task.status === 'done' ? 'line-through opacity-60' : ''" class="truncate text-xs font-medium" x-text="task.title"></span>
                                                    <form :action="task.status_url" method="POST" class="shrink-0">
                                                        @csrf @method('PATCH')
                                                        <select name="status" :value="task.status" onchange="this.form.submit()" aria-label="Status tugas" class="min-h-[30px] rounded-[2px] border border-[#617c96] bg-[#f5e9b2] px-1.5 text-[10px] font-semibold dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                                                            <option value="todo">To do</option><option value="in_progress">Jalan</option><option value="review">Review</option><option value="done">Selesai</option><option value="blocked">Tertahan</option>
                                                        </select>
                                                    </form>
                                                </div>
                                                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#466482] dark:text-[#d6e4f2]">
                                                    <span x-text="task.assignee_name + (task.due_date ? ' · ' + task.due_date : '')"></span>
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <button type="button" @click="openComments = (openComments === task.id ? null : task.id)" class="min-h-[28px] rounded-[2px] border border-[#617c96] px-2 font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Komentar <span class="tabular-nums" x-text="task.comments.length"></span></button>
                                                        <button type="button" @click="editTaskUrl = task.update_url; editTaskTitle = task.title; editTaskPriority = task.priority; editTaskStatus = task.status; editTaskDue = task.due_date_raw; editTaskModal = true" class="min-h-[28px] rounded-[2px] border border-[#617c96] px-2 font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">Ubah</button>
                                                        <form :action="task.delete_url" method="POST" onsubmit="return confirm('Hapus tugas ini?');" class="inline-block">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="min-h-[28px] rounded-[2px] border border-[#a62b2b] px-2 font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Hapus</button>
                                                        </form>
                                                    </span>
                                                </div>
                                                <div x-show="openComments === task.id" x-cloak class="mt-2 space-y-2 border-t border-[#dfd295] pt-2 dark:border-[#4b79a6]">
                                                    <template x-for="(cm, ci) in task.comments" :key="ci">
                                                        <p class="text-[11px] leading-snug"><span class="font-semibold" x-text="cm.user"></span> <span class="text-[#466482] dark:text-[#d6e4f2]" x-text="cm.date"></span><br><span x-text="cm.comment"></span></p>
                                                    </template>
                                                    <p x-show="!task.comments.length" class="text-[11px] text-[#466482] dark:text-[#d6e4f2]">Belum ada komentar.</p>
                                                    <form :action="task.comment_store_url" method="POST" class="flex gap-2">
                                                        @csrf
                                                        <input name="comment" type="text" required placeholder="Tulis komentar" aria-label="Komentar tugas" class="min-h-[36px] min-w-0 flex-1 rounded-[4px] border border-[#617c96] bg-[#f5e9b2] px-2 text-xs dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                                                        <button type="submit" class="min-h-[36px] rounded-[4px] bg-[#336699] px-3 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Kirim</button>
                                                    </form>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                    <p x-show="!selected.tasks.length" class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada tugas pada proyek ini.</p>
                                    <form :action="selected.task_store_url" method="POST" class="space-y-2">
                                        @csrf
                                        <input name="title" type="text" required placeholder="Tambah tugas baru..." aria-label="Judul tugas baru" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]">
                                        <div class="flex gap-2">
                                            <select name="priority" aria-label="Prioritas" class="min-h-[38px] flex-1 rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-xs dark:border-[#9ec2e6] dark:bg-[#336699]">
                                                <option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option><option value="low">Rendah</option>
                                            </select>
                                            <button type="submit" class="min-h-[38px] rounded-[4px] bg-[#336699] px-3.5 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Tambah</button>
                                        </div>
                                    </form>
                                </div>

                                {{-- Tim --}}
                                <div x-show="inspector === 'members'" x-cloak class="space-y-3">
                                    <ul class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                                        <template x-for="m in selected.members" :key="m.id">
                                            <li class="flex justify-between py-2"><span class="font-semibold" x-text="m.name"></span><span class="text-[#466482] dark:text-[#d6e4f2]" x-text="m.role"></span></li>
                                        </template>
                                    </ul>
                                    <p x-show="!selected.members.length" class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada anggota ditugaskan.</p>
                                    <button type="button" @click="memberProjUrl = selected.member_store_url; memberModal = true" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Tugaskan Anggota</button>
                                </div>

                                {{-- Revisi --}}
                                <div x-show="inspector === 'revisions'" x-cloak class="space-y-3">
                                    <ul class="space-y-2 text-xs">
                                        <template x-for="r in selected.revisions" :key="r.id">
                                            <li class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-3 dark:border-[#4b79a6] dark:bg-[#336699]">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold tabular-nums" x-text="'Revisi #' + r.number"></span>
                                                    <form :action="r.status_url" method="POST">
                                                        @csrf @method('PATCH')
                                                        <select name="status" :value="r.status" onchange="this.form.submit()" aria-label="Status revisi" class="min-h-[30px] rounded-[2px] border border-[#617c96] bg-[#f5e9b2] px-1.5 text-[10px] font-semibold dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                                                            <option value="requested">Diminta</option><option value="in_progress">Dikerjakan</option><option value="completed">Selesai</option><option value="rejected">Ditolak</option>
                                                        </select>
                                                    </form>
                                                </div>
                                                <p class="mt-1.5 leading-snug" x-text="r.description"></p>
                                                <p class="mt-1 text-[11px] text-[#466482] dark:text-[#d6e4f2]" x-text="'Ditangani: ' + r.handler"></p>
                                            </li>
                                        </template>
                                    </ul>
                                    <p x-show="!selected.revisions.length" class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada riwayat revisi.</p>
                                    <button type="button" @click="revProjUrl = selected.revision_store_url; revModal = true" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Catat Revisi</button>
                                </div>

                                {{-- File --}}
                                <div x-show="inspector === 'files'" x-cloak class="space-y-3">
                                    <ul class="divide-y divide-[#dfd295] text-xs dark:divide-[#4b79a6]">
                                        <template x-for="f in selected.files" :key="f.id">
                                            <li class="flex items-center justify-between gap-2 py-2">
                                                <span class="min-w-0"><span class="block truncate font-semibold" x-text="f.name"></span><span class="text-[11px] uppercase text-[#466482] dark:text-[#d6e4f2]" x-text="f.category + ' · ' + f.uploader"></span></span>
                                                <a :href="f.download_url" class="shrink-0 font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Unduh</a>
                                            </li>
                                        </template>
                                    </ul>
                                    <p x-show="!selected.files.length" class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada file dokumentasi.</p>
                                    <button type="button" @click="fileProjUrl = selected.file_store_url; fileModal = true" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Unggah File</button>
                                </div>

                                {{-- Evaluasi --}}
                                <div x-show="inspector === 'evaluations'" x-cloak class="space-y-3">
                                    <template x-for="ev in selected.evaluations" :key="ev.id">
                                        <div class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-3 text-xs dark:border-[#4b79a6] dark:bg-[#336699]">
                                            <p class="font-semibold tabular-nums" x-text="'Skor ' + ev.score + '/100 · ' + ev.evaluator"></p>
                                            <p class="mt-1.5"><span class="font-semibold">Kekuatan:</span> <span x-text="ev.strengths || '-'"></span></p>
                                            <p class="mt-1"><span class="font-semibold">Kendala:</span> <span x-text="ev.issues || '-'"></span></p>
                                            <p class="mt-1"><span class="font-semibold">Pembelajaran:</span> <span x-text="ev.lessons_learned || '-'"></span></p>
                                        </div>
                                    </template>
                                    <p x-show="!selected.evaluations.length" class="text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada evaluasi proyek.</p>
                                    <button type="button" @click="evalProjUrl = selected.evaluation_store_url; evalModal = true" class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] text-xs font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">+ Evaluasi Proyek</button>
                                </div>
                            </div>
                        </template>
                    </aside>
                </div>
            @endif
        @elseif ($activeTab === 'tasks')
            <div class="overflow-hidden rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] dark:border-[#4b79a6] dark:bg-[#2a5682]">
                @if ($allTasks->isEmpty())
                    <div class="p-8 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada tugas terdaftar.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#dfd295] bg-[#fff6ca]/70 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:border-[#4b79a6] dark:bg-[#336699] dark:text-[#d6e4f2]">
                                <tr><th class="px-4 py-2.5">Tugas</th><th class="px-3 py-2.5">Proyek</th><th class="px-3 py-2.5">Penanggung Jawab</th><th class="px-3 py-2.5">Deadline</th><th class="px-4 py-2.5 text-right">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                                @foreach ($allTasks as $t)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $t->parent ? '↳ ' : '' }}{{ $t->title }}</p>
                                            <p class="text-[11px] uppercase text-[#466482] dark:text-[#d6e4f2]">{{ \App\Support\UiLabel::text($t->priority) }}{{ $t->parent ? ' · Subtask dari ' . $t->parent->title : '' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $t->project?->name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-[#466482] dark:text-[#d6e4f2]">{{ $t->assignee?->user?->full_name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $t->due_date?->format('d M Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <form action="{{ route('tasks.status', $t) }}" method="POST" class="inline-block">
                                                    @csrf @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" aria-label="Status tugas {{ $t->title }}" class="min-h-[32px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2 text-[11px] dark:border-[#9ec2e6] dark:bg-[#336699]">
                                                        @foreach (['todo', 'in_progress', 'review', 'done', 'blocked'] as $st)
                                                            <option value="{{ $st }}" @selected($t->status === $st)>{{ \App\Support\UiLabel::text($st) }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                                <button
                                                    type="button"
                                                    @click="editTaskUrl = @js(route('tasks.update', $t)); editTaskTitle = @js($t->title); editTaskPriority = @js($t->priority); editTaskStatus = @js($t->status); editTaskDue = @js($t->due_date?->format('Y-m-d') ?? ''); editTaskModal = true"
                                                    class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2 text-[11px] font-semibold dark:border-[#9ec2e6]"
                                                >Ubah</button>
                                                <button type="button" @click="commentTaskUrl = '{{ route('tasks.comments.store', $t) }}'; commentModal = true" class="min-h-[32px] rounded-[4px] border border-[#617c96] px-2 text-[11px] font-semibold dark:border-[#9ec2e6]">Komentar</button>
                                                <form action="{{ route('tasks.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?');" class="inline-block">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="min-h-[32px] rounded-[4px] border border-[#a62b2b] px-2 text-[11px] font-semibold text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
        @if ($activeTab === 'tasks')
            <div class="space-y-3">
                @forelse ($allComments as $cm)
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 text-xs dark:border-[#4b79a6] dark:bg-[#2a5682]">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $cm->user?->full_name ?? 'Sistem' }} pada "{{ $cm->task?->title ?? 'Tugas' }}"</span>
                            <span class="text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $cm->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1.5 text-[#466482] dark:text-[#d6e4f2]">{{ $cm->comment }}</p>
                    </div>
                @empty
                    <div class="rounded-[4px] border border-dashed border-[#617c96] bg-[#f5e9b2] p-8 text-center text-xs text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#d6e4f2]">Belum ada komentar tugas.</div>
                @endforelse
            </div>
        @endif

        {{-- Modals (with dynamic Project / Task selectors - Audit Fix #1) --}}
        <x-editorial-modal show="editProjModal" title="Ubah Detail Proyek">
            <form :action="editProjUrl" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div><label for="ep-name" class="{{ $labelCls }}">Nama Proyek</label><input id="ep-name" name="name" type="text" x-model="editProjName" required class="{{ $inputCls }}"></div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="ep-pri" class="{{ $labelCls }}">Prioritas</label><select id="ep-pri" name="priority" x-model="editProjPriority" class="{{ $inputCls }}"><option value="low">Rendah</option><option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                        <div><label for="ep-st" class="{{ $labelCls }}">Status</label><select id="ep-st" name="status" x-model="editProjStatus" class="{{ $inputCls }}"><option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="on_hold">Ditunda</option><option value="review">Review</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option></select></div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="ep-dl" class="{{ $labelCls }}">Deadline</label><input id="ep-dl" name="deadline" type="date" x-model="editProjDeadline" class="{{ $inputCls }}"></div>
                        <div><label for="ep-bg" class="{{ $labelCls }}">Anggaran (Rp)</label><input id="ep-bg" name="budget" type="number" min="0" step="0.01" x-model="editProjBudget" class="{{ $inputCls }}"></div>
                    </div>
                    <div><label for="ep-desc" class="{{ $labelCls }}">Deskripsi</label><textarea id="ep-desc" name="description" rows="2" x-model="editProjDesc" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Perubahan</button>
                </form>
        </x-editorial-modal>

        <x-editorial-modal show="editTaskModal" title="Ubah Tugas">
            <form :action="editTaskUrl" method="POST" class="space-y-4">
                @csrf @method('PUT')
                <div><label for="et-title" class="{{ $labelCls }}">Judul Tugas</label><input id="et-title" name="title" type="text" x-model="editTaskTitle" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div><label for="et-pri" class="{{ $labelCls }}">Prioritas</label><select id="et-pri" name="priority" x-model="editTaskPriority" class="{{ $inputCls }}"><option value="low">Rendah</option><option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                    <div><label for="et-st" class="{{ $labelCls }}">Status</label><select id="et-st" name="status" x-model="editTaskStatus" class="{{ $inputCls }}"><option value="todo">To do</option><option value="in_progress">Jalan</option><option value="review">Review</option><option value="done">Selesai</option><option value="blocked">Tertahan</option></select></div>
                    <div><label for="et-due" class="{{ $labelCls }}">Deadline</label><input id="et-due" name="due_date" type="date" x-model="editTaskDue" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Tugas</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="memberModal" title="Tugaskan Anggota Proyek">
            <form :action="memberProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="pm-proj" class="{{ $labelCls }}">Proyek</label><select id="pm-proj" :value="selected ? selected.id : firstProjId" @change="memberProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/anggota'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="pm-emp" class="{{ $labelCls }}">Anggota Tim</label><select id="pm-emp" name="employee_id" required class="{{ $inputCls }}">@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                <div><label for="pm-role" class="{{ $labelCls }}">Peran di Proyek</label><input id="pm-role" name="project_role" type="text" placeholder="Lead Developer" required class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Penugasan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="taskModal" title="Tambah Tugas / Subtask">
            <form :action="taskProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="tk-proj" class="{{ $labelCls }}">Proyek</label><select id="tk-proj" :value="selected ? selected.id : firstProjId" @change="taskProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/tugas'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="tk-title" class="{{ $labelCls }}">Judul Tugas</label><input id="tk-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="tk-pri" class="{{ $labelCls }}">Prioritas</label><select id="tk-pri" name="priority" class="{{ $inputCls }}"><option value="low">Rendah</option><option value="medium" selected>Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                    <div><label for="tk-due" class="{{ $labelCls }}">Deadline</label><input id="tk-due" name="due_date" type="date" class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="tk-emp" class="{{ $labelCls }}">Penanggung Jawab</label><select id="tk-emp" name="assigned_to" class="{{ $inputCls }}"><option value="">-</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                    <div><label for="tk-par" class="{{ $labelCls }}">Tugas Induk (Opsional)</label><select id="tk-par" name="parent_task_id" class="{{ $inputCls }}"><option value="">Tugas utama</option>@foreach ($allTasks as $pt)<option value="{{ $pt->id }}">{{ $pt->title }}</option>@endforeach</select></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Tugas</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="commentModal" title="Tambah Komentar Tugas">
            <form :action="commentTaskUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="cm-task" class="{{ $labelCls }}">Pilih Tugas</label><select id="cm-task" @change="commentTaskUrl = '{{ url('/tugas') }}/' + $event.target.value + '/komentar'" class="{{ $inputCls }}">@foreach ($allTasks as $ot)<option value="{{ $ot->id }}">{{ $ot->title }} ({{ $ot->project?->project_code ?? '-' }})</option>@endforeach</select></div>
                <div><label for="cm-txt" class="{{ $labelCls }}">Komentar</label><textarea id="cm-txt" name="comment" rows="3" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Kirim Komentar</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="revModal" title="Catat Permintaan Revisi">
            <form :action="revProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="rv-proj" class="{{ $labelCls }}">Proyek</label><select id="rv-proj" :value="selected ? selected.id : firstProjId" @change="revProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/revisi'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="rv-desc" class="{{ $labelCls }}">Deskripsi Revisi</label><textarea id="rv-desc" name="description" rows="3" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                <div><label for="rv-emp" class="{{ $labelCls }}">Ditangani Oleh</label><select id="rv-emp" name="handled_by_employee_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Revisi</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="fileModal" title="Unggah File Dokumentasi Proyek">
            <form :action="fileProjUrl" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div><label for="pf-proj" class="{{ $labelCls }}">Proyek</label><select id="pf-proj" :value="selected ? selected.id : firstProjId" @change="fileProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/file'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="pf-cat" class="{{ $labelCls }}">Kategori File</label><select id="pf-cat" name="file_category" class="{{ $inputCls }}"><option value="brief">Brief</option><option value="design">Design</option><option value="source_code">Source Code</option><option value="delivery">Delivery</option><option value="reference">Reference</option><option value="other">Other</option></select></div>
                <div><label for="pf-file" class="{{ $labelCls }}">Pilih File (maks 20 MB)</label><input id="pf-file" name="file" type="file" required class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 py-2 text-xs dark:border-[#9ec2e6] dark:bg-[#336699]"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Unggah File</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="evalModal" title="Catat Evaluasi Proyek">
            <form :action="evalProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="ev-proj" class="{{ $labelCls }}">Proyek</label><select id="ev-proj" :value="selected ? selected.id : firstProjId" @change="evalProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/evaluasi'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="ev-sc" class="{{ $labelCls }}">Skor (0-100)</label><input id="ev-sc" name="score" type="number" min="0" max="100" required class="{{ $inputCls }}"></div>
                <div><label for="ev-str" class="{{ $labelCls }}">Kekuatan</label><textarea id="ev-str" name="strengths" rows="2" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                <div><label for="ev-iss" class="{{ $labelCls }}">Kendala</label><textarea id="ev-iss" name="issues" rows="2" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                <div><label for="ev-les" class="{{ $labelCls }}">Pembelajaran</label><textarea id="ev-les" name="lessons_learned" rows="2" class="w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-3 text-sm dark:border-[#9ec2e6] dark:bg-[#336699]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Evaluasi</button>
            </form>
        </x-editorial-modal>
    </div>
@endsection
