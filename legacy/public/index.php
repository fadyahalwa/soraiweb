<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/helpers.php';
start_app_session();

if (empty($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
try {
    $pdo = db();
    $chk = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'avatar_path'");
    if ($chk && $chk->fetch()) {
        $stmt = $pdo->prepare('SELECT `avatar_path` FROM `users` WHERE `id` = :id LIMIT 1');
        $stmt->execute(['id' => (int)$user['id']]);
        $dbAvatar = $stmt->fetchColumn();
        if (is_string($dbAvatar) && $dbAvatar !== '') {
            $user['avatar_path'] = $dbAvatar;
            $_SESSION['user']['avatar_path'] = $dbAvatar;
        }
    }
} catch (Throwable $e) {
}

$avatarSrc = (string)($user['avatar_path'] ?? '');
$fullName = (string)($user['full_name'] ?? 'Founder');
$role = (string)($user['role'] ?? 'founder');
$ownership = isset($user['ownership_percentage'])
    ? (string)$user['ownership_percentage'] . '%'
    : '50%';

$positionTitle = 'Founder';
$additionalPositions = [];

try {
    $stmt = $pdo->prepare("
        SELECT p.title
        FROM employees e
        LEFT JOIN positions p ON p.id = e.position_id
        WHERE e.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([(int)$user['id']]);
    $positionTitle = $stmt->fetchColumn() ?: 'Founder';

    $stmt = $pdo->prepare("
        SELECT p.title
        FROM employee_positions ep
        JOIN positions p ON p.id = ep.position_id
        JOIN employees e ON e.id = ep.employee_id
        WHERE e.user_id = ?
        ORDER BY p.title
    ");
    $stmt->execute([(int)$user['id']]);
    $additionalPositions = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    // Gunakan jabatan default jika data gagal dimuat.
}

$positionLabel = $positionTitle;

if (!empty($additionalPositions)) {
    $positionLabel .= ' • ' . implode(' • ', $additionalPositions);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title>SORAIWEB Internal Hub</title>
  <style>
    :root {
      --bg: #f5f7fb;
      --surface: #ffffff;
      --surface-2: #f8fafc;
      --border: #e2e8f0;
      --text: #0f172a;
      --muted: #64748b;
      --accent: #4f46e5;
      --accent-hover: #4338ca;
      --accent-soft: #eef2ff;
      --ok-bg: #dcfce7;
      --ok-text: #15803d;
      --warn-bg: #fef3c7;
      --warn-text: #b45309;
      --err-bg: #fee2e2;
      --err-text: #b91c1c;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      background: var(--bg);
      color: var(--text);
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }

    .app {
      min-height: 100vh;
      display: grid;
      grid-template-columns: 256px 1fr;
    }

    /* Sidebar */
    aside {
      background: var(--surface);
      border-right: 1px solid var(--border);
      padding: 18px 14px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 18px;
      position: sticky;
      top: 0;
      height: 100vh;
      overflow-y: auto;
    }

    .brand-box {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 4px 6px 14px;
      border-bottom: 1px solid var(--border);
    }

    .brand-logo {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: var(--text);
      color: #ffffff;
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 13px;
      flex-shrink: 0;
    }

    .brand-title { font-weight: 700; font-size: 14px; line-height: 1.2; }
    .brand-sub { font-size: 11px; color: var(--muted); }

    .nav-group { margin-top: 14px; }
    .nav-label {
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--muted);
      padding: 0 10px 6px;
      text-transform: uppercase;
    }

    .nav-btn {
      width: 100%;
      border: 0;
      background: transparent;
      color: var(--text);
      padding: 9px 10px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      gap: 9px;
      font-size: 13px;
      font-weight: 500;
      text-align: left;
      cursor: pointer;
    }

    .nav-btn:hover { background: var(--surface-2); }
    .nav-btn.active {
      background: var(--accent-soft);
      color: var(--accent);
      font-weight: 600;
    }

    .erd-card {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px;
    }

    .erd-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .erd-pill {
      font-size: 10px;
      background: var(--ok-bg);
      color: var(--ok-text);
      padding: 2px 7px;
      border-radius: 999px;
      font-weight: 700;
    }

    /* Main Column */
    .main-col {
      min-width: 0;
      display: flex;
      flex-direction: column;
    }

    header {
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      padding: 14px 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .page-title { font-size: 20px; font-weight: 700; margin: 0; }
    .header-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    .user-chip {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 4px 10px 4px 6px;
      border: 1px solid var(--border);
      border-radius: 10px;
      background: var(--surface-2);
      font-size: 12px;
      font-weight: 600;
    }

    button {
      height: 36px;
      padding: 0 13px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }

    button:hover:not(:disabled) { background: var(--surface-2); }
    button.primary {
      background: var(--accent);
      border-color: var(--accent);
      color: #ffffff;
    }
    button.primary:hover:not(:disabled) { background: var(--accent-hover); }
    button.sm { height: 28px; padding: 0 10px; font-size: 12px; border-radius: 8px; }

    main {
      padding: 24px 28px 40px;
      max-width: 1260px;
      width: 100%;
      display: grid;
      gap: 20px;
    }

    .view { display: none; gap: 20px; }
    .view.active { display: grid; }

    .stats-4, .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
    }

    .stat-card {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px;
      display: grid;
      gap: 4px;
    }
    .stat-card strong { font-size: 18px; font-variant-numeric: tabular-nums; }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 20px;
    }

    .kpi-label { font-size: 12px; color: var(--muted); font-weight: 500; }
    .kpi-val { font-size: 24px; font-weight: 800; margin: 8px 0 4px; font-variant-numeric: tabular-nums; }
    .kpi-val.pos { color: #16a34a; }
    .kpi-val.neg { color: #dc2626; }
    .kpi-sub { font-size: 12px; color: var(--muted); }

    .overview-grid {
      display: grid;
      grid-template-columns: 1.55fr 1fr;
      gap: 18px;
      align-items: start;
    }

    .section-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }

    .section-title { margin: 0; font-size: 16px; font-weight: 700; }
    .section-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }

    .progress-bar {
      width: 100%;
      height: 7px;
      background: #e2e8f0;
      border-radius: 999px;
      overflow: hidden;
      margin-bottom: 14px;
    }
    .progress-fill {
      height: 100%;
      background: var(--accent);
      border-radius: 999px;
      transition: width 0.25s ease;
    }

    .phase-list, .deadline-list { display: grid; gap: 10px; }
    .phase-item {
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      cursor: pointer;
      background: var(--surface);
    }
    .phase-item:hover { border-color: #cbd5e1; background: var(--surface-2); }
    .phase-tag { font-size: 11px; color: var(--accent); font-weight: 700; }
    .phase-name { font-size: 13px; font-weight: 600; margin-top: 2px; }

    .deadline-item {
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }

    .badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: #f1f5f9;
      color: #334155;
      white-space: nowrap;
    }
    .badge.done, .badge.paid { background: var(--ok-bg); color: var(--ok-text); }
    .badge.prog { background: var(--warn-bg); color: var(--warn-text); }

    .accounts-strip { display: flex; gap: 10px; flex-wrap: wrap; }
    .account-chip {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
      min-width: 210px;
    }

    .toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 12px;
    }

    input, select {
      height: 38px;
      padding: 0 11px;
      border: 1px solid var(--border);
      border-radius: 10px;
      font-size: 13px;
      background: var(--surface);
      color: var(--text);
    }

    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td {
      text-align: left;
      padding: 11px 8px;
      border-bottom: 1px solid var(--border);
      vertical-align: middle;
    }
    th { color: var(--muted); font-size: 12px; font-weight: 600; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .muted { color: var(--muted); }

    .msg {
      display: none;
      padding: 10px 12px;
      border-radius: 10px;
      font-size: 13px;
      margin-bottom: 12px;
    }
    .msg.ok { display: block; background: var(--ok-bg); color: var(--ok-text); }
    .msg.err { display: block; background: var(--err-bg); color: var(--err-text); }

    /* Modal Catat Transaksi */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.45);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      z-index: 50;
    }
    .modal-backdrop.open { display: flex; }
    .modal-card {
      width: 100%;
      max-width: 440px;
      background: var(--surface);
      border-radius: 16px;
      border: 1px solid var(--border);
      padding: 22px;
    }
    .field { margin-bottom: 12px; }
    label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 5px; }
    .field input, .field select { width: 100%; }

    .form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.form-grid input,
