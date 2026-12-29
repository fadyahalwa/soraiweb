@extends('layouts.app')

@section('title', 'Proyek & Operasional')

@section('content')
    @php
        $kanbanColumns = [
            ['key' => 'planning', 'label' => 'Perencanaan', 'badge' => 'border-[#857a69] text-[#66625b] dark:border-[#8b877e] dark:text-[#b5b0a6]'],
            ['key' => 'in_progress', 'label' => 'Berjalan', 'badge' => 'border-[#735e46] text-[#735e46] dark:border-[#a18c72] dark:text-[#a18c72]'],
            ['key' => 'review', 'label' => 'Review', 'badge' => 'border-[#7a5210] text-[#7a5210] dark:border-[#e6b86a] dark:text-[#e6b86a]'],
            ['key' => 'completed', 'label' => 'Selesai', 'badge' => 'border-[#2d5e40] text-[#2d5e40] dark:border-[#7cc494] dark:text-[#7cc494]'],
        ];

        $projectsPayload = $allProjects->map(function ($p) {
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
                'tasks' => $p->tasks->map(fn ($t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'status' => $t->status,
                    'priority' => $t->priority,
                    'due_date' => $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d M Y') : null,
                    'status_url' => route('tasks.status', $t),
                ])->values(),
            ];
        })->values();

        $inputCls = 'min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]';
        $labelCls = 'mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]';
    @endphp

    <div
        x-data="{
            showCreate: {{ $errors->has('client_id') || $errors->has('name') ? 'true' : 'false' }},
            editProjModal: false,
            editTaskModal: false, editTaskUrl: '', editTaskTitle: '', editTaskPriority: 'medium', editTaskStatus: 'todo', editTaskDue: '',
            memberModal: false, memberProjUrl: '',
            taskModal: false, taskProjUrl: '',
            commentModal: false, commentTaskUrl: '',
            revModal: false, revProjUrl: '',
            fileModal: false, fileProjUrl: '',
            evalModal: false, evalProjUrl: '',
            projects: @js($projectsPayload),
            selectedId: {{ $selectedProjectId }},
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
        <section class="flex flex-wrap items-end justify-between gap-4 border-b border-[#c6bbaa] pb-5 dark:border-[#33312e]">
            <div class="flex flex-wrap items-end gap-6 sm:gap-10">
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">Operasional Studio</p>
                    <h1 class="font-heading mt-0.5 text-2xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Proyek &amp; Operasional</h1>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">Tanggal Hari Ini</p>
                    <p class="font-editorial mt-0.5 text-2xl leading-none italic text-[#171717] dark:text-[#a18c72]">{{ now()->translatedFormat('d M Y') }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($activeTab === 'members' && $allProjects->isNotEmpty())
                    <button type="button" @click="memberProjUrl = '{{ route('projects.members.store', $allProjects->first()) }}'; memberModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Tugaskan Anggota</button>
                @elseif ($activeTab === 'tasks' && $allProjects->isNotEmpty())
                    <button type="button" @click="taskProjUrl = '{{ route('projects.tasks.store', $allProjects->first()) }}'; taskModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Tambah Tugas</button>
                @elseif ($activeTab === 'comments' && $allTasks->isNotEmpty())
                    <button type="button" @click="commentTaskUrl = '{{ route('tasks.comments.store', $allTasks->first()) }}'; commentModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Tambah Komentar</button>
                @elseif ($activeTab === 'revisions' && $allProjects->isNotEmpty())
                    <button type="button" @click="revProjUrl = '{{ route('projects.revisions.store', $allProjects->first()) }}'; revModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Catat Revisi</button>
                @elseif ($activeTab === 'files' && $allProjects->isNotEmpty())
                    <button type="button" @click="fileProjUrl = '{{ route('projects.files.store', $allProjects->first()) }}'; fileModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Unggah File</button>
                @elseif ($activeTab === 'evaluations' && $allProjects->isNotEmpty())
                    <button type="button" @click="evalProjUrl = '{{ route('projects.evaluations.store', $allProjects->first()) }}'; evalModal = true" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-4 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Evaluasi Proyek</button>
                @endif
                <button
                    type="button"
                    @click="showCreate = !showCreate"
                    class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]"
                >
                    <span x-text="showCreate ? 'Tutup Form' : '+ Buat Proyek'">+ Buat Proyek</span>
                </button>
            </div>
        </section>

        {{-- Collapsible Create Project Form --}}
        <form x-show="showCreate" x-cloak action="{{ route('projects.store') }}" method="POST" class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-5 dark:border-[#33312e] dark:bg-[#1f1e1c]">
            @csrf
            <h2 class="font-heading mb-4 text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Buat Proyek Baru</h2>
            @if ($clients->isEmpty())
                <p class="text-sm text-[#a63228] dark:text-[#f28b82]">Tambahkan klien terlebih dahulu di halaman <a href="{{ route('clients.index') }}" class="underline">Layanan Klien &amp; CRM</a>.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div><label for="prj-client" class="{{ $labelCls }}">Klien</label><select id="prj-client" name="client_id" required class="{{ $inputCls }}">@foreach ($clients as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->client_code }})</option>@endforeach</select></div>
                    <div><label for="prj-name" class="{{ $labelCls }}">Nama Proyek</label><input id="prj-name" name="name" type="text" required placeholder="Website Company Profile" class="{{ $inputCls }}"></div>
                    <div><label for="prj-service" class="{{ $labelCls }}">Layanan</label><select id="prj-service" name="service_id" class="{{ $inputCls }}"><option value="">Opsional</option>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div><label for="prj-new-status" class="{{ $labelCls }}">Status Awal</label><select id="prj-new-status" name="status" required class="{{ $inputCls }}"><option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="review">Review</option><option value="on_hold">Ditunda</option><option value="completed">Selesai</option></select></div>
                    <div><label for="prj-priority" class="{{ $labelCls }}">Prioritas</label><select id="prj-priority" name="priority" required class="{{ $inputCls }}"><option value="low">Rendah</option><option value="medium" selected>Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></div>
                    <div><label for="prj-deadline" class="{{ $labelCls }}">Deadline</label><input id="prj-deadline" name="deadline" type="date" class="{{ $inputCls }}"></div>
                    <div><label for="prj-budget" class="{{ $labelCls }}">Anggaran (Rp)</label><input id="prj-budget" name="budget" type="number" min="0" step="0.01" placeholder="0" class="{{ $inputCls }}"></div>
                    <div class="flex items-end"><button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Proyek</button></div>
                </div>
            @endif
        </form>

        @if (in_array($activeTab, ['board', 'list'], true))
            @if ($allProjects->isEmpty())
                <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] px-6 py-14 text-center dark:border-[#8b877e] dark:bg-[#1f1e1c]">
                    <p class="text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">Belum ada proyek terdaftar.</p>
                    <button type="button" @click="showCreate = true" class="mt-4 min-h-[40px] rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">+ Buat Proyek Pertama</button>
                </div>
            @else
                <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-12">
                    <div class="min-w-0 xl:col-span-8">
                        @if ($activeTab === 'board')
                            <div class="overflow-x-auto pb-2">
                                <div class="grid min-w-[780px] grid-cols-4 divide-x divide-[#c6bbaa] rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:divide-[#33312e] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                                    @foreach ($kanbanColumns as $col)
                                        @php $colProjects = $allProjects->where('status', $col['key']); @endphp
                                        <div class="min-h-[340px] p-3">
                                            <div class="mb-3 flex items-center justify-between px-1">
                                                <span class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:text-[#b5b0a6]">{{ $col['label'] }}</span>
                                                <span class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold tabular-nums {{ $col['badge'] }}">{{ $colProjects->count() }}</span>
                                            </div>
                                            <div class="space-y-2.5">
                                                @forelse ($colProjects as $p)
                                                    <button
                                                        type="button"
                                                        @click="selectProject({{ $p->id }})"
                                                        :class="selected && selected.id === {{ $p->id }}
                                                            ? 'border-[#171717] bg-[#171717] text-[#f2efe8] dark:border-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]'
                                                            : 'border-[#c6bbaa] bg-[#f2efe8] text-[#171717] hover:border-[#857a69] dark:border-[#33312e] dark:bg-[#171717] dark:text-[#f2efe8] dark:hover:border-[#8b877e]'"
                                                        class="w-full rounded-[4px] border p-3.5 text-left transition-colors duration-150"
                                                    >
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span :class="selected && selected.id === {{ $p->id }} ? 'text-[#a18c72] dark:text-[#735e46]' : 'text-[#66625b] dark:text-[#b5b0a6]'" class="text-[11px] font-semibold tabular-nums">{{ $p->project_code }}</span>
                                                            <span class="text-[10px] font-semibold uppercase opacity-80">{{ $p->priority }}</span>
                                                        </div>
                                                        <p class="font-heading mt-1.5 text-sm leading-snug font-medium">{{ $p->name }}</p>
                                                        <div class="mt-3 flex items-center justify-between gap-2 text-[11px]">
                                                            <span class="truncate opacity-80">{{ $p->client?->name ?? '-' }}</span>
                                                            <span class="shrink-0 font-semibold tabular-nums">{{ (int) $p->progress_percent }}%</span>
                                                        </div>
                                                    </button>
                                                @empty
                                                    <p class="px-1 py-4 text-xs text-[#66625b] dark:text-[#b5b0a6]">Kosong</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b border-[#c6bbaa] text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:text-[#b5b0a6]">
                                            <tr><th class="px-4 py-3">Proyek</th><th class="px-4 py-3">Klien</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3 text-right">Progres</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                            @foreach ($projects as $project)
                                                <tr @click="selectProject({{ $project->id }})" class="cursor-pointer hover:bg-[#f2efe8] dark:hover:bg-[#171717]">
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
                                <div class="border-t border-[#c6bbaa] px-4 py-3 dark:border-[#33312e]">{{ $projects->links() }}</div>
                            </div>
                        @endif
                    </div>

                    <div x-show="drawerOpen" x-cloak @click="drawerOpen = false" class="fixed inset-0 z-40 bg-[#171717]/65 xl:hidden" aria-hidden="true"></div>
                    <aside
                        x-show="selected"
                        :class="drawerOpen ? 'translate-x-0' : 'translate-x-full xl:translate-x-0'"
                        class="fixed inset-y-0 right-0 z-50 w-full max-w-sm overflow-y-auto border-l border-[#c6bbaa] bg-[#eae5dc] p-5 transition-transform duration-200 xl:static xl:z-auto xl:col-span-4 xl:max-w-none xl:rounded-[4px] xl:border dark:border-[#33312e] dark:bg-[#1f1e1c]"
                        aria-label="Detail proyek terpilih"
                    >
                        <template x-if="selected">
                            <div class="space-y-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold text-[#735e46] uppercase tabular-nums dark:text-[#a18c72]" x-text="selected.code"></p>
                                        <h2 class="font-heading mt-0.5 text-base font-semibold text-[#171717] dark:text-[#f2efe8]" x-text="selected.name"></h2>
                                    </div>
                                    <button type="button" @click="editProjModal = true" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8]">Ubah</button>
                                    <button type="button" @click="drawerOpen = false" class="inline-flex min-h-[36px] items-center rounded-[4px] border border-[#857a69] px-2.5 text-xs font-semibold text-[#171717] xl:hidden dark:border-[#8b877e] dark:text-[#f2efe8]">Tutup</button>
                                </div>

                                <div class="space-y-2.5 border-t border-[#c6bbaa] pt-4 text-xs dark:border-[#33312e]">
                                    <div class="flex justify-between"><span class="text-[#66625b] dark:text-[#b5b0a6]">Klien</span><span class="font-semibold" x-text="selected.client"></span></div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#66625b] dark:text-[#b5b0a6]">Status</span>
                                        <form :action="selected.status_url" method="POST">
                                            @csrf @method('PATCH')
                                            <select name="status" :value="selected.status" onchange="this.form.submit()" aria-label="Status proyek" class="min-h-[34px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-xs font-semibold text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                                                <option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="on_hold">Ditunda</option><option value="review">Review</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option>
                                            </select>
                                        </form>
                                    </div>
                                    <div class="flex justify-between"><span class="text-[#66625b] dark:text-[#b5b0a6]">Anggaran</span><span class="font-semibold tabular-nums" x-text="fmtRp(selected.budget)"></span></div>
                                    <div class="flex justify-between"><span class="text-[#66625b] dark:text-[#b5b0a6]">Deadline</span><span class="font-semibold tabular-nums" x-text="selected.deadline"></span></div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-[2px] bg-[#c6bbaa]/60 dark:bg-[#33312e]"><div class="h-full bg-[#171717] dark:bg-[#a18c72]" :style="'width:' + selected.progress + '%'"></div></div>
                                </div>

                                <div class="space-y-3 border-t border-[#c6bbaa] pt-4 dark:border-[#33312e]">
                                    <div class="flex items-center justify-between"><p class="text-[11px] font-semibold text-[#66625b] uppercase dark:text-[#b5b0a6]">Tugas Proyek</p><span class="text-[11px] tabular-nums" x-text="selected.tasks.length + ' tugas'"></span></div>
                                    <ul class="space-y-2">
                                        <template x-for="task in selected.tasks" :key="task.id">
                                            <li class="flex items-center justify-between gap-2 rounded-[4px] border border-[#c6bbaa] bg-[#f2efe8] px-3 py-2 dark:border-[#33312e] dark:bg-[#171717]">
                                                <span :class="task.status === 'done' ? 'line-through opacity-60' : ''" class="truncate text-xs font-medium" x-text="task.title"></span>
                                                <form :action="task.status_url" method="POST" class="shrink-0">
                                                    @csrf @method('PATCH')
                                                    <select name="status" :value="task.status" onchange="this.form.submit()" aria-label="Status tugas" class="rounded-[2px] border border-[#857a69] bg-[#eae5dc] px-1.5 py-1 text-[10px] font-semibold dark:border-[#8b877e] dark:bg-[#1f1e1c]">
                                                        <option value="todo">To do</option><option value="in_progress">Jalan</option><option value="review">Review</option><option value="done">Selesai</option><option value="blocked">Tertahan</option>
                                                    </select>
                                                </form>
                                            </li>
                                        </template>
                                    </ul>
                                    <form :action="selected.task_store_url" method="POST" class="space-y-2">
                                        @csrf
                                        <input name="title" type="text" required placeholder="Tambah tugas baru..." class="min-h-[40px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-xs text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]">
                                        <div class="flex gap-2">
                                            <select name="priority" aria-label="Prioritas" class="min-h-[38px] flex-1 rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-xs dark:border-[#8b877e] dark:bg-[#171717]">
                                                <option value="medium">Sedang</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option><option value="low">Rendah</option>
                                            </select>
                                            <button type="submit" class="min-h-[38px] rounded-[4px] bg-[#171717] px-3.5 text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Tambah</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </aside>
                </div>
            @endif
        @elseif ($activeTab === 'members')
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @forelse ($allProjects as $p)
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-5 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex items-center justify-between border-b border-[#c6bbaa] pb-3 dark:border-[#33312e]">
                            <div>
                                <p class="font-heading text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $p->name }}</p>
                                <p class="text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $p->project_code }}</p>
                            </div>
                            <button type="button" @click="memberProjUrl = '{{ route('projects.members.store', $p) }}'; memberModal = true" class="min-h-[34px] rounded-[4px] border border-[#857a69] px-2.5 text-[11px] font-semibold text-[#171717] dark:border-[#8b877e] dark:text-[#f2efe8]">+ Anggota</button>
                        </div>
                        <ul class="mt-3 divide-y divide-[#c6bbaa] text-xs dark:divide-[#33312e]">
                            @forelse ($p->members as $emp)
                                <li class="flex justify-between py-2">
                                    <span class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $emp->user?->full_name ?? $emp->employee_code }}</span>
                                    <span class="text-[#66625b] dark:text-[#b5b0a6]">{{ $emp->pivot->project_role ?: 'Anggota' }}</span>
                                </li>
                            @empty
                                <li class="py-2 text-[#66625b] dark:text-[#b5b0a6]">Belum ada anggota ditugaskan.</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <p class="text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada proyek terdaftar.</p>
                @endforelse
            </div>
        @elseif ($activeTab === 'tasks')
            <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                @if ($allTasks->isEmpty())
                    <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada tugas terdaftar.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                <tr><th class="px-4 py-2.5">Tugas</th><th class="px-3 py-2.5">Proyek</th><th class="px-3 py-2.5">Penanggung Jawab</th><th class="px-3 py-2.5">Deadline</th><th class="px-4 py-2.5 text-right">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                @foreach ($allTasks as $t)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $t->parent ? '↳ ' : '' }}{{ $t->title }}</p>
                                            <p class="text-[11px] uppercase text-[#66625b] dark:text-[#b5b0a6]">{{ $t->priority }}{{ $t->parent ? ' · Subtask dari ' . $t->parent->title : '' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $t->project?->name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $t->assignee?->user?->full_name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $t->due_date?->format('d M Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <form action="{{ route('tasks.status', $t) }}" method="POST" class="inline-block">
                                                    @csrf @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" aria-label="Status tugas {{ $t->title }}" class="min-h-[32px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-[11px] dark:border-[#8b877e] dark:bg-[#171717]">
                                                        @foreach (['todo', 'in_progress', 'review', 'done', 'blocked'] as $st)
                                                            <option value="{{ $st }}" @selected($t->status === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                                <button
                                                    type="button"
                                                    @click="editTaskUrl = '{{ route('tasks.update', $t) }}'; editTaskTitle = '{{ addslashes($t->title) }}'; editTaskPriority = '{{ $t->priority }}'; editTaskStatus = '{{ $t->status }}'; editTaskDue = '{{ $t->due_date?->format('Y-m-d') ?? '' }}'; editTaskModal = true"
                                                    class="min-h-[32px] rounded-[4px] border border-[#857a69] px-2 text-[11px] font-semibold dark:border-[#8b877e]"
                                                >Ubah</button>
                                                <form action="{{ route('tasks.destroy', $t) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?');" class="inline-block">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="min-h-[32px] rounded-[4px] border border-[#a63228] px-2 text-[11px] font-semibold text-[#a63228] dark:border-[#f28b82] dark:text-[#f28b82]">Hapus</button>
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
        @elseif ($activeTab === 'comments')
            <div class="space-y-3">
                @forelse ($allComments as $cm)
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-4 text-xs dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $cm->user?->full_name ?? 'Sistem' }} pada "{{ $cm->task?->title ?? 'Tugas' }}"</span>
                            <span class="text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $cm->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1.5 text-[#66625b] dark:text-[#b5b0a6]">{{ $cm->comment }}</p>
                    </div>
                @empty
                    <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">Belum ada komentar tugas.</div>
                @endforelse
            </div>
        @elseif ($activeTab === 'revisions')
            <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                @if ($revisions->isEmpty())
                    <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada riwayat revisi proyek.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                <tr><th class="px-4 py-2.5">Revisi</th><th class="px-3 py-2.5">Proyek</th><th class="px-3 py-2.5">Deskripsi</th><th class="px-4 py-2.5 text-right">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                @foreach ($revisions as $rev)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold tabular-nums">#{{ $rev->revision_number }}</td>
                                        <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $rev->project?->name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-[#171717] dark:text-[#f2efe8]">{{ $rev->description }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <form action="{{ route('revisions.status', $rev) }}" method="POST" class="inline-block">
                                                @csrf @method('PATCH')
                                                <select name="status" onchange="this.form.submit()" aria-label="Status revisi" class="min-h-[32px] rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-2 text-[11px] dark:border-[#8b877e] dark:bg-[#171717]">
                                                    @foreach (['requested', 'in_progress', 'completed', 'rejected'] as $st)
                                                        <option value="{{ $st }}" @selected($rev->status === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @elseif ($activeTab === 'files')
            <div class="overflow-hidden rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] dark:border-[#33312e] dark:bg-[#1f1e1c]">
                @if ($files->isEmpty())
                    <div class="p-8 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Belum ada file dokumentasi proyek diunggah.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-[#c6bbaa] bg-[#f2efe8]/70 text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase dark:border-[#33312e] dark:bg-[#171717] dark:text-[#b5b0a6]">
                                <tr><th class="px-4 py-2.5">Nama File</th><th class="px-3 py-2.5">Proyek</th><th class="px-3 py-2.5">Kategori</th><th class="px-4 py-2.5 text-right">Unduh</th></tr>
                            </thead>
                            <tbody class="divide-y divide-[#c6bbaa] dark:divide-[#33312e]">
                                @foreach ($files as $f)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $f->file_name }}</td>
                                        <td class="px-3 py-3 text-[#66625b] dark:text-[#b5b0a6]">{{ $f->project?->name ?? '-' }}</td>
                                        <td class="px-3 py-3 uppercase text-[#66625b] dark:text-[#b5b0a6]">{{ $f->file_category }}</td>
                                        <td class="px-4 py-3 text-right"><a href="{{ route('projects.files.download', $f) }}" class="font-semibold text-[#735e46] hover:underline dark:text-[#a18c72]">Unduh</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            <div class="space-y-3">
                @forelse ($evaluations as $ev)
                    <div class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-5 text-xs dark:border-[#33312e] dark:bg-[#1f1e1c]">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#c6bbaa] pb-3 dark:border-[#33312e]">
                            <h3 class="font-heading text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $ev->project?->name ?? '-' }}</h3>
                            <span class="rounded-[2px] border border-[#2d5e40] px-2 py-0.5 font-semibold text-[#2d5e40] tabular-nums dark:border-[#7cc494] dark:text-[#7cc494]">Skor {{ number_format((float) $ev->score, 0) }}/100</span>
                        </div>
                        <dl class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div><dt class="font-semibold text-[#171717] dark:text-[#f2efe8]">Kekuatan</dt><dd class="mt-1 text-[#66625b] dark:text-[#b5b0a6]">{{ $ev->strengths ?: '-' }}</dd></div>
                            <div><dt class="font-semibold text-[#171717] dark:text-[#f2efe8]">Kendala</dt><dd class="mt-1 text-[#66625b] dark:text-[#b5b0a6]">{{ $ev->issues ?: '-' }}</dd></div>
                            <div><dt class="font-semibold text-[#171717] dark:text-[#f2efe8]">Pembelajaran</dt><dd class="mt-1 text-[#66625b] dark:text-[#b5b0a6]">{{ $ev->lessons_learned ?: '-' }}</dd></div>
                        </dl>
                    </div>
                @empty
                    <div class="rounded-[4px] border border-dashed border-[#857a69] bg-[#eae5dc] p-8 text-center text-xs text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#b5b0a6]">Belum ada evaluasi proyek tercatat.</div>
                @endforelse
            </div>
        @endif

        {{-- Modals (with dynamic Project / Task selectors - Audit Fix #1) --}}
        <x-editorial-modal show="editProjModal" title="Ubah Detail Proyek">
            <template x-if="selected">
                <form :action="selected.update_url" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div><label for="ep-name" class="{{ $labelCls }}">Nama Proyek</label><input id="ep-name" name="name" type="text" :value="selected.name" required class="{{ $inputCls }}"></div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="ep-pri" class="{{ $labelCls }}">Prioritas</label><select id="ep-pri" name="priority" :value="selected.priority" class="{{ $inputCls }}"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                        <div><label for="ep-st" class="{{ $labelCls }}">Status</label><select id="ep-st" name="status" :value="selected.status" class="{{ $inputCls }}"><option value="planning">Perencanaan</option><option value="in_progress">Berjalan</option><option value="on_hold">Ditunda</option><option value="review">Review</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option></select></div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="ep-dl" class="{{ $labelCls }}">Deadline</label><input id="ep-dl" name="deadline" type="date" :value="selected.deadline_raw" class="{{ $inputCls }}"></div>
                        <div><label for="ep-bg" class="{{ $labelCls }}">Anggaran (Rp)</label><input id="ep-bg" name="budget" type="number" min="0" step="0.01" :value="selected.budget" class="{{ $inputCls }}"></div>
                    </div>
                    <div><label for="ep-desc" class="{{ $labelCls }}">Deskripsi</label><textarea id="ep-desc" name="description" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]" x-text="selected.description"></textarea></div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Perubahan</button>
                </form>
            </template>
        </x-editorial-modal>

        <x-editorial-modal show="editTaskModal" title="Ubah Tugas">
            <form :action="editTaskUrl" method="POST" class="space-y-4">
                @csrf @method('PUT')
                <div><label for="et-title" class="{{ $labelCls }}">Judul Tugas</label><input id="et-title" name="title" type="text" x-model="editTaskTitle" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div><label for="et-pri" class="{{ $labelCls }}">Prioritas</label><select id="et-pri" name="priority" x-model="editTaskPriority" class="{{ $inputCls }}"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                    <div><label for="et-st" class="{{ $labelCls }}">Status</label><select id="et-st" name="status" x-model="editTaskStatus" class="{{ $inputCls }}"><option value="todo">To do</option><option value="in_progress">Jalan</option><option value="review">Review</option><option value="done">Selesai</option><option value="blocked">Tertahan</option></select></div>
                    <div><label for="et-due" class="{{ $labelCls }}">Deadline</label><input id="et-due" name="due_date" type="date" x-model="editTaskDue" class="{{ $inputCls }}"></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Tugas</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="memberModal" title="Tugaskan Anggota Proyek">
            <form :action="memberProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="pm-proj" class="{{ $labelCls }}">Proyek</label><select id="pm-proj" @change="memberProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/anggota'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="pm-emp" class="{{ $labelCls }}">Anggota Tim</label><select id="pm-emp" name="employee_id" required class="{{ $inputCls }}">@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                <div><label for="pm-role" class="{{ $labelCls }}">Peran di Proyek</label><input id="pm-role" name="project_role" type="text" placeholder="Lead Developer" required class="{{ $inputCls }}"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Penugasan</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="taskModal" title="Tambah Tugas / Subtask">
            <form :action="taskProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="tk-proj" class="{{ $labelCls }}">Proyek</label><select id="tk-proj" @change="taskProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/tugas'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="tk-title" class="{{ $labelCls }}">Judul Tugas</label><input id="tk-title" name="title" type="text" required class="{{ $inputCls }}"></div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="tk-pri" class="{{ $labelCls }}">Prioritas</label><select id="tk-pri" name="priority" class="{{ $inputCls }}"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                    <div><label for="tk-due" class="{{ $labelCls }}">Deadline</label><input id="tk-due" name="due_date" type="date" class="{{ $inputCls }}"></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label for="tk-emp" class="{{ $labelCls }}">Penanggung Jawab</label><select id="tk-emp" name="assigned_to" class="{{ $inputCls }}"><option value="">-</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                    <div><label for="tk-par" class="{{ $labelCls }}">Tugas Induk (Opsional)</label><select id="tk-par" name="parent_task_id" class="{{ $inputCls }}"><option value="">Tugas utama</option>@foreach ($allTasks as $pt)<option value="{{ $pt->id }}">{{ $pt->title }}</option>@endforeach</select></div>
                </div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Tugas</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="commentModal" title="Tambah Komentar Tugas">
            <form :action="commentTaskUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="cm-task" class="{{ $labelCls }}">Pilih Tugas</label><select id="cm-task" @change="commentTaskUrl = '{{ url('/tugas') }}/' + $event.target.value + '/komentar'" class="{{ $inputCls }}">@foreach ($allTasks as $ot)<option value="{{ $ot->id }}">{{ $ot->title }} ({{ $ot->project?->project_code ?? '-' }})</option>@endforeach</select></div>
                <div><label for="cm-txt" class="{{ $labelCls }}">Komentar</label><textarea id="cm-txt" name="comment" rows="3" required class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Kirim Komentar</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="revModal" title="Catat Permintaan Revisi">
            <form :action="revProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="rv-proj" class="{{ $labelCls }}">Proyek</label><select id="rv-proj" @change="revProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/revisi'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="rv-desc" class="{{ $labelCls }}">Deskripsi Revisi</label><textarea id="rv-desc" name="description" rows="3" required class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                <div><label for="rv-emp" class="{{ $labelCls }}">Ditangani Oleh</label><select id="rv-emp" name="handled_by_employee_id" class="{{ $inputCls }}"><option value="">-</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user?->full_name ?? $emp->employee_code }}</option>@endforeach</select></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Revisi</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="fileModal" title="Unggah File Dokumentasi Proyek">
            <form :action="fileProjUrl" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div><label for="pf-proj" class="{{ $labelCls }}">Proyek</label><select id="pf-proj" @change="fileProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/file'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="pf-cat" class="{{ $labelCls }}">Kategori File</label><select id="pf-cat" name="file_category" class="{{ $inputCls }}"><option value="brief">Brief</option><option value="design">Design</option><option value="source_code">Source Code</option><option value="delivery">Delivery</option><option value="reference">Reference</option><option value="other">Other</option></select></div>
                <div><label for="pf-file" class="{{ $labelCls }}">Pilih File (maks 20 MB)</label><input id="pf-file" name="file" type="file" required class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 py-2 text-xs dark:border-[#8b877e] dark:bg-[#171717]"></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Unggah File</button>
            </form>
        </x-editorial-modal>

        <x-editorial-modal show="evalModal" title="Catat Evaluasi Proyek">
            <form :action="evalProjUrl" method="POST" class="space-y-4">
                @csrf
                <div><label for="ev-proj" class="{{ $labelCls }}">Proyek</label><select id="ev-proj" @change="evalProjUrl = '{{ url('/proyek') }}/' + $event.target.value + '/evaluasi'" class="{{ $inputCls }}">@foreach ($allProjects as $op)<option value="{{ $op->id }}">{{ $op->name }} ({{ $op->project_code }})</option>@endforeach</select></div>
                <div><label for="ev-sc" class="{{ $labelCls }}">Skor (0-100)</label><input id="ev-sc" name="score" type="number" min="0" max="100" required class="{{ $inputCls }}"></div>
                <div><label for="ev-str" class="{{ $labelCls }}">Kekuatan</label><textarea id="ev-str" name="strengths" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                <div><label for="ev-iss" class="{{ $labelCls }}">Kendala</label><textarea id="ev-iss" name="issues" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                <div><label for="ev-les" class="{{ $labelCls }}">Pembelajaran</label><textarea id="ev-les" name="lessons_learned" rows="2" class="w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 text-sm dark:border-[#8b877e] dark:bg-[#171717]"></textarea></div>
                <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">Simpan Evaluasi</button>
            </form>
        </x-editorial-modal>
    </div>
@endsection
