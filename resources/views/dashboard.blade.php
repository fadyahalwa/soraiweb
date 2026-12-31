@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $firstName = explode(' ', trim((string) ($user?->full_name ?? 'Tim')))[0];

        // 270-degree Focus Score Gauge SVG geometry (r = 58, circumference = 364.42, 270deg arc = 273.32)
        $arcTotal = 273.32;
        $arcFill = round(($focusScore / 100) * $arcTotal, 2);
        $arcGap = round(364.42 - $arcFill, 2);
        $knobAngleDeg = 135 + ($focusScore / 100) * 270;
        $knobAngleRad = deg2rad($knobAngleDeg);
        $knobX = round(70 + 58 * cos($knobAngleRad), 2);
        $knobY = round(70 + 58 * sin($knobAngleRad), 2);

        $monthsData = $cashflowHistory['months'];
        $maxChartVal = max((float) $cashflowHistory['max_value'], 1.0);
        $lastIdx = max(count($monthsData) - 1, 0);
        $colGridClass = match (count($monthsData)) {
            1 => 'grid-cols-1 max-w-xs mx-auto',
            3 => 'grid-cols-3',
            default => 'grid-cols-6',
        };

        $teamMembersJs = $navTeamUsers->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->full_name,
            'initials' => $m->initials(),
            'avatar' => $m->avatarUrl(),
        ])->values()->all();

        $focusTasksJs = $focusTasks->map(fn ($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'project_name' => $t->project?->name ?? 'Tanpa proyek',
            'project_url' => route('projects.index', ['selected' => $t->project_id]),
            'priority' => $t->priority,
            'status' => $t->status,
            'status_url' => route('tasks.status', $t),
            'assignee_user_id' => $t->assignee?->user_id,
            'assignee_initials' => $t->assignee?->user?->initials() ?? null,
            'assignee_name' => $t->assignee?->user?->full_name ?? 'Belum ditugaskan',
            'due_label' => $t->due_date ? $t->due_date->translatedFormat('d M') : 'Fleksibel',
        ])->values()->all();

        $featuredJs = $featuredProjects;
        $firstAssignableUrl = $assignableProjects->isNotEmpty() ? route('projects.tasks.store', $assignableProjects->first()->id) : '';
    @endphp

    <div
        x-data="{
            team: @js($teamMembersJs),
            teamIdx: -1,
            selectedMemberUserId: null,
            priorityFilter: 'all',
            focusTasks: @js($focusTasksJs),
            upcomingFilter: 'week',
            featured: @js($featuredJs),
            featuredIdx: 0,
            newTaskModal: false,
            newTaskAction: '{{ $firstAssignableUrl }}',
            get filteredFocusTasks() {
                let list = this.focusTasks;
                if (this.selectedMemberUserId !== null) {
                    list = list.filter(t => t.assignee_user_id === this.selectedMemberUserId);
                }
                if (this.priorityFilter !== 'all') {
                    list = list.filter(t => t.priority === this.priorityFilter);
                }
                return list.slice(0, 5);
            },
            get currentFeatured() {
                return this.featured[this.featuredIdx] || null;
            },
            selectTeam(idx) {
                if (this.teamIdx === idx) {
                    this.teamIdx = -1;
                    this.selectedMemberUserId = null;
                } else {
                    this.teamIdx = idx;
                    this.selectedMemberUserId = this.team[idx]?.id ?? null;
                }
            },
            prevTeam() {
                if (!this.team.length) return;
                const next = this.teamIdx <= 0 ? this.team.length - 1 : this.teamIdx - 1;
                this.teamIdx = next;
                this.selectedMemberUserId = this.team[next]?.id ?? null;
            },
            nextTeam() {
                if (!this.team.length) return;
                const next = this.teamIdx >= this.team.length - 1 ? 0 : this.teamIdx + 1;
                this.teamIdx = next;
                this.selectedMemberUserId = this.team[next]?.id ?? null;
            },
            prevFeatured() { if (this.featured.length) this.featuredIdx = (this.featuredIdx - 1 + this.featured.length) % this.featured.length; },
            nextFeatured() { if (this.featured.length) this.featuredIdx = (this.featuredIdx + 1) % this.featured.length; },
            updateTaskAction(selectEl) {
                const id = selectEl.value;
                this.newTaskAction = '{{ url('/proyek') }}/' + id + '/tugas';
            }
        }"
        class="space-y-5"
    >
        {{-- Greeting, Team Carousel & Primary CTA Bar --}}
        <section class="flex flex-wrap items-center justify-between gap-4 border-b border-[#dfd295] pb-5 dark:border-[#4b79a6]">
            <div class="min-w-0">
                <div class="flex flex-wrap items-baseline gap-3">
                    <h1 class="font-heading text-2xl font-medium tracking-[-0.02em] text-[#336699] dark:text-[#fff6ca]">Dashboard</h1>
                    <span class="font-editorial text-lg italic text-[#204b75] dark:text-[#ffe885]">{{ now()->translatedFormat('d M Y') }}</span>
                </div>
                <p class="mt-0.5 text-xs text-[#466482] dark:text-[#d6e4f2]">
                    Halo {{ $firstName }}, selamat datang di ruang kerja internal {{ $brandName ?? 'SORAIWEB' }}.
                </p>
            </div>

            {{-- Team Avatar Carousel --}}
            @if ($navTeamUsers->isNotEmpty())
                <div class="hidden items-center gap-2 lg:flex" aria-label="Tim aktif">
                    <button
                        type="button"
                        @click="prevTeam()"
                        aria-label="Anggota sebelumnya"
                        class="grid h-8 w-8 place-items-center rounded-[4px] border border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    </button>
                    <div class="flex items-center -space-x-1.5">
                        @foreach ($navTeamUsers as $idx => $member)
                            @php $mAvatar = $member->avatarUrl(); @endphp
                            <button
                                type="button"
                                @click="selectTeam({{ $idx }})"
                                title="{{ $member->full_name }}"
                                :class="teamIdx === {{ $idx }} ? 'z-10 scale-110 ring-2 ring-[#204b75] dark:ring-[#ffe885]' : 'opacity-80 hover:opacity-100'"
                                class="relative grid h-8 w-8 overflow-hidden rounded-[4px] border border-[#fff6ca] bg-[#336699] text-[10px] font-semibold text-[#fff6ca] transition-all duration-150 dark:border-[#336699] dark:bg-[#fff6ca] dark:text-[#336699]"
                            >
                                @if ($mAvatar)
                                    <img src="{{ $mAvatar }}" alt="{{ $member->full_name }}" class="h-full w-full object-cover">
                                @else
                                    <span class="font-heading grid h-full w-full place-items-center">{{ $member->initials() }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                    <button
                        type="button"
                        @click="nextTeam()"
                        aria-label="Anggota berikutnya"
                        class="grid h-8 w-8 place-items-center rounded-[4px] border border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </button>
                    <span class="ml-1 max-w-[120px] truncate text-xs font-medium text-[#466482] dark:text-[#d6e4f2]" x-text="teamIdx >= 0 ? (team[teamIdx]?.name ?? '') : 'Semua Tim'"></span>
                    <button
                        type="button"
                        x-show="selectedMemberUserId !== null"
                        x-cloak
                        @click="teamIdx = -1; selectedMemberUserId = null"
                        class="rounded-[2px] border border-[#617c96] px-1.5 py-0.5 text-[10px] font-semibold text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]"
                    >
                        Reset
                    </button>
                </div>
            @endif

            {{-- Primary CTAs --}}
            <div class="flex flex-wrap items-center gap-2">
                @if ($user?->hasFinanceAccess())
                    <button
                        type="button"
                        @click="txModalOpen = true"
                        class="inline-flex min-h-[40px] items-center rounded-[4px] border border-[#617c96] bg-transparent px-3.5 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] xl:hidden dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        + Transaksi
                    </button>
                @endif
                <button
                    type="button"
                    @click="newTaskModal = true"
                    class="inline-flex min-h-[40px] items-center rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699] dark:hover:bg-[#f5e9b2]"
                >
                    + Tugas Baru
                </button>
            </div>
        </section>

        {{-- UPPER BENTO ROW (3-Column Asymmetrical: 3 : 6 : 3) --}}
        <section class="grid grid-cols-1 items-stretch gap-4 xl:grid-cols-12">
            {{-- 1. Fokus Hari Ini (Radial Arc Gauge + 2 Sub-Tiles) --}}
            <div class="flex flex-col justify-between rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 xl:col-span-3 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Fokus Hari Ini</h2>
                        <p class="mt-0.5 text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ now()->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="text-[11px] font-semibold tracking-[0.04em] text-[#204b75] uppercase dark:text-[#ffe885]">Skor</span>
                </div>

                <div class="my-3 flex items-center justify-center">
                    <div class="relative h-[140px] w-[140px]">
                        <svg viewBox="0 0 140 140" class="h-full w-full" role="img" aria-label="Skor fokus {{ $focusScore }} dari 100">
                            {{-- Track (270 deg rotated from 135 deg) --}}
                            <circle
                                cx="70" cy="70" r="58"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="10"
                                stroke-linecap="round"
                                stroke-dasharray="273.32 364.42"
                                transform="rotate(135 70 70)"
                                class="text-[#dfd295]/70 dark:text-[#4b79a6]"
                            />
                            {{-- Active Arc --}}
                            @if ($focusScore > 0)
                                <circle
                                    cx="70" cy="70" r="58"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="10"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $arcFill }} 364.42"
                                    transform="rotate(135 70 70)"
                                    class="text-[#336699] dark:text-[#ffe885]"
                                />
                                <circle
                                    cx="{{ $knobX }}" cy="{{ $knobY }}" r="6"
                                    class="fill-[#fff6ca] stroke-[#336699] dark:fill-[#2a5682] dark:stroke-[#ffe885]"
                                    stroke-width="3"
                                />
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pt-1 text-center">
                            <p class="font-heading text-2xl font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">
                                {{ $focusScore }}<span class="text-xs font-normal text-[#466482] dark:text-[#d6e4f2]"> /100</span>
                            </p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#466482] dark:text-[#d6e4f2]">{{ $focusScoreLabel }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-3 dark:border-[#4b79a6] dark:bg-[#336699]">
                        <p class="font-heading text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">
                            {{ $taskStats['done'] }}<span class="text-xs font-normal text-[#466482] dark:text-[#d6e4f2]"> /{{ $taskStats['total'] }}</span>
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#466482] dark:text-[#d6e4f2]">Tugas selesai</p>
                    </div>
                    <div class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-3 dark:border-[#4b79a6] dark:bg-[#336699]">
                        <p class="font-heading text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">
                            {{ $projectHealth['on_track'] }}<span class="text-xs font-normal text-[#466482] dark:text-[#d6e4f2]"> proyek</span>
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#466482] dark:text-[#d6e4f2]">Sesuai jadwal</p>
                    </div>
                </div>
            </div>

            {{-- 2. Fokus Utama (My Focus Priority Task List) --}}
            <div class="flex flex-col rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 xl:col-span-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Fokus Utama</h2>
                        <span class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $taskStats['open'] }} tugas aktif</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <label for="focus-priority-filter" class="sr-only">Filter prioritas tugas</label>
                        <select
                            id="focus-priority-filter"
                            x-model="priorityFilter"
                            class="min-h-[34px] rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-2.5 text-xs font-medium text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"
                        >
                            <option value="all">Semua Prioritas</option>
                            <option value="urgent">Urgent</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                        <a href="{{ route('projects.index', ['tab' => 'tasks']) }}" class="text-xs font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Lihat semua</a>
                    </div>
                </div>

                <template x-if="filteredFocusTasks.length === 0">
                    <div class="flex flex-1 flex-col items-center justify-center rounded-[4px] border border-dashed border-[#617c96] bg-[#fff6ca] px-4 py-10 text-center dark:border-[#9ec2e6] dark:bg-[#336699]">
                        <p class="text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tidak ada tugas aktif sesuai filter.</p>
                        <button type="button" @click="newTaskModal = true" class="mt-3 min-h-[36px] rounded-[4px] bg-[#336699] px-3.5 text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">
                            + Tambah Tugas
                        </button>
                    </div>
                </template>

                <ul x-show="filteredFocusTasks.length > 0" class="divide-y divide-[#dfd295] dark:divide-[#4b79a6]">
                    <template x-for="task in filteredFocusTasks" :key="task.id">
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-[4px] border border-[#617c96] bg-[#fff6ca] text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#ffe885]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                        <path d="m9 12 2 2 4-4"></path>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <a :href="task.project_url" class="block truncate text-xs font-semibold text-[#336699] hover:underline dark:text-[#fff6ca]" x-text="task.title"></a>
                                    <p class="truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]" x-text="task.project_name"></p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <span
                                    :class="task.priority === 'urgent'
                                        ? 'border-[#a62b2b] text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]'
                                        : (task.priority === 'high'
                                            ? 'border-[#854d0e] text-[#854d0e] dark:border-[#ffe082] dark:text-[#ffe082]'
                                            : 'border-[#617c96] text-[#466482] dark:border-[#9ec2e6] dark:text-[#d6e4f2]')"
                                    class="rounded-[2px] border bg-[#fff6ca] px-2 py-0.5 text-[10px] font-semibold uppercase dark:bg-[#336699]"
                                    x-text="task.priority"
                                ></span>

                                <span
                                    x-show="task.assignee_initials"
                                    :title="task.assignee_name"
                                    class="font-heading hidden h-6 w-6 place-items-center rounded-[2px] bg-[#336699] text-[10px] font-semibold text-[#fff6ca] sm:grid dark:bg-[#fff6ca] dark:text-[#336699]"
                                    x-text="task.assignee_initials"
                                ></span>

                                <span class="hidden w-16 text-right text-[11px] text-[#466482] tabular-nums md:inline dark:text-[#d6e4f2]" x-text="task.due_label"></span>

                                <form :action="task.status_url" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select
                                        name="status"
                                        :value="task.status"
                                        onchange="this.form.submit()"
                                        aria-label="Ubah status tugas"
                                        class="min-h-[30px] rounded-[2px] border border-[#617c96] bg-[#fff6ca] px-1.5 text-[10px] font-semibold text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]"
                                    >
                                        <option value="todo">To do</option>
                                        <option value="in_progress">Jalan</option>
                                        <option value="review">Review</option>
                                        <option value="done">Selesai</option>
                                        <option value="blocked">Tertahan</option>
                                    </select>
                                </form>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- 3. Kesehatan Proyek (32-Tick Segmented Semicircle Gauge) --}}
            <div class="flex flex-col justify-between rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 xl:col-span-3 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Kesehatan Proyek</h2>

                <div class="my-2 flex flex-col items-center">
                    <div class="relative w-full max-w-[200px]">
                        <svg viewBox="0 0 200 112" class="w-full" role="img" aria-label="Kesehatan proyek {{ $projectHealth['score'] }} persen">
                            @for ($i = 0; $i < 32; $i++)
                                @php
                                    $angle = 180 - ($i / 31) * 180;
                                    $rad = deg2rad($angle);
                                    $x1 = round(100 + 70 * cos($rad), 2);
                                    $y1 = round(102 - 70 * sin($rad), 2);
                                    $x2 = round(100 + 86 * cos($rad), 2);
                                    $y2 = round(102 - 86 * sin($rad), 2);
                                    $isActiveTick = $i < $projectHealth['active_ticks'];
                                @endphp
                                <line
                                    x1="{{ $x1 }}" y1="{{ $y1 }}"
                                    x2="{{ $x2 }}" y2="{{ $y2 }}"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    class="{{ $isActiveTick ? 'stroke-[#336699] dark:stroke-[#ffe885]' : 'stroke-[#dfd295] dark:stroke-[#4b79a6]' }}"
                                />
                            @endfor
                        </svg>
                        <div class="pointer-events-none absolute inset-x-0 bottom-2 text-center">
                            <p class="font-heading text-2xl font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectHealth['score'] }}%</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between border-b border-[#dfd295] pb-2 dark:border-[#4b79a6]">
                        <span class="font-heading text-sm font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectHealth['score'] }}%</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold {{ $projectHealth['score'] >= 75 ? 'text-[#1f6b48] dark:text-[#c2f5d8]' : ($projectHealth['score'] >= 45 ? 'text-[#854d0e] dark:text-[#ffe082]' : 'text-[#466482] dark:text-[#d6e4f2]') }}">
                            <span class="h-2 w-2 rounded-full {{ $projectHealth['score'] >= 75 ? 'bg-[#1f6b48] dark:bg-[#c2f5d8]' : ($projectHealth['score'] >= 45 ? 'bg-[#854d0e] dark:bg-[#ffe082]' : 'bg-[#617c96]') }}" aria-hidden="true"></span>
                            {{ $projectHealth['status_label'] }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-[#466482] dark:text-[#d6e4f2]">
                            <span class="h-2 w-2 rounded-[2px] bg-[#1f6b48] dark:bg-[#c2f5d8]" aria-hidden="true"></span>Sesuai Jadwal
                        </span>
                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectHealth['on_track'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-[#466482] dark:text-[#d6e4f2]">
                            <span class="h-2 w-2 rounded-[2px] bg-[#854d0e] dark:bg-[#ffe082]" aria-hidden="true"></span>Berisiko
                        </span>
                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectHealth['at_risk'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-[#466482] dark:text-[#d6e4f2]">
                            <span class="h-2 w-2 rounded-[2px] bg-[#a62b2b] dark:bg-[#ffe0e0]" aria-hidden="true"></span>Terlambat
                        </span>
                        <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectHealth['delayed'] }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- LOWER BENTO ROW (3-Column Asymmetrical: 3 : 6 : 3) --}}
        <section class="grid grid-cols-1 items-start gap-4 xl:grid-cols-12">
            {{-- 4. Left Stack: 2x2 Project KPI Grid + Compact Activity Feed --}}
            <div class="space-y-4 xl:col-span-3">
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('projects.index', ['tab' => 'list']) }}" class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 hover:border-[#336699] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:hover:border-[#fff6ca]">
                        <span class="grid h-7 w-7 place-items-center rounded-[4px] bg-[#336699] text-[#fff6ca] dark:bg-[#ffe885] dark:text-[#336699]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
                        </span>
                        <p class="font-heading mt-3 text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectKpis['due_total'] }} Proyek</p>
                        <div class="mt-2 flex items-center justify-between text-[11px]">
                            <span class="text-[#466482] dark:text-[#d6e4f2]">Tenggat</span>
                            <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectKpis['due_today'] }} hari ini</span>
                        </div>
                    </a>

                    <a href="{{ route('projects.index', ['status' => 'completed', 'tab' => 'list']) }}" class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 hover:border-[#336699] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:hover:border-[#fff6ca]">
                        <span class="grid h-7 w-7 place-items-center rounded-[4px] bg-[#1f6b48] text-[#fff6ca] dark:bg-[#c2f5d8] dark:text-[#336699]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m9 12 2 2 4-4"></path></svg>
                        </span>
                        <p class="font-heading mt-3 text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectKpis['completed_total'] }} Proyek</p>
                        <div class="mt-2 flex items-center justify-between text-[11px]">
                            <span class="text-[#466482] dark:text-[#d6e4f2]">Selesai</span>
                            <span class="font-semibold text-[#1f6b48] tabular-nums dark:text-[#c2f5d8]">/ {{ $counts['total_projects'] }}</span>
                        </div>
                    </a>

                    <a href="{{ route('projects.index', ['status' => 'in_progress']) }}" class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 hover:border-[#336699] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:hover:border-[#fff6ca]">
                        <span class="grid h-7 w-7 place-items-center rounded-[4px] bg-[#204b75] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path></svg>
                        </span>
                        <p class="font-heading mt-3 text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectKpis['active_total'] }} Proyek</p>
                        <div class="mt-2 flex items-center justify-between text-[11px]">
                            <span class="text-[#466482] dark:text-[#d6e4f2]">Aktif</span>
                            <span class="font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $counts['total_clients'] }} klien</span>
                        </div>
                    </a>

                    <a href="{{ route('projects.index', ['tab' => 'list']) }}" class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 hover:border-[#336699] dark:border-[#4b79a6] dark:bg-[#2a5682] dark:hover:border-[#fff6ca]">
                        <span class="grid h-7 w-7 place-items-center rounded-[4px] bg-[#a62b2b] text-[#fff6ca] dark:bg-[#ffe0e0] dark:text-[#336699]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><path d="M12 9v4M12 17h.01"></path></svg>
                        </span>
                        <p class="font-heading mt-3 text-base font-medium text-[#336699] tabular-nums dark:text-[#fff6ca]">{{ $projectKpis['overdue_total'] }} Proyek</p>
                        <div class="mt-2 flex items-center justify-between text-[11px]">
                            <span class="text-[#466482] dark:text-[#d6e4f2]">Terlambat</span>
                            <span class="font-semibold text-[#a62b2b] dark:text-[#ffe0e0]">tinjau</span>
                        </div>
                    </a>
                </div>

                {{-- Compact Activity Feed --}}
                <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-4 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Aktivitas</h2>
                        <a href="{{ route('projects.index', ['tab' => 'comments']) }}" class="text-[11px] font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Semua</a>
                    </div>
                    <ul class="space-y-3">
                        @forelse ($activities->take(4) as $act)
                            <li class="flex items-start gap-2.5">
                                <span class="font-heading mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-[2px] bg-[#336699] text-[10px] font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">
                                    {{ $act->user?->initials() ?? 'SY' }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-[11px] leading-snug text-[#336699] dark:text-[#fff6ca]">
                                        <span class="font-semibold">{{ $act->user?->full_name ?? 'Sistem' }}</span>
                                        <span class="text-[#466482] dark:text-[#d6e4f2]"> {{ $act->description }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-[#466482] dark:text-[#d6e4f2]">{{ $act->created_at?->diffForHumans(null, true, true) }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="py-3 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada aktivitas.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            {{-- 5. Center: 15-Week Activity Contribution Heatmap --}}
            <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 xl:col-span-6 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-heading text-xl font-medium text-[#336699] dark:text-[#fff6ca]">Aktivitas</h2>
                        <p class="mt-0.5 text-xs text-[#466482] tabular-nums dark:text-[#d6e4f2]">
                            {{ $heatmap['total_count'] }} aktivitas &amp; tugas selesai dalam 15 minggu terakhir
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 text-[11px] text-[#466482] dark:text-[#d6e4f2]">
                        <span>Sedikit</span>
                        <span class="heatmap-empty h-3.5 w-3.5 rounded-[2px]" aria-hidden="true"></span>
                        <span class="h-3.5 w-3.5 rounded-[2px] bg-[#dfd295] dark:bg-[#4b79a6]" aria-hidden="true"></span>
                        <span class="h-3.5 w-3.5 rounded-[2px] bg-[#617c96] dark:bg-[#9ec2e6]" aria-hidden="true"></span>
                        <span class="h-3.5 w-3.5 rounded-[2px] bg-[#204b75] dark:bg-[#ffe885]" aria-hidden="true"></span>
                        <span class="h-3.5 w-3.5 rounded-[2px] bg-[#336699] dark:bg-[#fff6ca]" aria-hidden="true"></span>
                        <span>Banyak</span>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto pb-1">
                    <div class="min-w-[440px]">
                        {{-- Month Labels --}}
                        <div class="mb-2 grid grid-cols-15 gap-1.5 text-[11px] font-medium text-[#466482] dark:text-[#d6e4f2]" style="grid-template-columns: repeat(15, minmax(0, 1fr));">
                            @foreach ($heatmap['columns'] as $col)
                                <span class="truncate">{{ $col['month_label'] }}</span>
                            @endforeach
                        </div>

                        {{-- 15 Columns x 7 Rows Grid --}}
                        <div class="grid gap-1.5" style="grid-template-columns: repeat(15, minmax(0, 1fr));" role="img" aria-label="Peta aktivitas 15 minggu terakhir: total {{ $heatmap['total_count'] }} aktivitas">
                            @foreach ($heatmap['columns'] as $col)
                                <div class="grid grid-rows-7 gap-1.5">
                                    @foreach ($col['days'] as $cell)
                                        @php
                                            $cellCls = match ($cell['level']) {
                                                4 => 'bg-[#336699] dark:bg-[#fff6ca]',
                                                3 => 'bg-[#204b75] dark:bg-[#ffe885]',
                                                2 => 'bg-[#617c96] dark:bg-[#9ec2e6]',
                                                1 => 'bg-[#dfd295] dark:bg-[#4b79a6]',
                                                default => 'heatmap-empty',
                                            };
                                        @endphp
                                        <span
                                            title="{{ $cell['formatted'] }}: {{ $cell['count'] }} aktivitas"
                                            class="aspect-square w-full rounded-[2px] {{ $cellCls }} {{ $cell['is_future'] ? 'opacity-30' : '' }}"
                                        ></span>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- 6. Right Stack: Upcoming Timeline + Project Progress Preview --}}
            <div class="space-y-4 xl:col-span-3">
                <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Mendatang</h2>
                        <div class="inline-flex rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-0.5 text-[10px] font-semibold dark:border-[#9ec2e6] dark:bg-[#336699]">
                            <button type="button" @click="upcomingFilter = 'week'" :class="upcomingFilter === 'week' ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]' : 'text-[#466482] dark:text-[#d6e4f2]'" class="rounded-[2px] px-2 py-1">Minggu Ini</button>
                            <button type="button" @click="upcomingFilter = 'all'" :class="upcomingFilter === 'all' ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]' : 'text-[#466482] dark:text-[#d6e4f2]'" class="rounded-[2px] px-2 py-1">Semua</button>
                        </div>
                    </div>

                    @php $hasAnyUpcoming = $upcomingGroups['today']->isNotEmpty() || $upcomingGroups['tomorrow']->isNotEmpty() || $upcomingGroups['later']->isNotEmpty(); @endphp

                    @if (!$hasAnyUpcoming)
                        <p class="py-6 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada tenggat tugas atau jadwal follow-up mendatang.</p>
                    @else
                        <div class="space-y-4 text-xs">
                            @if ($upcomingGroups['today']->isNotEmpty())
                                <div>
                                    <p class="mb-2 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Hari Ini</p>
                                    <div class="space-y-2.5">
                                        @foreach ($upcomingGroups['today'] as $item)
                                            <a href="{{ $item['url'] }}" class="flex items-start justify-between gap-2 border-l-2 border-[#204b75] pl-2.5 hover:opacity-80 dark:border-[#ffe885]">
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $item['title'] }}</p>
                                                    <p class="truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $item['subtitle'] }}</p>
                                                </div>
                                                <span class="shrink-0 text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $item['time_label'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($upcomingGroups['tomorrow']->isNotEmpty())
                                <div>
                                    <p class="mb-2 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Besok</p>
                                    <div class="space-y-2.5">
                                        @foreach ($upcomingGroups['tomorrow'] as $item)
                                            <a href="{{ $item['url'] }}" class="flex items-start justify-between gap-2 border-l-2 border-[#617c96] pl-2.5 hover:opacity-80 dark:border-[#9ec2e6]">
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $item['title'] }}</p>
                                                    <p class="truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $item['subtitle'] }}</p>
                                                </div>
                                                <span class="shrink-0 text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $item['time_label'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($upcomingGroups['later']->isNotEmpty())
                                <div x-show="upcomingFilter === 'all' || {{ $upcomingGroups['later']->where('is_this_week', true)->isNotEmpty() ? 'true' : 'false' }}">
                                    <p class="mb-2 text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase dark:text-[#d6e4f2]">Berikutnya</p>
                                    <div class="space-y-2.5">
                                        @foreach ($upcomingGroups['later'] as $item)
                                            <a
                                                href="{{ $item['url'] }}"
                                                x-show="upcomingFilter === 'all' || {{ $item['is_this_week'] ? 'true' : 'false' }}"
                                                class="flex items-start justify-between gap-2 border-l-2 border-[#dfd295] pl-2.5 hover:opacity-80 dark:border-[#4b79a6]"
                                            >
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $item['title'] }}</p>
                                                    <p class="truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $item['subtitle'] }}</p>
                                                </div>
                                                <span class="shrink-0 text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $item['time_label'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <a href="{{ route('projects.index', ['tab' => 'tasks']) }}" class="mt-4 flex min-h-[38px] w-full items-center justify-center rounded-[4px] border border-[#617c96] bg-[#fff6ca] text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">
                        Lihat Semua Tugas
                    </a>
                </div>

                {{-- Projects Progress Preview Card --}}
                <div class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Proyek</h2>
                        <div class="flex items-center gap-1.5">
                            <template x-if="featured.length > 1">
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="prevFeatured()" aria-label="Proyek sebelumnya" class="grid h-6 w-6 place-items-center rounded-[2px] border border-[#617c96] text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m15 18-6-6 6-6"></path></svg>
                                    </button>
                                    <button type="button" @click="nextFeatured()" aria-label="Proyek berikutnya" class="grid h-6 w-6 place-items-center rounded-[2px] border border-[#617c96] text-[#336699] dark:border-[#9ec2e6] dark:text-[#fff6ca]">
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m9 18 6-6-6-6"></path></svg>
                                    </button>
                                </div>
                            </template>
                            <a href="{{ route('projects.index') }}" class="text-[11px] font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">Semua</a>
                        </div>
                    </div>

                    <template x-if="!currentFeatured">
                        <p class="py-4 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Belum ada proyek aktif.</p>
                    </template>

                    <template x-if="currentFeatured">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a :href="currentFeatured.url" class="block truncate text-xs font-semibold text-[#336699] hover:underline dark:text-[#fff6ca]" x-text="currentFeatured.name"></a>
                                    <p class="text-[11px] text-[#466482] tabular-nums dark:text-[#d6e4f2]" x-text="currentFeatured.tasks_done + '/' + currentFeatured.tasks_total + ' tugas'"></p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span
                                        :class="currentFeatured.health_state === 'delayed'
                                            ? 'border-[#a62b2b] text-[#a62b2b] dark:border-[#ffe0e0] dark:text-[#ffe0e0]'
                                            : (currentFeatured.health_state === 'at_risk'
                                                ? 'border-[#854d0e] text-[#854d0e] dark:border-[#ffe082] dark:text-[#ffe082]'
                                                : 'border-[#1f6b48] text-[#1f6b48] dark:border-[#c2f5d8] dark:text-[#c2f5d8]')"
                                        class="rounded-[2px] border px-1.5 py-0.5 text-[10px] font-semibold"
                                        x-text="currentFeatured.health_label"
                                    ></span>
                                    <span class="font-heading text-xs font-semibold text-[#336699] tabular-nums dark:text-[#fff6ca]" x-text="currentFeatured.progress + '%'"></span>
                                </div>
                            </div>

                            <div class="relative flex items-center">
                                <div class="h-1.5 w-full rounded-[2px] bg-[#dfd295]/70 dark:bg-[#4b79a6]">
                                    <div class="h-full rounded-[2px] bg-[#336699] dark:bg-[#ffe885]" :style="'width:' + currentFeatured.progress + '%'"></div>
                                </div>
                                <span
                                    class="absolute h-3 w-3 -translate-x-1/2 rounded-full border-2 border-[#336699] bg-[#fff6ca] dark:border-[#ffe885] dark:bg-[#2a5682]"
                                    :style="'left:' + currentFeatured.progress + '%'"
                                    aria-hidden="true"
                                ></span>
                            </div>

                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex -space-x-1">
                                    <template x-for="(m, idx) in currentFeatured.members" :key="idx">
                                        <span :title="m.name" class="font-heading grid h-6 w-6 place-items-center rounded-[2px] border border-[#f5e9b2] bg-[#336699] text-[9px] font-semibold text-[#fff6ca] dark:border-[#2a5682] dark:bg-[#fff6ca] dark:text-[#336699]" x-text="m.initials"></span>
                                    </template>
                                </div>
                                <span class="text-[#466482] tabular-nums dark:text-[#d6e4f2]" x-text="'Deadline ' + currentFeatured.deadline"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        @if ($canAccessFinance)
        {{-- FINANCIAL & TREASURY STRIP (Retained Below Bento Fold) --}}
        <section class="grid grid-cols-1 items-stretch gap-4 pt-2 xl:grid-cols-12">
            {{-- Obsidian Treasury Anchor --}}
            <div class="flex flex-col justify-between rounded-[4px] border border-[#4b79a6] bg-[#336699] p-6 text-[#fff6ca] xl:col-span-4 dark:bg-[#2a5682]">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.06em] text-[#d6e4f2] uppercase">Total Saldo Kas</p>
                        <p class="font-heading mt-1.5 text-2xl font-medium tracking-[-0.02em] text-[#fff6ca] tabular-nums">
                            Rp {{ number_format($totalCash, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-[#d6e4f2]">{{ $accounts->count() }} rekening aktif perusahaan.</p>
                    </div>
                    <a href="{{ route('finance.index') }}" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#9ec2e6] px-2.5 text-xs font-semibold text-[#fff6ca] hover:bg-[#fff6ca] hover:text-[#336699]">Buku Besar</a>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-1">
                    @forelse ($accounts as $account)
                        <div class="flex items-center justify-between gap-2 rounded-[4px] border border-[#4b79a6] bg-[#244b73] px-3.5 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-xs text-[#d6e4f2]">{{ $account->name }}</p>
                                <span class="text-[10px] font-semibold tracking-[0.06em] text-[#ffe885] uppercase">{{ $account->account_type }}</span>
                            </div>
                            <p class="font-heading shrink-0 text-sm font-medium text-[#fff6ca] tabular-nums">Rp {{ number_format($account->current_balance, 0, ',', '.') }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-[#d6e4f2]">Belum ada akun keuangan aktif.</p>
                    @endforelse
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-[#4b79a6] pt-3.5 text-xs">
                    <div>
                        <p class="text-[10px] uppercase text-[#d6e4f2]">Invoice Tertunda</p>
                        <p class="font-semibold text-[#ffe082] tabular-nums">Rp {{ number_format($invoiceSummary['unpaid_total'] + $invoiceSummary['overdue_total'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase text-[#d6e4f2]">Tagihan Vendor</p>
                        <p class="font-semibold text-[#ffe0e0] tabular-nums">{{ $dueBills->count() }} aktif</p>
                    </div>
                </div>
            </div>

            {{-- Cashflow Bar Chart --}}
            <div
                x-data="{
                    months: @js($monthsData),
                    activeIdx: {{ $lastIdx }},
                    fmtRp(val) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(val || 0));
                    }
                }"
                class="rounded-[4px] border border-[#dfd295] bg-[#f5e9b2] p-5 xl:col-span-8 dark:border-[#4b79a6] dark:bg-[#2a5682]"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-heading text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">Pemasukan &amp; Pengeluaran Bulanan</h2>
                        <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">Ringkasan arus kas buku besar perusahaan.</p>
                    </div>
                    <div class="inline-flex rounded-[4px] border border-[#617c96] bg-[#fff6ca] p-0.5 dark:border-[#9ec2e6] dark:bg-[#336699]" role="group" aria-label="Filter periode grafik">
                        @foreach (['6m' => '6 Bulan', '3m' => '3 Bulan', '1m' => 'Bulan Ini'] as $pKey => $pLabel)
                            <a
                                href="{{ route('dashboard', ['period' => $pKey]) }}"
                                class="inline-flex min-h-[30px] items-center rounded-[2px] px-2.5 text-xs font-semibold whitespace-nowrap {{ $period === $pKey
                                    ? 'bg-[#336699] text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                                    : 'text-[#466482] hover:text-[#336699] dark:text-[#d6e4f2] dark:hover:text-[#fff6ca]' }}"
                            >
                                {{ $pLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if (!$cashflowHistory['has_data'])
                    <div class="mt-4 rounded-[4px] border border-dashed border-[#617c96] bg-[#fff6ca] px-4 py-10 text-center dark:border-[#9ec2e6] dark:bg-[#336699]">
                        <p class="text-xs font-medium text-[#336699] dark:text-[#fff6ca]">Belum ada data pemasukan atau pengeluaran pada periode ini.</p>
                    </div>
                @else
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-[4px] border border-[#dfd295] bg-[#fff6ca] px-4 py-2 text-xs dark:border-[#4b79a6] dark:bg-[#336699]">
                        <span class="font-semibold text-[#336699] dark:text-[#fff6ca]" x-text="months[activeIdx]?.full_label ?? ''"></span>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 tabular-nums">
                            <span class="text-[#1f6b48] dark:text-[#c2f5d8]">Masuk: <strong x-text="fmtRp(months[activeIdx]?.income)"></strong></span>
                            <span class="text-[#a62b2b] dark:text-[#ffe0e0]">Keluar: <strong x-text="fmtRp(months[activeIdx]?.expense)"></strong></span>
                            <span class="text-[#336699] dark:text-[#fff6ca]">Selisih: <strong x-text="fmtRp(months[activeIdx]?.net)"></strong></span>
                        </div>
                    </div>

                    <div class="mt-4 grid {{ $colGridClass }} items-end gap-2 border-b border-[#dfd295] pb-1 sm:gap-4 dark:border-[#4b79a6]" style="height: 152px;">
                        @foreach ($monthsData as $idx => $m)
                            @php
                                $incHeight = $m['income'] > 0 ? max(6, (int) round(($m['income'] / $maxChartVal) * 128)) : 0;
                                $expHeight = $m['expense'] > 0 ? max(6, (int) round(($m['expense'] / $maxChartVal) * 128)) : 0;
                            @endphp
                            <button
                                type="button"
                                @mouseenter="activeIdx = {{ $idx }}"
                                @focus="activeIdx = {{ $idx }}"
                                @click="activeIdx = {{ $idx }}"
                                :class="activeIdx === {{ $idx }} ? 'bg-[#fff6ca] dark:bg-[#336699]' : 'hover:bg-[#fff6ca]/60 dark:hover:bg-[#336699]/60'"
                                class="flex h-full flex-col items-center justify-end rounded-t-[2px] px-1 pt-2 transition-colors duration-150"
                                aria-label="{{ $m['full_label'] }}: pemasukan Rp {{ number_format($m['income'], 0, ',', '.') }}, pengeluaran Rp {{ number_format($m['expense'], 0, ',', '.') }}"
                            >
                                <div class="flex items-end gap-1.5">
                                    <div class="w-3 rounded-t-[2px] bg-[#1f6b48] sm:w-5 dark:bg-[#c2f5d8]" style="height: {{ $incHeight }}px;"></div>
                                    <div class="w-3 rounded-t-[2px] bg-[#a62b2b] sm:w-5 dark:bg-[#ffe0e0]" style="height: {{ $expHeight }}px;"></div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-2 grid {{ $colGridClass }} gap-2 text-center text-[11px] font-medium text-[#466482] sm:gap-4 dark:text-[#d6e4f2]">
                        @foreach ($monthsData as $idx => $m)
                            <span :class="activeIdx === {{ $idx }} ? 'font-bold text-[#336699] dark:text-[#fff6ca]' : ''">{{ $m['label'] }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
        @endif

        {{-- Quick Modal: + Tugas Baru --}}
        <x-editorial-modal show="newTaskModal" title="Tambah Tugas Baru" subtitle="Tambahkan tugas cepat langsung ke proyek aktif." maxWidth="max-w-md">
            @if ($assignableProjects->isEmpty())
                <p class="text-xs text-[#466482] dark:text-[#d6e4f2]">
                    Belum ada proyek terdaftar. Buat proyek terlebih dahulu di halaman <a href="{{ route('projects.index') }}" class="font-semibold text-[#204b75] underline dark:text-[#ffe885]">Proyek &amp; Operasional</a>.
                </p>
            @else
                <form :action="newTaskAction" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="dash-task-proj" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Proyek</label>
                        <select id="dash-task-proj" @change="updateTaskAction($event.target)" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                            @foreach ($assignableProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }} ({{ $proj->project_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dash-task-title" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Judul Tugas</label>
                        <input id="dash-task-title" name="title" type="text" required placeholder="Contoh: Finalisasi desain halaman layanan" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="dash-task-pri" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Prioritas</label>
                            <select id="dash-task-pri" name="priority" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div>
                            <label for="dash-task-due" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Deadline</label>
                            <input id="dash-task-due" name="due_date" type="date" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        </div>
                    </div>
                    <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">Simpan Tugas</button>
                </form>
            @endif
        </x-editorial-modal>
    </div>
@endsection