.form-grid select {
  width: 100%;
}

@media (max-width: 780px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

    @media (max-width: 1024px) {
      .stats-4, .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .overview-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 780px) {
      .app { grid-template-columns: 1fr; }
      aside { position: static; height: auto; }
      .stats-4, .stats-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="app">
    <aside>
      <div>
        <div class="brand-box">
          <div class="brand-logo">SW</div>
          <div>
            <div class="brand-title">SORAIWEB</div>
            <div class="brand-sub">Internal Hub</div>
          </div>
        </div>

        <div class="nav-group">
          <div class="nav-label">Overview &amp; Roadmap</div>
          <button class="nav-btn active" data-view="overview" type="button">Dashboard</button>
        </div>

        <div class="nav-group">
          <button class="nav-btn" data-view="finance" type="button">Keuangan &amp; Pembukuan</button>
        </div>

        <div class="nav-group">
          <button class="nav-btn" data-view="operations" type="button">Proyek &amp; Operasional</button>
        </div>

        <div class="nav-group">
          <button class="nav-btn" data-view="crm" type="button">Klien, Layanan &amp; CRM</button>
        </div>

        <div class="nav-group">
          <button class="nav-btn" data-view="payroll" type="button">Pendiri &amp; Pembagian Laba</button>
        </div>

        <div class="nav-group">
          <button class="nav-btn" data-view="wiki" type="button">Wiki, Legal &amp; Brand</button>
        </div>
      </div>

      <div class="erd-card">
        <div class="erd-top">
          <span>Arsitektur ERD</span>
          <span class="erd-pill">Aktif</span>
        </div>
        <div class="muted" style="font-size:11px;">7 Modul • 53 Tabel Terintegrasi</div>
      </div>
    </aside>

    <div class="main-col">
      <header>
        <h1 id="pageTitle" class="page-title">Dashboard Overview</h1>
        <div class="header-actions">
          <div class="user-chip">
            <img
              id="navAvatar"
              src="<?= htmlspecialchars($avatarSrc, ENT_QUOTES, 'UTF-8') ?>"
              alt="Avatar"
              style="width:24px;height:24px;border-radius:999px;object-fit:cover;<?= $avatarSrc === '' ? 'display:none;' : '' ?>"
              onerror="this.style.display='none'"
            >
            <span>
    <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
    <small style="display:block;color:#64748b;font-weight:400;">
        <?= htmlspecialchars($positionLabel, ENT_QUOTES, 'UTF-8') ?>
        • <?= htmlspecialchars($ownership, ENT_QUOTES, 'UTF-8') ?>
    </small>
</span>
          </div>
          <input id="avatarInput" type="file" accept="image/jpeg,image/png,image/webp" style="display:none;">
          <button id="avatarBtn" type="button">Ganti Foto</button>
          <button id="openTxBtn" class="primary" type="button">+ Catat Transaksi</button>
          <button id="logoutBtn" type="button">Keluar</button>
        </div>
      </header>

      <main>
        <!-- VIEW: OVERVIEW -->
        <section id="view-overview" class="view active">
          <div class="stats-4">
            <div class="card">
              <div class="kpi-label">Total Saldo Kas</div>
              <div id="kpiCash" class="kpi-val">Rp 0</div>
              <div id="kpiCashSub" class="kpi-sub">Akumulasi rekening perusahaan</div>
            </div>
            <div class="card">
              <div class="kpi-label">Pemasukan Bulan Ini</div>
              <div id="kpiIncome" class="kpi-val pos">Rp 0</div>
              <div class="kpi-sub">Pembayaran proyek &amp; layanan</div>
            </div>
            <div class="card">
              <div class="kpi-label">Pengeluaran Bulan Ini</div>
              <div id="kpiExpense" class="kpi-val neg">Rp 0</div>
              <div class="kpi-sub">Hosting, domain &amp; operasional</div>
            </div>
            <div class="card">
              <div class="kpi-label">Net Cashflow</div>
              <div id="kpiNet" class="kpi-val">Rp 0</div>
              <div class="kpi-sub">Selisih pemasukan - pengeluaran</div>
            </div>
          </div>

          <div class="overview-grid">
            <div class="card">
              <div class="section-head">
                <div>
                  <h2 class="section-title">Priority Roadmap Tracker (Phase 1–5)</h2>
                  <div class="section-sub">Klik fase untuk mengubah status progres persiapan perusahaan</div>
                </div>
                <span id="roadmapPct" class="badge prog">40% Selesai</span>
              </div>
              <div class="progress-bar">
                <div id="roadmapBar" class="progress-fill" style="width:40%;"></div>
              </div>
              <div id="roadmapList" class="phase-list"></div>
            </div>

            <div class="card">
              <div class="section-head">
                <div>
                  <h2 class="section-title">Tenggat Waktu Terdekat</h2>
                  <div class="section-sub">Deadline proyek aktif dari database</div>
                </div>
              </div>
              <div id="deadlineList" class="deadline-list">
                <div class="muted" style="font-size:13px;">Memuat tenggat proyek...</div>
              </div>
            </div>
          </div>

          <div class="overview-grid">
            <div class="card">
              <div class="section-head">
                <h2 class="section-title">Saldo Akun Keuangan</h2>
                <button class="sm" type="button" onclick="switchView('finance')">Buka Pembukuan</button>
              </div>
              <div id="accountsStrip" class="accounts-strip">
                <span class="muted">Memuat akun...</span>
              </div>
            </div>

            <div class="card">
              <div class="section-head">
                <div>
                  <h2 class="section-title">Aktivitas Terbaru</h2>
                  <div class="section-sub">Riwayat aksi sistem terbaru</div>
                </div>
              </div>
              <div id="activityList" class="deadline-list">
                <div class="muted" style="font-size:13px;">Memuat aktivitas...</div>
              </div>
            </div>
          </div>
        </section>

        <!-- VIEW: FINANCE -->
        <section id="view-finance" class="view">
          <div class="card">
            <div class="toolbar">
              <div>
                <h2 class="section-title">Keuangan &amp; Pembukuan</h2>
                <div class="section-sub">Riwayat transaksi tersinkronisasi dengan <code>financial_accounts</code></div>
              </div>
              <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <input id="monthFilter" type="month" style="width:auto;">
                <button id="reloadBtn" type="button">Muat Ulang</button>
                <button type="button" class="primary" onclick="openTxModal()">+ Catat Transaksi</button>
              </div>
            </div>
            <div style="overflow-x:auto;">
              <table>
                <thead>
                  <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Tipe</th>
                    <th>Kategori</th>
                    <th class="num">Nominal</th>
                  </tr>
                </thead>
                <tbody id="txBody">
                  <tr><td colspan="5" class="muted">Memuat data...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
<!-- VIEW: PROFIT DISTRIBUTION -->
<section id="view-payroll" class="view">
  <div class="card">
    <div class="toolbar">
      <div>
        <h2 class="section-title">Pendiri &amp; Pembagian Laba</h2>
        <p class="muted">Pembagian laba bersih bulanan untuk dua pendiri dan dana cadangan.</p>
      </div>
      <form id="payrollForm" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <input id="payrollPeriod" type="month" value="<?= date('Y-m') ?>" style="width:auto;" required>
        <input id="payrollNotes" type="text" placeholder="Catatan draft (opsional)" style="width:200px;">
        <button class="primary" type="submit">Buat Draft</button>
      </form>
    </div>

    <div id="payrollMsg" class="msg"></div>

    <div class="stats-grid" id="profitSummary">
      <div class="stat-card">
        <span class="muted">Laba Bersih</span>
        <strong id="netProfit">Rp0</strong>
      </div>
      <div class="stat-card">
        <span class="muted">Bagian Pendiri 1</span>
        <strong id="founderShare1">Rp0</strong>
      </div>
      <div class="stat-card">
        <span class="muted">Bagian Pendiri 2</span>
        <strong id="founderShare2">Rp0</strong>
      </div>
      <div class="stat-card">
        <span class="muted">Dana Cadangan</span>
        <strong id="reserveShare">Rp0</strong>
      </div>
    </div>

    <h3 style="margin:20px 0 10px; font-size:14px;">Status Persetujuan</h3>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Pendiri</th>
            <th class="num">Bagian Laba</th>
            <th>Persetujuan</th>
            <th>Status Pembayaran</th>
            <th class="num">Aksi</th>
          </tr>
        </thead>
        <tbody id="founderBody">
          <tr><td colspan="5" class="muted">Memuat data...</td></tr>
        </tbody>
      </table>
    </div>

    <h3 style="margin:22px 0 10px; font-size:14px;">Riwayat Pembagian Laba</h3>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Periode</th>
            <th class="num">Total Laba</th>
            <th>Status</th>
            <th>Persetujuan</th>
            <th class="num">Aksi</th>
          </tr>
        </thead>
        <tbody id="runsBody">
          <tr><td colspan="5" class="muted">Memuat data...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="section-head">
      <div>
        <h2 class="section-title">Modal Founder</h2>
        <div class="section-sub">Setoran modal tunai masing-masing pendiri yang tersinkronisasi ke buku besar</div>
      </div>
    </div>

    <div id="capitalSummary" class="stats-grid" style="margin-bottom:16px;">
      <div class="stat-card">
        <span class="muted">Total Modal Disetor</span>
        <strong id="capitalTotal">Rp0</strong>
      </div>
    </div>

    <div id="capitalMsg" class="msg"></div>

    <form id="capitalForm" class="form-grid" style="margin-bottom:18px;">
      <div>
        <label for="capitalFounderId">Pendiri</label>
        <select id="capitalFounderId" name="founder_id" required>
          <option value="">Memuat pendiri...</option>
        </select>
      </div>
      <div>
        <label for="capitalAccountId">Akun Keuangan</label>
        <select id="capitalAccountId" name="account_id" required>
          <option value="">Memuat akun...</option>
        </select>
      </div>
      <div>
        <label for="capitalAmount">Nominal (Rp)</label>
        <input id="capitalAmount" name="amount" type="number" min="1" step="0.01" required>
      </div>
      <div>
        <label for="capitalDate">Tanggal Setoran</label>
        <input id="capitalDate" name="contribution_date" type="date" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div>
        <label for="capitalDesc">Catatan</label>
        <input id="capitalDesc" name="description" type="text" placeholder="Setoran modal awal / tambahan">
      </div>
      <div style="display:flex; align-items:flex-end;">
        <button id="capitalSubmit" class="primary" type="submit" style="width:100%;">+ Catat Setoran Modal</button>
      </div>
    </form>

    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Pendiri</th>
            <th>Akun</th>
            <th>Catatan</th>
            <th class="num">Nominal</th>
          </tr>
        </thead>
        <tbody id="capitalBody">
          <tr><td colspan="5" class="muted">Memuat riwayat modal...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

        <!-- VIEW: PLACEHOLDER MODULES -->
        <section id="view-operations" class="view">
          <div class="card">
            <h2 class="section-title">Proyek &amp; Operasional</h2>
            <p class="muted" style="font-size:13px;">Modul ini siap dihubungkan ke tabel proyek/task SORAIWEB. Role aktif: <strong><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
          </div>
        </section>

        <section id="view-crm" class="view">
          <div class="card">
            <h2 class="section-title">Klien, Layanan &amp; CRM</h2>
            <p class="muted" style="font-size:13px;">Kelola katalog layanan, pricing list, dan pipeline klien SORAIWEB.</p>
          </div>
        </section>

       <section id="view-wiki" class="view">
  <div class="card">
    <div class="toolbar" style="justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
      <div>
        <h2 class="section-title">Wiki, Legal &amp; Brand</h2>
        <p class="muted" style="font-size:13px;">Pusat dokumen, perjanjian, panduan merek, dan arsip internal SORAIWEB.</p>
      </div>
      <button type="button" class="primary" id="wikiUploadToggle">
        + Upload Dokumen
      </button>
    </div>
  </div>

  <div class="card" id="wikiUploadPanel" style="display:none;">
    <h3 class="section-title">Upload Dokumen</h3>

    <form id="wikiUploadForm" enctype="multipart/form-data">
      <div class="form-grid">
        <div>
          <label for="wikiCategory">Kategori</label>
          <select id="wikiCategory" name="category_id" required>
            <option value="">Memuat kategori...</option>
          </select>
        </div>

        <div>
          <label for="wikiTitle">Nama Dokumen</label>
          <input type="text" id="wikiTitle" name="title" maxlength="180" required>
        </div>

        <div>
          <label for="wikiDocumentNumber">Nomor Dokumen</label>
          <input type="text" id="wikiDocumentNumber" name="document_number">
        </div>

        <div>
          <label for="wikiAccess">Hak Akses</label>
          <select id="wikiAccess" name="access_level">
            <option value="founder_only">Founder Only</option>
            <option value="management">Management</option>
            <option value="all">Semua Pengguna</option>
          </select>
        </div>

        <div>
          <label for="wikiIssueDate">Tanggal Dokumen</label>
          <input type="date" id="wikiIssueDate" name="issue_date">
        </div>

        <div>
          <label for="wikiExpiryDate">Tanggal Kedaluwarsa</label>
          <input type="date" id="wikiExpiryDate" name="expiry_date">
        </div>

        <div>
          <label for="wikiRelatedType">Jenis Terkait</label>
          <select id="wikiRelatedType" name="related_type">
            <option value="company">Perusahaan</option>
            <option value="client">Klien</option>
            <option value="project">Proyek</option>
            <option value="employee">Karyawan</option>
          </select>
        </div>

        <div>
          <label for="wikiFile">File Dokumen</label>
          <input type="file" id="wikiFile" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
          <small class="muted">PDF, JPG, PNG, DOC, DOCX. Maksimal 10 MB.</small>
        </div>
      </div>

      <div style="display:flex; gap:8px; margin-top:16px;">
        <button type="submit" class="btn btn-primary">Simpan Dokumen</button>
        <button type="button" class="btn" id="wikiUploadCancel">Batal</button>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="toolbar" style="justify-content:space-between; flex-wrap:wrap;">
      <h3 class="section-title">Arsip Dokumen</h3>
      <select id="wikiCategoryFilter" style="max-width:220px;">
        <option value="">Semua Kategori</option>
      </select>
    </div>

    <div id="wikiMessage" class="muted" style="font-size:13px; margin:12px 0;"></div>
    <div id="wikiDocuments">
      <p class="muted">Memuat dokumen...</p>
    </div>
  </div>
</section>
      </main>
    </div>
  </div>

  <!-- MODAL CATAT TRANSAKSI -->
  <div id="txModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
    <div class="modal-card">
      <div class="section-head">
        <h2 id="txModalTitle" class="section-title">Catat Transaksi</h2>
        <button id="closeTxBtn" type="button" class="sm">Tutup</button>
      </div>
      <div id="txMsg" class="msg"></div>
      <form id="txForm">
        <div class="field">
          <label for="account_id">Akun Keuangan</label>
          <select id="account_id" name="account_id" required>
            <option value="1">Akun #1</option>
          </select>
        </div>
        <div class="field">
          <label for="type">Tipe</label>
          <select id="type" name="type">
            <option value="income">income (Pemasukan)</option>
            <option value="expense">expense (Pengeluaran)</option>
            <option value="capital_in">capital_in (Modal Masuk)</option>
            <option value="reimbursement">reimbursement (Reimburse)</option>
          </select>
        </div>
        <div class="field">
          <label for="category">Kategori</label>
          <input id="category" name="category" type="text" value="Operasional" required>
        </div>
        <div class="field">
          <label for="amount">Nominal (Rp)</label>
          <input id="amount" name="amount" type="number" min="1" step="0.01" required>
        </div>
        <div class="field">
          <label for="transaction_date">Tanggal</label>
          <input id="transaction_date" name="transaction_date" type="date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="field">
          <label for="description">Catatan</label>
          <input id="description" name="description" type="text" placeholder="Opsional">
        </div>
        <button id="txSubmit" class="primary" type="submit" style="width:100%;">Simpan Transaksi</button>
      </form>
    </div>
  </div>

  <script>
const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta ? (csrfMeta.getAttribute('content') || '') : '';

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  })[char]);
}

