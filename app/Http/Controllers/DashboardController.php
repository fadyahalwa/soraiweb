<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Bill;
use App\Models\Client;
use App\Models\Communication;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\FinanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $period = (string) $request->query('period', '6m');
        if (! in_array($period, ['6m', '3m', '1m'], true)) {
            $period = '6m';
        }
        $chartMonths = match ($period) {
            '1m' => 1,
            '3m' => 3,
            default => 6,
        };

        $today = now()->startOfDay();
        $tomorrow = $today->copy()->addDay();
        $weekEnd = $today->copy()->addDays(6)->endOfDay();

        // Task & focus metrics
        $allTasks = ProjectTask::with(['project', 'assignee.user'])->get();
        $taskStats = [
            'total' => $allTasks->count(),
            'done' => $allTasks->where('status', 'done')->count(),
            'open' => $allTasks->where('status', '!=', 'done')->count(),
            'urgent' => $allTasks->where('priority', 'urgent')->where('status', '!=', 'done')->count(),
        ];

        $priorityOrder = ['urgent' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        $focusTasks = $allTasks
            ->where('status', '!=', 'done')
            ->sortBy(function (ProjectTask $t) use ($priorityOrder) {
                $pRank = $priorityOrder[$t->priority] ?? 4;
                $dRank = $t->due_date ? $t->due_date->format('Ymd') : '99999999';
                return "{$pRank}-{$dRank}-{$t->id}";
            })
            ->take(8)
            ->values();

        // Project health & KPI classification
        $allProjects = Project::with(['client', 'members.user', 'tasks'])
            ->where('status', '!=', 'cancelled')
            ->orderByRaw('deadline IS NULL, deadline ASC')
            ->orderByDesc('id')
            ->get();

        $onTrack = 0;
        $atRisk = 0;
        $delayed = 0;
        $dueTotal = 0;
        $dueToday = 0;
        $completedTotal = 0;
        $activeTotal = 0;
        $overdueTotal = 0;

        $featuredProjects = [];

        foreach ($allProjects as $p) {
            $isCompleted = $p->status === 'completed';
            $isActive = in_array($p->status, ['planning', 'in_progress', 'on_hold', 'review'], true);
            $deadline = $p->deadline ? $p->deadline->copy()->startOfDay() : null;

            if ($isCompleted) {
                $completedTotal++;
            }
            if ($isActive && in_array($p->status, ['planning', 'in_progress', 'review'], true)) {
                $activeTotal++;
            }
            if ($isActive && $deadline) {
                $dueTotal++;
                if ($deadline->equalTo($today)) {
                    $dueToday++;
                }
            }

            if ($isActive && $deadline && $deadline->lt($today)) {
                $delayed++;
                $overdueTotal++;
                $healthState = 'delayed';
                $healthLabel = 'Terlambat';
            } elseif ($isActive && ($p->status === 'on_hold' || ($deadline && $deadline->lte($today->copy()->addDays(7))))) {
                $atRisk++;
                $healthState = 'at_risk';
                $healthLabel = 'Berisiko';
            } else {
                $onTrack++;
                $healthState = 'on_track';
                $healthLabel = 'Sesuai Jadwal';
            }

            if ($isActive) {
                $tTotal = $p->tasks->count();
                $tDone = $p->tasks->where('status', 'done')->count();
                $featuredProjects[] = [
                    'id' => $p->id,
                    'code' => $p->project_code,
                    'name' => $p->name,
                    'client' => $p->client?->name ?? '-',
                    'tasks_done' => $tDone,
                    'tasks_total' => $tTotal,
                    'progress' => (int) $p->progress_percent,
                    'health_state' => $healthState,
                    'health_label' => $healthLabel,
                    'deadline' => $deadline ? $deadline->format('d M Y') : '-',
                    'url' => route('projects.index', ['selected' => $p->id]),
                    'members' => $p->members->take(3)->map(fn ($emp) => [
                        'initials' => $emp->user?->initials() ?? 'SW',
                        'name' => $emp->user?->full_name ?? $emp->employee_code,
                    ])->values()->all(),
                ];
            }
        }

        $healthTotal = $onTrack + $atRisk + $delayed;
        $healthScore = $healthTotal > 0 ? (int) round(($onTrack / $healthTotal) * 100) : 0;
        $healthStatusLabel = match (true) {
            $healthTotal === 0 => 'Belum Ada Proyek',
            $healthScore >= 75 => 'Sehat',
            $healthScore >= 45 => 'Waspada',
            default => 'Kritis',
        };

        $projectHealth = [
            'score' => $healthScore,
            'status_label' => $healthStatusLabel,
            'active_ticks' => (int) round(($healthScore / 100) * 32),
            'on_track' => $onTrack,
            'at_risk' => $atRisk,
            'delayed' => $delayed,
            'total' => $healthTotal,
        ];

        $projectKpis = [
            'due_total' => $dueTotal,
            'due_today' => $dueToday,
            'completed_total' => $completedTotal,
            'active_total' => $activeTotal,
            'overdue_total' => $overdueTotal,
        ];

        // Focus score (0-100 weighted from real task completion & on-track projects)
        $hasTaskData = $taskStats['total'] > 0;
        $hasProjectData = $healthTotal > 0;
        if (! $hasTaskData && ! $hasProjectData) {
            $focusScore = 0;
            $focusScoreLabel = 'Belum Ada Data';
        } else {
            $taskRatio = $hasTaskData ? ($taskStats['done'] / $taskStats['total']) * 100 : null;
            $projRatio = $hasProjectData ? ($onTrack / $healthTotal) * 100 : null;
            $focusScore = (int) round(match (true) {
                $taskRatio !== null && $projRatio !== null => ($taskRatio * 0.55) + ($projRatio * 0.45),
                $taskRatio !== null => $taskRatio,
                default => $projRatio,
            });
            $focusScoreLabel = match (true) {
                $focusScore >= 80 => 'Optimal',
                $focusScore >= 50 => 'Stabil',
                default => 'Perlu Perhatian',
            };
        }

        // 15-week activity & completed task contribution heatmap
        $endOfWeek = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $startHeatmap = $endOfWeek->copy()->subDays(15 * 7 - 1)->startOfDay();

        $activityDaily = DB::table('activities')
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->where('created_at', '>=', $startHeatmap->toDateTimeString())
            ->groupByRaw('DATE(created_at)')
            ->pluck('c', 'd')
            ->all();

        $completedTasksDaily = DB::table('project_tasks')
            ->selectRaw('DATE(completed_at) as d, COUNT(*) as c')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $startHeatmap->toDateTimeString())
            ->groupByRaw('DATE(completed_at)')
            ->pluck('c', 'd')
            ->all();

        $dailyTotals = [];
        $maxDay = 0;
        $heatmapTotal = 0;
        $cursor = $startHeatmap->copy();
        while ($cursor->lte($endOfWeek)) {
            $key = $cursor->toDateString();
            $cnt = (int) ($activityDaily[$key] ?? 0) + (int) ($completedTasksDaily[$key] ?? 0);
            $dailyTotals[$key] = $cnt;
            $heatmapTotal += $cnt;
            if ($cnt > $maxDay) {
                $maxDay = $cnt;
            }
            $cursor->addDay();
        }

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $columns = [];
        $prevMonth = null;
        for ($w = 0; $w < 15; $w++) {
            $weekStart = $startHeatmap->copy()->addDays($w * 7);
            $monthNum = (int) $weekStart->format('n');
            $monthLabel = $monthNum !== $prevMonth ? $shortMonths[$monthNum] : '';
            $prevMonth = $monthNum;

            $days = [];
            for ($d = 0; $d < 7; $d++) {
                $cellDate = $weekStart->copy()->addDays($d);
                $key = $cellDate->toDateString();
                $cnt = $dailyTotals[$key] ?? 0;
                $level = 0;
                if ($cnt > 0 && $maxDay > 0) {
                    $ratio = $cnt / $maxDay;
                    $level = match (true) {
                        $ratio >= 0.75 => 4,
                        $ratio >= 0.5 => 3,
                        $ratio >= 0.25 => 2,
                        default => 1,
                    };
                }
                $days[] = [
                    'date' => $key,
                    'formatted' => $cellDate->translatedFormat('d M Y'),
                    'count' => $cnt,
                    'level' => $level,
                    'is_future' => $cellDate->gt($today),
                ];
            }
            $columns[] = [
                'month_label' => $monthLabel,
                'days' => $days,
            ];
        }

        $heatmap = [
            'total_count' => $heatmapTotal,
            'columns' => $columns,
        ];

        // Upcoming grouped timeline (tasks + client follow-ups)
        $timelineItems = collect();
        foreach ($allTasks->where('status', '!=', 'done')->whereNotNull('due_date') as $t) {
            $dt = $t->due_date->copy()->startOfDay();
            if ($dt->lt($today)) {
                continue;
            }
            $timelineItems->push([
                'title' => $t->title,
                'subtitle' => $t->project?->name ?? 'Tugas',
                'date_obj' => $dt,
                'time_label' => $dt->format('d M'),
                'is_today' => $dt->equalTo($today),
                'is_tomorrow' => $dt->equalTo($tomorrow),
                'is_this_week' => $dt->lte($weekEnd),
                'url' => route('projects.index', ['selected' => $t->project_id]),
            ]);
        }

        $upcomingComms = Communication::with('client')
            ->whereNotNull('follow_up_at')
            ->where('follow_up_at', '>=', $today->toDateTimeString())
            ->orderBy('follow_up_at')
            ->limit(8)
            ->get();

        foreach ($upcomingComms as $comm) {
            $dt = $comm->follow_up_at->copy();
            $timelineItems->push([
                'title' => $comm->subject ?: ('Follow-up ' . ucfirst($comm->channel)),
                'subtitle' => $comm->client?->name ?? 'Klien',
                'date_obj' => $dt,
                'time_label' => $dt->format('H:i'),
                'is_today' => $dt->isSameDay($today),
                'is_tomorrow' => $dt->isSameDay($tomorrow),
                'is_this_week' => $dt->lte($weekEnd),
                'url' => route('clients.index', ['tab' => 'communications']),
            ]);
        }

        $sortedUpcoming = $timelineItems->sortBy(fn ($i) => $i['date_obj']->timestamp)->values();
        $upcomingGroups = [
            'today' => $sortedUpcoming->where('is_today', true)->take(3)->values(),
            'tomorrow' => $sortedUpcoming->where('is_tomorrow', true)->take(3)->values(),
            'later' => $sortedUpcoming->where('is_today', false)->where('is_tomorrow', false)->take(4)->values(),
        ];

        // Financial & existing dashboard data
        $accounts = $finance->accountsWithBalances();
        $totalCash = (float) $accounts->sum('current_balance');
        $currentMonth = now()->format('Y-m');
        $summary = $finance->monthlySummary($currentMonth);
        $cashflowHistory = $finance->cashflowHistory($chartMonths);
        $recentTransactions = $finance->recentTransactions(5);

        $periodTotals = [
            'income' => collect($cashflowHistory['months'])->sum('income'),
            'expense' => collect($cashflowHistory['months'])->sum('expense'),
        ];
        $periodTotals['net'] = $periodTotals['income'] - $periodTotals['expense'];

        $paidInvoicesTotal = (float) Invoice::where('status', 'paid')->sum('total');
        $paidInvoicesCount = Invoice::where('status', 'paid')->count();
        $unpaidInvoices = Invoice::with('client')->whereIn('status', ['sent', 'partial'])->orderBy('due_date')->get();
        $overdueInvoices = Invoice::with('client')->where('status', 'overdue')->orderBy('due_date')->get();

        $dueBills = Bill::with('vendor')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->limit(4)
            ->get();

        $importantNotifs = Notification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $activities = Activity::with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $counts = [
            'active_projects' => $activeTotal,
            'total_projects' => Project::count(),
            'total_clients' => Client::where('status', '!=', 'archived')->count(),
            'active_clients' => Client::where('status', 'active')->count(),
            'prospect_clients' => Client::where('status', 'prospect')->count(),
            'open_tasks' => $taskStats['open'],
            'urgent_tasks' => $taskStats['urgent'],
            'unpaid_invoices' => $unpaidInvoices->count() + $overdueInvoices->count(),
        ];

        return view('dashboard', [
            'period' => $period,
            'taskStats' => $taskStats,
            'focusScore' => $focusScore,
            'focusScoreLabel' => $focusScoreLabel,
            'focusTasks' => $focusTasks,
            'projectHealth' => $projectHealth,
            'projectKpis' => $projectKpis,
            'heatmap' => $heatmap,
            'upcomingGroups' => $upcomingGroups,
            'featuredProjects' => $featuredProjects,
            'assignableProjects' => Project::orderBy('name')->get(['id', 'name', 'project_code']),
            'accounts' => $accounts,
            'totalCash' => $totalCash,
            'summary' => $summary,
            'periodTotals' => $periodTotals,
            'cashflowHistory' => $cashflowHistory,
            'recentTransactions' => $recentTransactions,
            'currentMonthLabel' => now()->translatedFormat('F Y'),
            'invoiceSummary' => [
                'paid_count' => $paidInvoicesCount,
                'paid_total' => $paidInvoicesTotal,
                'unpaid_count' => $unpaidInvoices->count(),
                'unpaid_total' => (float) $unpaidInvoices->sum('total'),
                'overdue_count' => $overdueInvoices->count(),
                'overdue_total' => (float) $overdueInvoices->sum('total'),
                'pending_list' => $overdueInvoices->concat($unpaidInvoices)->take(4),
            ],
            'dueBills' => $dueBills,
            'importantNotifs' => $importantNotifs,
            'activities' => $activities,
            'counts' => $counts,
        ]);
    }
}
