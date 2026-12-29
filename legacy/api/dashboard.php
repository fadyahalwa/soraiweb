<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';

require_auth();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method tidak diizinkan'], 405);
}

$pdo = db();

$upcomingDeadlines = [];
try {
    $stmt = $pdo->query("
        SELECT
            p.id,
            p.project_code,
            p.name,
            p.deadline,
            p.status,
            p.priority,
            c.name AS client_name
        FROM projects p
        LEFT JOIN clients c ON c.id = p.client_id
        WHERE p.deadline IS NOT NULL
          AND p.status IN ('planning', 'in_progress', 'on_hold', 'review')
        ORDER BY p.deadline ASC
        LIMIT 6
    ");
    $upcomingDeadlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('dashboard deadlines error: ' . $e->getMessage());
}

$recentActivities = [];
try {
    $stmt = $pdo->query("
        SELECT
            a.id,
            a.action,
            a.entity_type,
            a.entity_id,
            a.description,
            a.created_at,
            u.full_name AS user_name
        FROM activities a
        LEFT JOIN users u ON u.id = a.user_id
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 8
    ");
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('dashboard activities error: ' . $e->getMessage());
}

$counts = [
    'active_projects' => 0,
    'active_clients' => 0,
    'open_tasks' => 0,
    'unpaid_invoices' => 0,
];

$countQueries = [
    'active_projects' => "SELECT COUNT(*) FROM projects WHERE status IN ('planning','in_progress','on_hold','review')",
    'active_clients' => "SELECT COUNT(*) FROM clients WHERE status = 'active'",
    'open_tasks' => "SELECT COUNT(*) FROM project_tasks WHERE status IN ('todo','in_progress','review','blocked')",
    'unpaid_invoices' => "SELECT COUNT(*) FROM invoices WHERE status IN ('sent','partial','overdue')",
];

foreach ($countQueries as $key => $sql) {
    try {
        $counts[$key] = (int)$pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        error_log("dashboard count {$key} error: " . $e->getMessage());
    }
}

json_response([
    'upcoming_deadlines' => $upcomingDeadlines,
    'recent_activities' => $recentActivities,
    'counts' => $counts,
]);