async function apiFetch(url, options = {}) {
  const opts = { ...options };
  const method = (opts.method || 'GET').toUpperCase();
  const headers = new Headers(opts.headers || {});
  if (method !== 'GET' && method !== 'HEAD') {
    headers.set('X-CSRF-Token', csrfToken);
  }
  opts.headers = headers;
  return fetch(url, opts);
}

const fmtRp = (n) => new Intl.NumberFormat('id-ID', {
  style: 'currency', currency: 'IDR', maximumFractionDigits: 0
}).format(Number(n || 0));

const titles = {
  overview: 'Dashboard Overview',
  finance: 'Keuangan & Pembukuan',
  operations: 'Proyek & Operasional',
  crm: 'Klien, Layanan & CRM',
  payroll: 'Pendiri & Pembagian Laba',
  wiki: 'Wiki, Legal & Brand'
};

function switchView(view) {
  document.querySelectorAll('.nav-btn').forEach((b) =>
    b.classList.toggle('active', b.dataset.view === view)
  );
  document.querySelectorAll('.view').forEach((v) =>
    v.classList.toggle('active', v.id === 'view-' + view)
  );
  document.getElementById('pageTitle').textContent =
    titles[view] || 'Dashboard Overview';
}

document.querySelectorAll('.nav-btn').forEach((btn) => {
  btn.addEventListener('click', () => switchView(btn.dataset.view));
});

// Roadmap
const defaultPhases = [
  { phase: 'Phase 1: Foundation', name: 'Founder Agreement, Pembagian Saham & Rekening Kas', status: 'Done' },
  { phase: 'Phase 2: Business Setup', name: 'Katalog Layanan, Pricing List & Template Invoice', status: 'Done' },
  { phase: 'Phase 3: Brand Identity', name: 'Final Logo, Brand Guidelines & Company Profile', status: 'In Progress' },
  { phase: 'Phase 4: Portfolio & Launch', name: '2–3 Portofolio Proyek & Akuisisi Klien Pertama', status: 'Todo' },
  { phase: 'Phase 5: Scale & Legal', name: 'Legalitas Badan Usaha & SOP Operasional', status: 'Todo' }
];

const cycleStatus = {
  Todo: 'In Progress',
  'In Progress': 'Done',
  Done: 'Todo'
};

let phases = JSON.parse(localStorage.getItem('sorai_phases') || 'null') || defaultPhases;

function renderRoadmap() {
  const list = document.getElementById('roadmapList');
  if (!list) return;

  list.innerHTML = phases.map((p, idx) => {
    const cls = p.status === 'Done' ? 'done' :
      (p.status === 'In Progress' ? 'prog' : '');

    return `
      <div class="phase-item" onclick="togglePhase(${idx})">
        <div>
          <div class="phase-tag">${escapeHtml(p.phase)}</div>
          <div class="phase-name">${escapeHtml(p.name)}</div>
        </div>
        <span class="badge ${cls}">${escapeHtml(p.status)}</span>
      </div>
    `;
  }).join('');

  const doneCount = phases.filter(p => p.status === 'Done').length;
  const pct = Math.round((doneCount / phases.length) * 100);

  document.getElementById('roadmapPct').textContent = `${pct}% Selesai`;
  document.getElementById('roadmapBar').style.width = `${pct}%`;
}

function togglePhase(idx) {
  phases[idx].status = cycleStatus[phases[idx].status] || 'Todo';
  localStorage.setItem('sorai_phases', JSON.stringify(phases));
  renderRoadmap();
}

// Modal transaksi
const txModal = document.getElementById('txModal');

const openTxModal = () => {
  document.getElementById('txMsg').className = 'msg';
  txModal.classList.add('open');
};

document.getElementById('openTxBtn').addEventListener('click', openTxModal);
document.getElementById('closeTxBtn').addEventListener('click', () =>
  txModal.classList.remove('open')
);

txModal.addEventListener('click', (e) => {
  if (e.target === txModal) txModal.classList.remove('open');
});

function showMsg(el, type, text) {
  el.className = 'msg ' + type;
  el.textContent = text;
}

const monthFilter = document.getElementById('monthFilter');
const txBody = document.getElementById('txBody');

// Dashboard live (deadline proyek & aktivitas terbaru)
async function loadDashboard() {
  const deadlineList = document.getElementById('deadlineList');
  const activityList = document.getElementById('activityList');

  try {
    const res = await fetch('../api/dashboard.php');
    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal memuat dashboard');
    }

    const deadlines = data.upcoming_deadlines || [];
    if (deadlineList) {
      if (!deadlines.length) {
        deadlineList.innerHTML =
          '<div class="muted" style="font-size:13px;">Belum ada proyek aktif dengan deadline.</div>';
      } else {
        deadlineList.innerHTML = deadlines.map((p) => `
          <div class="deadline-item">
            <div>
              <div style="font-weight:600; font-size:13px;">${escapeHtml(p.name)}</div>
              <div class="muted" style="font-size:12px;">${escapeHtml(p.project_code)}${p.client_name ? ' • ' + escapeHtml(p.client_name) : ''}</div>
            </div>
            <span class="badge">${escapeHtml(p.deadline || '-')}</span>
          </div>
        `).join('');
      }
    }

    const activities = data.recent_activities || [];
    if (activityList) {
      if (!activities.length) {
        activityList.innerHTML =
          '<div class="muted" style="font-size:13px;">Belum ada aktivitas tercatat.</div>';
      } else {
        activityList.innerHTML = activities.map((a) => `
          <div class="deadline-item">
            <div>
              <div style="font-weight:600; font-size:13px;">${escapeHtml(a.description)}</div>
              <div class="muted" style="font-size:12px;">${escapeHtml(a.user_name || 'Sistem')} • ${escapeHtml(a.created_at || '')}</div>
            </div>
            <span class="badge">${escapeHtml(a.action)}</span>
          </div>
        `).join('');
      }
    }
  } catch (err) {
    if (deadlineList) {
      deadlineList.innerHTML = `<div class="muted" style="font-size:13px;">${escapeHtml(err.message)}</div>`;
    }
    if (activityList) {
      activityList.innerHTML = `<div class="muted" style="font-size:13px;">${escapeHtml(err.message)}</div>`;
    }
  }
}

// Transaksi
async function loadTransactions() {
  try {
    const month = monthFilter.value;
    const url = month
      ? `../api/transactions.php?month=${encodeURIComponent(month)}`
      : '../api/transactions.php';

    const res = await fetch(url);
    const data = await res.json();

    if (!res.ok) {
      txBody.innerHTML = `<tr><td colspan="5" class="muted">${escapeHtml(data.error || 'Gagal memuat')}</td></tr>`;
      return;
    }

    const s = data.summary || {};

    document.getElementById('kpiIncome').textContent = fmtRp(s.total_income);
    document.getElementById('kpiExpense').textContent = fmtRp(s.total_expense);
    document.getElementById('kpiNet').textContent = fmtRp(s.net);

    const rows = data.transactions || [];

    if (!rows.length) {
      txBody.innerHTML = '<tr><td colspan="5" class="muted">Belum ada transaksi.</td></tr>';
      return;
    }

    txBody.innerHTML = rows.map((r) => `
      <tr>
        <td>${escapeHtml(r.transaction_date)}</td>
        <td>${escapeHtml(r.transaction_code || '-')}</td>
        <td><span class="badge">${escapeHtml(r.type)}</span></td>
        <td>
          ${escapeHtml(r.category || '-')}
          ${r.description ? `<div class="muted">${escapeHtml(r.description)}</div>` : ''}
        </td>
        <td class="num">${fmtRp(r.amount)}</td>
      </tr>
    `).join('');

  } catch (err) {
    txBody.innerHTML = `<tr><td colspan="5" class="muted">${escapeHtml(err.message)}</td></tr>`;
  }
}

// Modal Founder
async function loadCapital() {
  const capitalBody = document.getElementById('capitalBody');
  const capitalSummary = document.getElementById('capitalSummary');

  try {
    const res = await fetch('../api/founder-capital.php');
    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal memuat modal founder');
    }

    const summaryByFounder = data.summary_by_founder || [];
    if (capitalSummary) {
      capitalSummary.innerHTML = `
        <div class="stat-card">
          <span class="muted">Total Modal Disetor</span>
          <strong id="capitalTotal">${fmtRp(data.total_capital || 0)}</strong>
        </div>
        ${summaryByFounder.map((s) => `
          <div class="stat-card">
            <span class="muted">${escapeHtml(s.full_name)}</span>
            <strong>${fmtRp(s.total_amount || 0)}</strong>
          </div>
        `).join('')}
      `;
    }

    const rows = data.contributions || [];
    if (!rows.length) {
      capitalBody.innerHTML =
        '<tr><td colspan="5" class="muted">Belum ada catatan setoran modal.</td></tr>';
      return;
    }

    capitalBody.innerHTML = rows.map((c) => `
      <tr>
        <td>${escapeHtml(c.contribution_date)}</td>
        <td>${escapeHtml(c.full_name || '-')}</td>
        <td>${escapeHtml(c.account_name || '-')}</td>
        <td>${escapeHtml(c.description || '-')}</td>
        <td class="num">${fmtRp(c.amount)}</td>
      </tr>
    `).join('');
  } catch (err) {
    if (capitalBody) {
      capitalBody.innerHTML =
        `<tr><td colspan="5" class="muted">${escapeHtml(err.message)}</td></tr>`;
    }
  }
}

// Pembagian laba & akun keuangan
async function loadPayroll() {
  const founderBody = document.getElementById('founderBody');
  const runsBody = document.getElementById('runsBody');

  try {
    const [accountRes, profitRes] = await Promise.all([
      fetch('../api/payroll.php'),
      fetch('../api/profit-distributions.php')
    ]);

    const accountData = await accountRes.json();
    const profitData = await profitRes.json();

    if (accountRes.ok) {
      const accounts = accountData.accounts || [];
      const founders = accountData.founders || [];
      const accountsStrip = document.getElementById('accountsStrip');
      const accountSelect = document.getElementById('account_id');
      const capitalAccountSelect = document.getElementById('capitalAccountId');
      const capitalFounderSelect = document.getElementById('capitalFounderId');

      if (capitalFounderSelect && founders.length) {
        const prevFounder = capitalFounderSelect.value;
        capitalFounderSelect.innerHTML = founders.map((f) =>
          `<option value="${Number(f.id)}">${escapeHtml(f.full_name)}</option>`
        ).join('');
        if (prevFounder) capitalFounderSelect.value = prevFounder;
      }

      if (accounts.length) {
        const totalCash = accounts.reduce(
          (sum, a) => sum + Number(a.current_balance || 0), 0
        );

        document.getElementById('kpiCash').textContent = fmtRp(totalCash);
        document.getElementById('kpiCashSub').textContent =
          `Akumulasi ${accounts.length} rekening perusahaan`;

        const accountOptionsHtml = accounts.map((a) =>
          `<option value="${Number(a.id)}">#${Number(a.id)} — ${escapeHtml(a.account_name)}</option>`
        ).join('');

        if (accountSelect) {
          const previous = accountSelect.value;
          accountSelect.innerHTML = accountOptionsHtml;
          if (previous) accountSelect.value = previous;
        }

        if (capitalAccountSelect) {
          const previousCap = capitalAccountSelect.value;
          capitalAccountSelect.innerHTML = accountOptionsHtml;
          if (previousCap) capitalAccountSelect.value = previousCap;
        }

        if (accountsStrip) {
          accountsStrip.innerHTML = accounts.map((a) => `
            <div class="account-chip">
              <div class="muted">#${Number(a.id)} • ${escapeHtml(a.account_type || 'akun')}</div>
              <div>${escapeHtml(a.account_name)}</div>
              <strong>${fmtRp(a.current_balance)}</strong>
            </div>
          `).join('');
        }
      }
    }

    if (!profitRes.ok) {
      throw new Error(profitData.error || 'Gagal memuat pembagian laba');
    }

    const distributions = profitData.distributions || [];

    if (!distributions.length) {
      founderBody.innerHTML =
        '<tr><td colspan="5" class="muted">Belum ada pembagian laba.</td></tr>';
      runsBody.innerHTML =
        '<tr><td colspan="5" class="muted">Belum ada riwayat pembagian laba.</td></tr>';

      ['netProfit', 'founderShare1', 'founderShare2', 'reserveShare']
        .forEach(id => {
          const el = document.getElementById(id);
          if (el) el.textContent = fmtRp(0);
        });

      return;
    }

    const periods = {};

    distributions.forEach(d => {
      const period = d.period_month || d.period || '-';
      if (!periods[period]) periods[period] = [];
      periods[period].push(d);
    });

    const periodKeys = Object.keys(periods).sort().reverse();
    const latestRows = periods[periodKeys[0]];

    const share1 = Number(latestRows[0]?.amount || 0);
    const share2 = Number(latestRows[1]?.amount || 0);
    const reserve = latestRows[0]?.reserve_amount !== null && latestRows[0]?.reserve_amount !== undefined
      ? Number(latestRows[0].reserve_amount)
      : Math.round((share1 + share2) / 2);
    const totalProfit = share1 + share2 + reserve;

    document.getElementById('netProfit').textContent = fmtRp(totalProfit);
    document.getElementById('founderShare1').textContent = fmtRp(share1);
    document.getElementById('founderShare2').textContent = fmtRp(share2);
    document.getElementById('reserveShare').textContent = fmtRp(reserve);

    founderBody.innerHTML = latestRows.map(d => {
      const approvals = d.approvals || [];
      const myApproval = d.my_approval || 'pending';

      const approvalText = approvals.map(a => `
        <div>${escapeHtml(a.full_name)}: <span class="badge">${escapeHtml(a.status)}</span></div>
      `).join('');

      let actionButtons = '';

      if (d.status === 'planned' && myApproval === 'pending') {
        actionButtons = `
          <button class="sm primary" onclick="approveDistribution(${Number(d.id)}, 'approved')">
            Setujui
          </button>
          <button class="sm" onclick="approveDistribution(${Number(d.id)}, 'rejected')">
            Tolak
          </button>
        `;
      } else {
        actionButtons = `<span class="muted">Keputusan: ${escapeHtml(myApproval)}</span>`;
      }

      return `
        <tr>
          <td>${escapeHtml(d.founder_name || '-')}</td>
          <td class="num">${fmtRp(d.amount)}</td>
          <td>${approvalText}</td>
          <td><span class="badge ${escapeHtml(d.status === 'paid' ? 'paid' : '')}">${escapeHtml(d.status)}</span></td>
          <td class="num">${actionButtons}</td>
        </tr>
      `;
    }).join('');

    runsBody.innerHTML = periodKeys.map(period => {
      const rows = periods[period];
      const founderTotal = rows.reduce((sum, d) => sum + Number(d.amount || 0), 0);
      const reserveAmt = rows[0]?.reserve_amount !== null && rows[0]?.reserve_amount !== undefined
        ? Number(rows[0].reserve_amount)
        : Math.round(founderTotal / 2);
      const approved = rows.reduce((sum, d) =>
        sum + Number(d.approved_count || 0), 0
      );
      const requiredApprovals = rows.length * 2;
      const canExecute = rows[0].status === 'planned' && approved >= requiredApprovals && rows.length === 2;
      const statusCls = rows[0].status === 'paid' ? 'paid' : '';

      const actionHtml = canExecute
        ? `<button class="sm primary" type="button" onclick="executeDistribution('${escapeHtml(period)}')">Cairkan Laba</button>`
        : '-';

      return `
        <tr>
          <td>${escapeHtml(period)}</td>
          <td class="num">${fmtRp(founderTotal + reserveAmt)}</td>
          <td><span class="badge ${statusCls}">${escapeHtml(rows[0].status)}</span></td>
          <td>${approved}/${requiredApprovals} persetujuan</td>
          <td class="num">${actionHtml}</td>
        </tr>
      `;
    }).join('');

  } catch (err) {
    founderBody.innerHTML =
      `<tr><td colspan="5" class="muted">${escapeHtml(err.message)}</td></tr>`;
  }
}

async function approveDistribution(id, decision) {
  const message = decision === 'approved'
    ? 'Yakin ingin menyetujui pembagian laba ini?'
    : 'Yakin ingin menolak pembagian laba periode ini?';

  if (!confirm(message)) return;

  const payrollMsg = document.getElementById('payrollMsg');

  try {
    const res = await apiFetch('../api/profit-distributions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'approve',
        distribution_id: id,
        decision: decision,
        notes: ''
      })
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal menyimpan persetujuan');
    }

    showMsg(payrollMsg, 'ok', data.message);
    await Promise.all([loadPayroll(), loadDashboard()]);

  } catch (err) {
    showMsg(payrollMsg, 'err', err.message);
  }
}

async function executeDistribution(period) {
  if (!confirm(`Cairkan pembagian laba dan transfer dana cadangan untuk periode ${period}?`)) {
    return;
  }

  const payrollMsg = document.getElementById('payrollMsg');
  payrollMsg.className = 'msg';

  try {
    const res = await apiFetch('../api/profit-distributions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'execute',
        period: period
      })
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal mencairkan pembagian laba');
    }

    showMsg(payrollMsg, 'ok', data.message || 'Pembagian laba berhasil dicairkan.');
    await Promise.all([loadTransactions(), loadPayroll(), loadDashboard()]);
  } catch (err) {
    showMsg(payrollMsg, 'err', err.message);
  }
}

// Form transaksi
const txForm = document.getElementById('txForm');

txForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const txMsg = document.getElementById('txMsg');
  txMsg.className = 'msg';

  const btn = document.getElementById('txSubmit');
  btn.disabled = true;

  try {
    const res = await apiFetch('../api/transactions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        account_id: Number(txForm.account_id.value),
        type: txForm.type.value,
        category: txForm.category.value.trim(),
        amount: Number(txForm.amount.value),
        transaction_date: txForm.transaction_date.value,
        description: txForm.description.value.trim()
      })
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.detail || data.error || 'Gagal menyimpan');
    }

    showMsg(txMsg, 'ok', `Tersimpan (${data.transaction_code || 'OK'})`);

    txForm.amount.value = '';
    txForm.description.value = '';

    await Promise.all([loadTransactions(), loadPayroll(), loadDashboard()]);

    setTimeout(() => txModal.classList.remove('open'), 450);

  } catch (err) {
    showMsg(txMsg, 'err', err.message);
  } finally {
    btn.disabled = false;
  }
});

// Form setoran modal founder
const capitalForm = document.getElementById('capitalForm');
if (capitalForm) {
  capitalForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const capitalMsg = document.getElementById('capitalMsg');
    const btn = document.getElementById('capitalSubmit');
    capitalMsg.className = 'msg';
    btn.disabled = true;

    try {
      const res = await apiFetch('../api/founder-capital.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          founder_id: Number(capitalForm.founder_id.value),
          account_id: Number(capitalForm.account_id.value),
          amount: Number(capitalForm.amount.value),
          contribution_date: capitalForm.contribution_date.value,
          description: capitalForm.description.value.trim()
        })
      });

      const data = await res.json();

      if (!res.ok) {
        throw new Error(data.error || 'Gagal mencatat setoran modal');
      }

      showMsg(capitalMsg, 'ok', `${data.message} (${data.reference_number || 'OK'})`);
      capitalForm.amount.value = '';
      capitalForm.description.value = '';

      await Promise.all([loadCapital(), loadTransactions(), loadPayroll(), loadDashboard()]);
    } catch (err) {
      showMsg(capitalMsg, 'err', err.message);
    } finally {
      btn.disabled = false;
    }
  });
}

// Form buat draft pembagian laba
const payrollForm = document.getElementById('payrollForm');

payrollForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const payrollMsg = document.getElementById('payrollMsg');
  const btn = payrollForm.querySelector('button[type="submit"]');

  payrollMsg.className = 'msg';
  btn.disabled = true;

  try {
    const res = await apiFetch('../api/profit-distributions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'create',
        period: document.getElementById('payrollPeriod').value
      })
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.detail || data.error || 'Gagal membuat draft');
    }

    showMsg(
      payrollMsg,
      'ok',
      data.message || 'Draft pembagian laba berhasil dibuat.'
    );

    document.getElementById('payrollNotes').value = '';

    await Promise.all([loadPayroll(), loadDashboard()]);

  } catch (err) {
    showMsg(payrollMsg, 'err', err.message);
  } finally {
    btn.disabled = false;
  }
});

// Wiki, Legal & Brand
const wikiUploadPanel = document.getElementById('wikiUploadPanel');
const wikiUploadForm = document.getElementById('wikiUploadForm');
const wikiCategory = document.getElementById('wikiCategory');
const wikiCategoryFilter = document.getElementById('wikiCategoryFilter');
const wikiDocuments = document.getElementById('wikiDocuments');
const wikiMessage = document.getElementById('wikiMessage');

function wikiMsg(message, error = false) {
  wikiMessage.textContent = message;
  wikiMessage.style.color = error ? '#b91c1c' : '#64748b';
}

document.getElementById('wikiUploadToggle').addEventListener('click', () => {
  wikiUploadPanel.style.display =
    wikiUploadPanel.style.display === 'none' ? 'block' : 'none';
});

document.getElementById('wikiUploadCancel').addEventListener('click', () => {
  wikiUploadPanel.style.display = 'none';
  wikiUploadForm.reset();
});

async function loadWiki() {
  wikiMsg('Memuat dokumen...');

  try {
    const res = await fetch('../api/docs.php');
    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal memuat dokumen.');
    }

    const categories = data.categories || [];
    const documents = data.documents || [];

    wikiCategory.innerHTML = '<option value="">Pilih kategori</option>' +
      categories.map(c =>
        `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`
      ).join('');

    const selectedFilter = wikiCategoryFilter.value;

    wikiCategoryFilter.innerHTML =
      '<option value="">Semua Kategori</option>' +
      categories.map(c =>
        `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`
      ).join('');

    wikiCategoryFilter.value = selectedFilter;

    renderWikiDocuments(documents);

    wikiMsg(`${documents.length} dokumen ditemukan.`);
  } catch (err) {
    wikiDocuments.innerHTML =
      '<p class="muted">Gagal memuat dokumen.</p>';
    wikiMsg(err.message, true);
  }
}

let wikiDocumentCache = [];

function renderWikiDocuments(documents) {
  wikiDocumentCache = documents;

  const categoryId = wikiCategoryFilter.value;

  const filtered = documents.filter(d =>
    !categoryId || String(d.category_id) === categoryId
  );

  if (!filtered.length) {
    wikiDocuments.innerHTML =
      '<p class="muted">Belum ada dokumen dalam kategori ini.</p>';
    return;
  }

  wikiDocuments.innerHTML = `
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Nama Dokumen</th>
            <th>Kategori</th>
            <th>Nomor</th>
            <th>Tanggal</th>
            <th>Akses</th>
            <th class="num">Aksi</th>
          </tr>
        </thead>
        <tbody>
          ${filtered.map(d => `
            <tr>
              <td>
                <strong>${escapeHtml(d.title)}</strong>
                <div class="muted">${escapeHtml(d.mime_type || 'Dokumen')}</div>
              </td>
              <td>${escapeHtml(d.category_name || '-')}</td>
              <td>${escapeHtml(d.document_number || '-')}</td>
              <td>${escapeHtml(d.issue_date || '-')}</td>
              <td><span class="badge">${escapeHtml(d.access_level)}</span></td>
              <td class="num">
                <a href="../api/docs.php?action=download&id=${Number(d.id)}"
                   target="_blank"
                   style="font-size:12px;">Download</a>
                <button type="button" class="sm"
                  onclick="deleteWikiDocument(${Number(d.id)})">
                  Hapus
                </button>
              </td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;
}

wikiCategoryFilter.addEventListener('change', () => {
  renderWikiDocuments(wikiDocumentCache);
});

wikiUploadForm.addEventListener('submit', async e => {
  e.preventDefault();

  const submitButton = wikiUploadForm.querySelector('button[type="submit"]');
  submitButton.disabled = true;

  try {
    const fd = new FormData(wikiUploadForm);
    fd.append('action', 'upload');

    const res = await apiFetch('../api/docs.php', {
      method: 'POST',
      body: fd
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal mengupload dokumen.');
    }

    wikiMsg(data.message || 'Dokumen berhasil diupload.');
    wikiUploadForm.reset();
    wikiUploadPanel.style.display = 'none';

    await Promise.all([loadWiki(), loadDashboard()]);
  } catch (err) {
    wikiMsg(err.message, true);
  } finally {
    submitButton.disabled = false;
  }
});

async function deleteWikiDocument(id) {
  if (!confirm('Yakin ingin menghapus dokumen ini?')) return;

  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);

  try {
    const res = await apiFetch('../api/docs.php', {
      method: 'POST',
      body: fd
    });

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.error || 'Gagal menghapus dokumen.');
    }

    wikiMsg(data.message || 'Dokumen berhasil dihapus.');
    await Promise.all([loadWiki(), loadDashboard()]);
  } catch (err) {
    wikiMsg(err.message, true);
  }
}

// Avatar
const avatarInput = document.getElementById('avatarInput');
const avatarBtn = document.getElementById('avatarBtn');
const navAvatar = document.getElementById('navAvatar');

avatarBtn.addEventListener('click', () => avatarInput.click());

avatarInput.addEventListener('change', async () => {
  const file = avatarInput.files?.[0];
  if (!file) return;

  const fd = new FormData();
  fd.append('avatar', file);

  const res = await apiFetch('../api/upload.php', {
    method: 'POST',
    body: fd
  });

  const data = await res.json();

  if (!res.ok) {
    alert(data.error || 'Gagal upload avatar');
    return;
  }

  navAvatar.src = data.url;
  navAvatar.style.display = 'inline-block';
  avatarInput.value = '';
  loadDashboard();
});

// Reload
document.getElementById('reloadBtn').addEventListener('click', () => {
  loadTransactions();
  loadPayroll();
  loadCapital();
  loadDashboard();
});

monthFilter.addEventListener('change', loadTransactions);

// Logout
document.getElementById('logoutBtn').addEventListener('click', async () => {
  await apiFetch('../api/auth.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'logout' })
  });

  window.location.href = 'login.php';
});

// Jalankan dashboard
renderRoadmap();
loadDashboard();
loadTransactions();
loadPayroll();
loadCapital();
loadWiki();
  </script>
</body>
</html>
