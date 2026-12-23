<?php
header('Content-Type: text/html; charset=utf-8');

$configFile = __DIR__ . '/config.php';
$fileConfig = [];
if (is_file($configFile)) {
    $loaded = require $configFile;
    if (is_array($loaded)) {
        $fileConfig = $loaded;
    }
}

$envOr = static function (string $key, $fallback) use ($fileConfig) {
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    return $fileConfig[$key] ?? $fallback;
};

$firebaseConfig = [
    'apiKey'            => $envOr('FIREBASE_API_KEY', 'AIzaSyC8NdyXEpnOTWT75jh0WbsAVKqpnDlQg6I'),
    'authDomain'        => $envOr('FIREBASE_AUTH_DOMAIN', 'okada-resource-planner.firebaseapp.com'),
    'projectId'         => $envOr('FIREBASE_PROJECT_ID', 'okada-resource-planner'),
    'storageBucket'     => $envOr('FIREBASE_STORAGE_BUCKET', 'okada-resource-planner.firebasestorage.app'),
    'messagingSenderId' => $envOr('FIREBASE_MESSAGING_SENDER_ID', '517316550634'),
    'appId'             => $envOr('FIREBASE_APP_ID', '1:517316550634:web:bee01a5a70f1216c385c93'),
];

$fsCollection = $envOr('FS_COLLECTION', 'resource_planners');
$fsDocId      = $envOr('FS_DOC_ID', 'weekly_planner_2027_team');
$fsRosterDoc  = $envOr('FS_ROSTER_DOC_ID', 'team_roster_2027_team');
$fsEnabled    = filter_var($envOr('FS_ENABLED', true), FILTER_VALIDATE_BOOLEAN);

$pageTitle = htmlspecialchars((string)$envOr('APP_TITLE', 'Weekly Resource Planner 2027 (PHP + Firestore Sync)'), ENT_QUOTES, 'UTF-8');
$jsonFirebaseConfig = json_encode($firebaseConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$jsonFsCollection   = json_encode($fsCollection, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$jsonFsDocId        = json_encode($fsDocId, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$jsonFsRosterDoc    = json_encode($fsRosterDoc, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$jsonFsEnabled      = $fsEnabled ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?= $pageTitle ?></title>
<style>
  :root {
    --green-dark: #1d6f42;
    --green: #248851;
    --green-light: #e8f5ee;
    --bg: #f1f4f6;
    --surface: #ffffff;
    --border: #d5dde3;
    --border-strong: #b4c0ca;
    --text: #1b242c;
    --muted: #52606d;
    --done: #16a34a;
    --done-bg: #dcfce7;
    --backlog: #dc2626;
    --backlog-bg: #fee2e2;
    --leave: #b45309;
    --leave-bg: #fef3c7;
    --duty: #0369a1;
    --duty-bg: #e0f2fe;
    --shadow: 0 1px 3px rgba(16,24,40,0.08);
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
    background: var(--bg);
    color: var(--text);
    padding-bottom: 48px;
  }

  /* Topbar */
  .topbar {
    background: var(--green-dark);
    color: #fff;
    padding: 10px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 8px rgba(0,0,0,0.16);
  }
  .brand { display: flex; align-items: center; gap: 10px; }
  .brand-badge {
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.3);
    padding: 3px 8px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
  }
  .brand h1 { margin: 0; font-size: 16px; font-weight: 600; }
  .view-switcher {
    display: inline-flex;
    background: rgba(0,0,0,0.22);
    padding: 3px;
    border-radius: 6px;
    gap: 2px;
  }
  .view-btn {
    border: none;
    background: transparent;
    color: rgba(255,255,255,0.85);
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .view-btn.active { background: #fff; color: var(--green-dark); }

  .toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
  .btn {
    border: 1px solid rgba(255,255,255,0.28);
    background: rgba(255,255,255,0.12);
    color: #fff;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .btn:hover { background: rgba(255,255,255,0.22); }
  .btn-white { background: #fff; color: var(--green-dark); border-color: #fff; }
  .btn-white:hover { background: #eef7f2; }
  .btn-danger { background: rgba(220,38,38,0.25); border-color: rgba(254,202,202,0.45); }
  .btn-danger:hover { background: rgba(220,38,38,0.4); }

  /* Sync Status Banner */
  .status-bar {
    background: #f8fafc;
    border-bottom: 1px solid var(--border);
    padding: 7px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 12.5px;
  }
  .status-bar.is-live { background: #ecfdf5; border-bottom-color: #6ee7b7; color: #065f46; }
  .status-bar.is-error { background: #fef2f2; border-bottom-color: #fca5a5; color: #991b1b; }
  .status-bar.is-local { background: #f1f5f9; color: var(--muted); }
  .status-dot {
    width: 9px; height: 9px; border-radius: 999px; display: inline-block; background: #94a3b8; margin-right: 6px;
  }
  .status-dot.live { background: #16a34a; box-shadow: 0 0 6px #16a34a; }
  .status-dot.syncing { background: #eab308; }
  .status-dot.error { background: #dc2626; }

  /* Subbar */
  .subbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 9px 18px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .filter-group { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
  .input, .select {
    border: 1px solid var(--border-strong);
    border-radius: 6px;
    padding: 5px 9px;
    font-size: 12.5px;
    background: #fff;
    color: var(--text);
  }
  .pill {
    border: 1px solid var(--border-strong);
    background: #f8fafc;
    color: var(--text);
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .pill.active { background: var(--green-dark); color: #fff; border-color: var(--green-dark); }
  .stat-chip {
    padding: 3px 9px; border-radius: 6px; font-size: 12px; font-weight: 700;
    background: var(--green-light); color: var(--green-dark);
  }
  .stat-chip.done { background: var(--done-bg); color: #15803d; }
  .stat-chip.backlog { background: var(--backlog-bg); color: #b91c1c; }
  .stat-chip.leave { background: var(--leave-bg); color: #92400e; }
  .stat-chip.duty { background: var(--duty-bg); color: #075985; }

  /* Layout */
  .container { max-width: 1720px; margin: 14px auto; padding: 0 16px; }
  .planner-header {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 12px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: var(--shadow);
  }
  .sheet-badge {
    background: var(--green-light);
    color: var(--green-dark);
    border: 1px solid #b7dfc9;
    padding: 2px 9px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 700;
  }
  .btn-sm {
    padding: 4px 8px; font-size: 11.5px; border-radius: 5px;
    border: 1px solid var(--border-strong); background: #fff; color: var(--text); cursor: pointer; font-weight: 600;
  }
  .btn-sm:hover { background: #f8fafc; }

  /* Top 3 cards */
  .top-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 14px; }
  @media (max-width: 1024px) { .top-cards { grid-template-columns: 1fr; } }
  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    overflow: hidden;
    box-shadow: var(--shadow);
    display: flex;
    flex-direction: column;
  }
  .card-head {
    background: var(--green);
    color: #fff;
    padding: 7px 12px;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .card-head button {
    background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.35);
    color: #fff; border-radius: 4px; padding: 2px 7px; font-size: 11px; font-weight: 600; cursor: pointer;
  }
  .card-body { padding: 9px 10px; display: flex; flex-direction: column; gap: 6px; min-height: 96px; }
  .list-item {
    display: flex; align-items: flex-start; gap: 7px;
    padding: 5px 7px; border: 1px solid #e6ebf0; border-radius: 6px; background: #fcfdfe; font-size: 12.5px;
  }
  .list-item-text { flex: 1; white-space: pre-wrap; word-break: break-word; cursor: pointer; }
  .list-item-text.done { text-decoration: line-through; color: var(--muted); }
  .item-del {
    border: none; background: none; color: #dc2626; cursor: pointer; font-size: 14px; opacity: 0.45; padding: 0 3px;
  }
  .list-item:hover .item-del, .task-card:hover .item-del { opacity: 1; }

  /* Days grid */
  .days-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(215px, 1fr));
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 6px;
  }
  .day-col {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    min-height: 360px;
    box-shadow: var(--shadow);
  }
  .day-col.drag-over { border: 2px dashed var(--green); background: #f3faf6; }
  .day-head {
    background: var(--green-dark);
    color: #fff;
    padding: 7px 9px;
    border-radius: 9px 9px 0 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .day-num {
    background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3);
    font-size: 15px; font-weight: 800; padding: 2px 6px; border-radius: 5px; margin-right: 7px;
  }
  .day-att {
    padding: 5px 7px; background: #f8fafc; border-bottom: 1px solid #e2e8f0;
    display: flex; flex-wrap: wrap; gap: 4px; align-items: center; min-height: 28px;
  }
  .att-badge {
    display: inline-flex; align-items: center; gap: 3px;
    padding: 2px 6px; border-radius: 5px; font-size: 10.5px; font-weight: 700; cursor: pointer;
    border: 1px solid transparent;
  }
  .att-badge.leave { background: var(--leave-bg); color: #92400e; border-color: #fcd34d; }
  .att-badge.holiday_duty { background: var(--duty-bg); color: #075985; border-color: #7dd3fc; }
  .att-add {
    border: 1px dashed #cbd5e1; background: #fff; color: #475569;
    border-radius: 5px; padding: 1px 6px; font-size: 10.5px; font-weight: 600; cursor: pointer;
  }
  .day-tasks { padding: 7px; flex: 1; display: flex; flex-direction: column; gap: 6px; }
  .task-card {
    border: 1px solid #e2e8f0; border-radius: 7px; padding: 6px 7px; background: #fff;
    display: flex; align-items: flex-start; gap: 6px; font-size: 12.5px; cursor: grab;
  }
  .task-card.is-done { background: #f9fefb; border-color: #ccebd7; }
  .task-card.is-backlog { background: #fffafa; border-color: #f8d2d2; }
  .task-card.is-leave { background: #fffbeb; border-color: #fde68a; }
  .task-card.is-holiday_duty { background: #f0f9ff; border-color: #bae6fd; }
  .task-body { flex: 1; white-space: pre-wrap; word-break: break-word; cursor: pointer; }
  .owner-badge {
    display: inline-block; padding: 1px 5px; border-radius: 4px;
    font-size: 10.5px; font-weight: 700; margin-right: 4px;
  }
  .status-btn {
    width: 21px; height: 21px; min-width: 21px; border-radius: 5px;
    border: 1px solid var(--border-strong); display: inline-flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 800; cursor: pointer;
  }
  .status-btn.done { background: var(--done-bg); color: var(--done); border-color: #86efac; }
  .status-btn.backlog { background: var(--backlog-bg); color: var(--backlog); border-color: #fca5a5; }
  .status-btn.leave { background: var(--leave-bg); color: var(--leave); border-color: #fcd34d; }
  .status-btn.holiday_duty { background: var(--duty-bg); color: var(--duty); border-color: #7dd3fc; }
  .status-btn.none { background: #f1f5f9; color: #64748b; border-color: #cbd5e1; }
  .day-foot { padding: 6px 7px 8px; border-top: 1px solid #edf2f7; display: flex; flex-direction: column; gap: 5px; }
  .add-task-btn {
    width: 100%; border: 1px dashed #b9c7d4; background: #f8fafc; color: var(--green-dark);
    padding: 5px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;
  }
  .carry-btn {
    width: 100%; border: 1px solid #fca5a5; background: #fef2f2; color: #b91c1c;
    padding: 4px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer;
  }

  /* Summary */
  .kpi-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 14px; }
  @media (max-width: 1100px) { .kpi-grid { grid-template-columns: repeat(3, 1fr); } }
  .kpi-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
    padding: 12px 14px; box-shadow: var(--shadow);
  }
  .kpi-card.clickable {
    cursor: pointer; transition: transform 0.12s, box-shadow 0.12s, border-color 0.12s;
  }
  .kpi-card.clickable:hover {
    transform: translateY(-2px); box-shadow: 0 6px 14px rgba(0,0,0,0.08);
  }
  .kpi-card.clickable.active-done {
    border-color: var(--done); box-shadow: 0 0 0 2px rgba(22,163,74,0.2);
  }
  .kpi-card.clickable.active-backlog {
    border-color: var(--backlog); box-shadow: 0 0 0 2px rgba(220,38,38,0.2);
  }
  .kpi-hint { font-size: 10.5px; color: var(--muted); margin-top: 2px; font-weight: 600; }
  .kpi-label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; }
  .kpi-val { font-size: 24px; font-weight: 800; line-height: 1.2; }
  .sum-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 12px; margin-bottom: 14px; }
  @media (max-width: 1024px) { .sum-grid { grid-template-columns: 1fr; } }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th { background: #f1f5f9; text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--border); }
  td { padding: 8px 10px; border-bottom: 1px solid #edf2f7; }

  /* Bottom tabs */
  .tabs-bar {
    position: fixed; bottom: 0; left: 0; right: 0; height: 38px;
    background: #e6ece9; border-top: 1px solid #c2cec8;
    display: flex; align-items: center; padding: 0 10px; gap: 6px; z-index: 120;
  }
  .tabs-scroll { display: flex; align-items: center; gap: 3px; overflow-x: auto; flex: 1; height: 100%; }
  .sheet-tab {
    border: 1px solid #c2cec8; border-bottom: none; background: #dce4e0; color: #334155;
    padding: 4px 10px; border-radius: 5px 5px 0 0; font-size: 12px; font-weight: 600;
    cursor: pointer; white-space: nowrap; height: 29px; display: inline-flex; align-items: center; gap: 5px; margin-top: 6px;
  }
  .sheet-tab.active { background: #fff; color: var(--green-dark); border-top: 3px solid var(--green); font-weight: 700; }

  /* Modal */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(15,23,42,0.48);
    display: none; align-items: center; justify-content: center; z-index: 200; padding: 14px;
  }
  .modal-bg.open { display: flex; }
  .modal { background: #fff; border-radius: 12px; width: 100%; max-width: 480px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.22); }
  .modal-head {
    background: var(--green-dark); color: #fff; padding: 11px 15px; font-weight: 700;
    display: flex; justify-content: space-between; align-items: center;
  }
  .modal-body { padding: 14px; display: flex; flex-direction: column; gap: 10px; }
  .modal-foot { padding: 10px 14px; background: #f8fafc; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 8px; }
  .form-control { width: 100%; border: 1px solid var(--border-strong); border-radius: 6px; padding: 7px 9px; font-size: 13px; font-family: inherit; }
  textarea.form-control { min-height: 80px; resize: vertical; }

  .toast {
    position: fixed; bottom: 48px; right: 16px; background: #1e293b; color: #fff;
    padding: 8px 13px; border-radius: 8px; font-size: 12.5px; opacity: 0; pointer-events: none; transition: opacity 0.2s; z-index: 250;
  }
  .toast.show { opacity: 1; }
  .empty { color: #94a3b8; font-size: 12px; font-style: italic; padding: 4px 2px; }
  @media print { .topbar, .status-bar, .subbar, .tabs-bar, .day-foot, .item-del, .card-head button { display: none !important; } }
</style>
</head>
<body>

<header class="topbar">
  <div class="brand">
    <span class="brand-badge">2027</span>
    <h1>Weekly Resource Planner</h1>
    <div class="view-switcher">
      <button class="view-btn active" id="navPlanner" onclick="switchView('planner')">📅 Planner</button>
      <button class="view-btn" id="navSummary" onclick="switchView('summary')">📊 Summary</button>
    </div>
  </div>
  <div class="toolbar">
    <button class="btn" onclick="openSyncModal()" id="syncBtn">☁️ Cloud Sync</button>
    <button class="btn btn-white" onclick="quickNextWeek()">+ Next Week</button>
    <button class="btn" onclick="carryAllBacklogs()">Carry Backlogs ➔</button>
    <button class="btn" onclick="exportCSV()">Export CSV</button>
    <button class="btn btn-danger" onclick="deleteCurrentSheet()">Delete Sheet</button>
    <button class="btn" onclick="window.print()">Print</button>
  </div>
</header>

<div class="status-bar is-local" id="statusBar">
  <div>
    <span class="status-dot" id="statusDot"></span>
    <span id="statusText">Local Mode — Changes save in this browser. Click <strong>Cloud Sync</strong> to connect Firebase Firestore for live team sync.</span>
  </div>
  <div style="display:flex;align-items:center;gap:8px;font-size:12px;">
    <span id="lastSyncText">Last sync: —</span>
    <button class="btn-sm" onclick="forcePushCloud()">⬆ Push</button>
    <button class="btn-sm" onclick="forcePullCloud()">⬇ Pull</button>
  </div>
</div>

<!-- PLANNER VIEW -->
<div id="plannerView">
  <section class="subbar">
    <div class="filter-group">
      <input type="text" id="searchInput" class="input" style="width:220px;" placeholder="Search tasks / tickets..." oninput="renderBoard()" />
      <select id="statusFilter" class="select" onchange="renderBoard()">
        <option value="all">All Statuses</option>
        <option value="done">✔ Completed</option>
        <option value="backlog">✖ Backlog</option>
        <option value="leave">🏖 On Leave</option>
        <option value="none">— Unmarked</option>
      </select>
      <div id="memberPills" style="display:flex;flex-wrap:wrap;gap:4px;"></div>
      <button type="button" class="btn-sm" style="border-style:dashed;color:var(--green-dark);" onclick="openAddMemberModal()" title="Add or remove team members">± Member</button>
    </div>
    <div id="statsBar" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
  </section>

  <main class="container">
    <div class="planner-header">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <h2 style="margin:0;font-size:19px;color:var(--green-dark);">Weekly Schedule</h2>
        <span class="sheet-badge" id="activeSheetBadge">WW01012027</span>
        <button class="btn-sm" onclick="renameSheet()">Rename</button>
      </div>
      <div style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--green-dark);">
        <span>Week of:</span>
        <input type="date" id="weekOfInput" class="input" onchange="onWeekOfChange(this.value)" />
        <span id="weekRangeText" style="font-weight:500;color:var(--muted);"></span>
      </div>
    </div>

    <div class="top-cards">
      <div class="card">
        <div class="card-head"><span>Weekly Objectives</span><button onclick="openTopModal('objectives')">+ Add</button></div>
        <div class="card-body" id="objectivesList"></div>
      </div>
      <div class="card">
        <div class="card-head"><span>To Do Items</span><button onclick="openTopModal('todos')">+ Add</button></div>
        <div class="card-body" id="todosList"></div>
      </div>
      <div class="card">
        <div class="card-head"><span>Deadlines This Week</span><button onclick="openTopModal('deadlines')">+ Add</button></div>
        <div class="card-body" id="deadlinesList"></div>
      </div>
    </div>

    <div class="days-grid" id="daysGrid"></div>

    <div class="card" style="margin-top:12px;">
      <div class="card-head"><span>Notes</span><button onclick="openTopModal('notes')">+ Add Note</button></div>
      <div class="card-body" id="notesList" style="min-height:68px;"></div>
    </div>
  </main>
</div>

<!-- SUMMARY VIEW -->
<div id="summaryView" style="display:none;">
  <main class="container">
    <div class="planner-header">
      <h2 style="margin:0;font-size:19px;color:var(--green-dark);">📊 Consolidated Summary Report</h2>
      <div class="filter-group">
        <select id="sumScope" class="select" onchange="renderSummary()">
          <option value="all">All Weeks</option>
          <option value="current">Active Sheet Only</option>
        </select>
        <button class="btn-sm" onclick="exportSummaryCSV()">⬇ Export Summary CSV</button>
      </div>
    </div>
    <div class="kpi-grid" id="sumKpis"></div>
    <div id="sumTaskDrilldown" style="display:none;margin-bottom:14px;"></div>
    <div class="sum-grid">
      <div class="card">
        <div class="card-head"><span>Team Breakdown</span></div>
        <div class="card-body" style="padding:0;overflow-x:auto;">
          <table><thead><tr><th>Member</th><th>Total</th><th>✔ Done</th><th>✖ Backlog</th><th>Rate</th><th>🏖 Leave</th></tr></thead><tbody id="sumMemberBody"></tbody></table>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><span>Weekly Sheets</span></div>
        <div class="card-body" style="padding:0;overflow-x:auto;">
          <table><thead><tr><th>Sheet</th><th>Week Of</th><th>Total</th><th>✔ Done</th><th>✖ Backlog</th></tr></thead><tbody id="sumWeekBody"></tbody></table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Bottom Sheet Tabs -->
<div class="tabs-bar">
  <div class="sheet-tab" style="background:#fef3c7;color:#92400e;border-color:#fcd34d;" onclick="switchView('summary')">📊 Summary</div>
  <div class="tabs-scroll" id="tabsScroll"></div>
  <button class="btn-sm" style="background:var(--green);color:#fff;border-color:var(--green);" onclick="quickNextWeek()">+ Next Week</button>
</div>

<!-- Task / Item Modal -->
<div class="modal-bg" id="itemModal">
  <div class="modal">
    <div class="modal-head"><span id="itemModalTitle">Add Task</span><button style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;" onclick="closeModal('itemModal')">×</button></div>
    <div class="modal-body">
      <div id="itemStatusWrap">
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Status</label>
        <select id="itemStatus" class="form-control">
          <option value="backlog">✖ Backlog / Pending</option>
          <option value="done">✔ Completed</option>
          <option value="leave">🏖 On Leave</option>
            <option value="none">— Unmarked</option>
        </select>
      </div>
      <div id="quickPrefixWrap">
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Quick Assign</label>
        <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:3px;">
          <button type="button" class="btn-sm" onclick="prefixMember('KEN')">KEN</button>
          <button type="button" class="btn-sm" onclick="prefixMember('CHARM')">CHARM</button>
          <button type="button" class="btn-sm" onclick="prefixMember('RIEL')">RIEL</button>
          <button type="button" class="btn-sm" onclick="prefixMember('CRIS')">CRIS</button>
          <button type="button" class="btn-sm" onclick="prefixMember('DREW')">DREW</button>
          <button type="button" class="btn-sm" onclick="prefixMember('ALL')">ALL</button>
        </div>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Description</label>
        <textarea id="itemText" class="form-control" placeholder="e.g., KEN: CHG0043481 OkadaHub update"></textarea>
      </div>
    </div>
    <div class="modal-foot">
      <button class="btn-sm" onclick="closeModal('itemModal')">Cancel</button>
      <button class="btn-sm" style="background:var(--green-dark);color:#fff;border-color:var(--green-dark);" onclick="saveItemModal()">Save</button>
    </div>
  </div>
</div>

<!-- Attendance Modal -->
<div class="modal-bg" id="attModal">
  <div class="modal">
    <div class="modal-head"><span id="attModalTitle">On Leave</span><button style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;" onclick="closeModal('attModal')">×</button></div>
    <div class="modal-body">
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Member</label>
        <div style="display:flex;flex-wrap:wrap;gap:4px;margin:3px 0 6px;">
          <button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='KEN'">KEN</button>
          <button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='CHARM'">CHARM</button>
          <button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='RIEL'">RIEL</button>
          <button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='CRIS'">CRIS</button>
          <button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='DREW'">DREW</button>
        </div>
        <input type="text" id="attMember" class="form-control" placeholder="e.g., KEN" />
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Type</label>
        <select id="attType" class="form-control">
          <option value="leave">🏖 On Leave</option>
          </select>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Note (optional)</label>
        <input type="text" id="attNote" class="form-control" placeholder="VL, SL, Half-day..." />
      </div>
    </div>
    <div class="modal-foot">
      <button class="btn-sm" onclick="closeModal('attModal')">Cancel</button>
      <button class="btn-sm" style="background:var(--green-dark);color:#fff;border-color:var(--green-dark);" onclick="saveAttModal()">Save</button>
    </div>
  </div>
</div>

<!-- Cloud Sync Modal -->
<div class="modal-bg" id="syncModal">
  <div class="modal" style="max-width:520px;">
    <div class="modal-head"><span>☁️ Firebase Firestore Sync</span><button style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;" onclick="closeModal('syncModal')">×</button></div>
    <div class="modal-body">
      <div style="font-size:12px;color:var(--muted);background:#f8fafc;padding:8px 10px;border-radius:6px;border:1px solid var(--border);">
        Pre-configured for <strong>okada-resource-planner</strong>. Every edit auto-syncs with a 400ms debounce and updates <strong>Last sync</strong> in the banner.
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--muted);">Collection</label>
          <input type="text" id="fsCol" class="form-control" />
        </div>
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--muted);">Planner Doc ID</label>
          <input type="text" id="fsDoc" class="form-control" />
        </div>
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--muted);">Roster Doc ID</label>
          <input type="text" id="fsRosterDoc" class="form-control" />
        </div>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);">Firebase Config JSON</label>
        <textarea id="fsCfg" class="form-control" style="font-family:Consolas,monospace;font-size:11.5px;min-height:115px;"></textarea>
      </div>
      <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer;">
        <input type="checkbox" id="fsEnabled" /> Enable real-time cloud sync
      </label>
    </div>
    <div class="modal-foot" style="justify-content:space-between;">
      <div style="display:flex;gap:6px;">
        <button class="btn-sm" onclick="forcePushCloud()">⬆ Push Local</button>
        <button class="btn-sm" onclick="forcePullCloud()">⬇ Pull Cloud</button>
      </div>
      <div style="display:flex;gap:6px;">
        <button class="btn-sm" onclick="closeModal('syncModal')">Cancel</button>
        <button class="btn-sm" style="background:var(--green-dark);color:#fff;border-color:var(--green-dark);" onclick="saveSyncSettings()">Save &amp; Connect</button>
      </div>
    </div>
  </div>
</div>

<!-- Add / Remove Team Member Modal -->
<div class="modal-bg" id="memberModal">
  <div class="modal" style="max-width:420px;">
    <div class="modal-head"><span>👥 Manage Team Members</span><button style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;" onclick="closeModal('memberModal')">×</button></div>
    <div class="modal-body">
      <div style="display:grid;grid-template-columns:1fr 110px auto;gap:6px;align-items:end;">
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--muted);">Add Member Name / Initials</label>
          <input type="text" id="newMemberName" class="form-control" placeholder="e.g., ALEX" maxlength="16" onkeydown="if(event.key==='Enter')saveNewMember()" />
        </div>
        <div>
          <label style="font-size:12px;font-weight:700;color:var(--muted);">Color</label>
          <select id="newMemberColor" class="form-control">
            <option value="blue">Blue</option>
            <option value="pink">Pink</option>
            <option value="amber">Amber</option>
            <option value="indigo">Indigo</option>
            <option value="green">Green</option>
            <option value="purple">Purple</option>
            <option value="teal" selected>Teal</option>
            <option value="rose">Rose</option>
          </select>
        </div>
        <button class="btn-sm" style="background:var(--green-dark);color:#fff;border-color:var(--green-dark);height:32px;padding:0 12px;" onclick="saveNewMember()">+ Add</button>
      </div>
      <div>
        <label style="font-size:12px;font-weight:700;color:var(--muted);display:block;margin-bottom:4px;">Current Team Members</label>
        <div id="currentMembersList" style="display:flex;flex-direction:column;gap:5px;max-height:220px;overflow-y:auto;"></div>
      </div>
      <div style="font-size:11.5px;color:var(--muted);">
        Adding or removing a member updates filter pills, quick-assign buttons, Leave modals, Summary reports, and syncs live to Firestore.
      </div>
    </div>
    <div class="modal-foot">
      <button class="btn-sm" onclick="closeModal('memberModal')">Done</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-firestore-compat.js"></script>
<script>
const STORAGE_KEY = 'wrp_2027_clean_v14';
const FS_KEY = 'wrp_2027_fs_v14';
const MEMBERS_KEY = 'wrp_2027_members_v14';
const DEFAULT_MEMBERS = ['KEN','CHARM','RIEL','CRIS','DREW'];
const COLOR_PRESETS = {
  blue:   { bg:'#dbeafe', fg:'#1e40af' },
  pink:   { bg:'#fce7f3', fg:'#9d174d' },
  amber:  { bg:'#fef3c7', fg:'#92400e' },
  indigo: { bg:'#e0e7ff', fg:'#3730a3' },
  green:  { bg:'#dcfce7', fg:'#166534' },
  purple: { bg:'#f3e8ff', fg:'#6b21a8' },
  teal:   { bg:'#ccfbf1', fg:'#0f766e' },
  rose:   { bg:'#ffe4e6', fg:'#be123c' }
};
let teamMembers = [...DEFAULT_MEMBERS];
const DAY_NAMES = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
const MONTH_NAMES = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const OWNER_COLORS = {
  KEN:   { bg:'#dbeafe', fg:'#1e40af' },
  CHARM: { bg:'#fce7f3', fg:'#9d174d' },
  RIEL:  { bg:'#fef3c7', fg:'#92400e' },
  CRIS:  { bg:'#e0e7ff', fg:'#3730a3' },
  DREW:  { bg:'#dcfce7', fg:'#166534' },
  ALL:   { bg:'#f3e8ff', fg:'#6b21a8' }
};

const DEFAULT_FS = {
  enabled: <?= $jsonFsEnabled ?>,
  collection: <?= $jsonFsCollection ?>,
  docId: <?= $jsonFsDocId ?>,
  rosterDocId: <?= $jsonFsRosterDoc ?>,
  config: <?= $jsonFirebaseConfig ?>
};

function makeEmptySheet(id, weekOf) {
  const s = { id, weekOf, objectives: [], todos: [], deadlines: [], notes: [], days: [] };
  const base = parseISO(weekOf);
  for (let i = 0; i < 7; i++) {
    const d = new Date(base); d.setDate(base.getDate() + i);
    s.days.push({
      dayNum: String(d.getDate()).padStart(2, '0'),
      dayName: DAY_NAMES[(d.getDay() + 6) % 7],
      monthName: MONTH_NAMES[d.getMonth()],
      attendance: [],
      tasks: []
    });
  }
  return s;
}

const DEFAULT_SHEETS = (() => {
  const first = makeEmptySheet('WW01012027', '2027-01-01');
  first.days[0].tasks.push({ status: 'none', text: "New Year's Day (Holiday)" });
  return [first];
})();

let sheets = [];
let activeIdx = 0;
let activeView = 'planner';
let selectedMember = 'ALL_MEMBERS';
let modalCtx = null;
let attCtx = null;
let dragSrc = null;

// Sync state
let fsDb = null;
let fsUnsub = null;
let pushTimer = null;
let isApplyingRemote = false;

function parseISO(iso) { const [y,m,d] = iso.split('-').map(Number); return new Date(y, m-1, d); }
function toISO(d) { return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; }
function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function toast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
}
function getSheet() { return sheets[activeIdx]; }
function extractOwners(text) {
  const m = String(text).match(/^\s*([A-Za-z]+(?:\s*[\/&|]\s*[A-Za-z]+)*)\s*:/);
  return m ? m[1].split(/[\/&|]/).map(s => s.trim().toUpperCase()).filter(Boolean) : [];
}
function formatTask(text) {
  const e = esc(text);
  const m = e.match(/^(\s*[A-Za-z]+(?:\s*[\/&amp;|]\s*[A-Za-z]+)*\s*:)(.*)$/s);
  if (!m) return e;
  const o = m[1].replace(':','').split(/[\/|]/)[0].replace('&amp;','').trim().toUpperCase();
  const c = OWNER_COLORS[o] || { bg:'#e2e8f0', fg:'#1e293b' };
  return `<span class="owner-badge" style="background:${c.bg};color:${c.fg};">${m[1]}</span>${m[2]}`;
}

function loadMembers() {
  try {
    const raw = localStorage.getItem(MEMBERS_KEY);
    if (raw) {
      const p = JSON.parse(raw);
      if (p && Array.isArray(p.members) && p.members.length) {
        teamMembers = p.members.map(m => String(m).trim().toUpperCase()).filter(Boolean);
      }
      if (p && p.colors && typeof p.colors === 'object') {
        Object.assign(OWNER_COLORS, p.colors);
      }
      return;
    }
  } catch (e) {}
  teamMembers = [...DEFAULT_MEMBERS];
}

function saveMembersLocal() {
  try {
    localStorage.setItem(MEMBERS_KEY, JSON.stringify({ members: teamMembers, colors: OWNER_COLORS }));
  } catch (e) {}
}

function loadLocal() {
  loadMembers();
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const p = JSON.parse(raw);
      if (Array.isArray(p) && p.length) { sheets = p; return; }
    }
  } catch (e) {}
  sheets = JSON.parse(JSON.stringify(DEFAULT_SHEETS));
}

function saveLocalAndSync() {
  try { localStorage.setItem(STORAGE_KEY, JSON.stringify(sheets)); } catch (e) {}
  saveMembersLocal();
  if (!isApplyingRemote) schedulePush();
}

function setBanner(mode, msg, tsText) {
  const bar = document.getElementById('statusBar');
  const dot = document.getElementById('statusDot');
  const txt = document.getElementById('statusText');
  bar.className = 'status-bar ' + (mode === 'live' ? 'is-live' : mode === 'error' ? 'is-error' : 'is-local');
  dot.className = 'status-dot ' + (mode === 'live' ? 'live' : mode === 'syncing' ? 'syncing' : mode === 'error' ? 'error' : '');
  txt.innerHTML = msg;
  if (tsText) document.getElementById('lastSyncText').textContent = 'Last sync: ' + tsText;
}

// View switching
function switchView(v) {
  activeView = v;
  document.getElementById('plannerView').style.display = v === 'planner' ? 'block' : 'none';
  document.getElementById('summaryView').style.display = v === 'summary' ? 'block' : 'none';
  document.getElementById('navPlanner').classList.toggle('active', v === 'planner');
  document.getElementById('navSummary').classList.toggle('active', v === 'summary');
  if (v === 'summary') renderSummary(); else renderAll();
}

function renderAll() {
  const s = getSheet();
  if (!s) return;
  document.getElementById('activeSheetBadge').textContent = s.id;
  document.getElementById('weekOfInput').value = s.weekOf || '';
  if (s.days && s.days.length === 7) {
    document.getElementById('weekRangeText').textContent = `(${s.days[0].monthName} ${s.days[0].dayNum} – ${s.days[6].monthName} ${s.days[6].dayNum})`;
  }
  document.getElementById('tabsScroll').innerHTML = sheets.map((sh, i) => `
    <div class="sheet-tab ${i === activeIdx && activeView === 'planner' ? 'active' : ''}" onclick="activeIdx=${i}; switchView('planner');">${esc(sh.id)}</div>
  `).join('');
  refreshMemberButtons();
  renderPills();
  renderBoard();
}

function refreshMemberButtons() {
  const prefixWrap = document.querySelector('#quickPrefixWrap > div');
  if (prefixWrap) {
    const allList = [...teamMembers, 'ALL'];
    prefixWrap.innerHTML = allList.map(m =>
      `<button type="button" class="btn-sm" onclick="prefixMember('${esc(m)}')">${esc(m)}</button>`
    ).join('');
  }
  const attWrap = document.querySelector('#attModal .modal-body > div:first-child > div');
  if (attWrap) {
    attWrap.innerHTML = teamMembers.map(m =>
      `<button type="button" class="btn-sm" onclick="document.getElementById('attMember').value='${esc(m)}'">${esc(m)}</button>`
    ).join('');
  }
}

function renderCurrentMembersList() {
  const el = document.getElementById('currentMembersList');
  if (!el) return;
  el.innerHTML = teamMembers.map(m => {
    const c = OWNER_COLORS[m] || { bg: '#e2e8f0', fg: '#1e293b' };
    return `<div style="display:flex;align-items:center;justify-content:space-between;padding:5px 8px;border:1px solid var(--border);border-radius:6px;background:#fcfdfe;">
      <span class="owner-badge" style="background:${c.bg};color:${c.fg};font-size:12px;padding:2px 8px;">${esc(m)}</span>
      <button type="button" class="btn-sm" style="color:#dc2626;border-color:#fca5a5;background:#fef2f2;" onclick="removeMember('${esc(m)}')">Remove</button>
    </div>`;
  }).join('');
}

function openAddMemberModal() {
  document.getElementById('newMemberName').value = '';
  document.getElementById('newMemberColor').value = 'teal';
  renderCurrentMembersList();
  openModal('memberModal');
  setTimeout(() => document.getElementById('newMemberName').focus(), 40);
}

function saveNewMember() {
  const raw = document.getElementById('newMemberName').value.trim().toUpperCase().replace(/[^A-Z0-9_-]/g, '');
  if (!raw) {
    alert('Please enter a valid member name or initials.');
    return;
  }
  const presetKey = document.getElementById('newMemberColor').value;
  OWNER_COLORS[raw] = COLOR_PRESETS[presetKey] || { bg: '#e2e8f0', fg: '#1e293b' };
  if (!teamMembers.includes(raw)) {
    teamMembers.push(raw);
  }
  document.getElementById('newMemberName').value = '';
  saveMembersLocal();
  refreshMemberButtons();
  renderCurrentMembersList();
  saveLocalAndSync();
  renderAll();
  toast(`Added member ${raw}`);
}

function removeMember(name) {
  if (teamMembers.length <= 1) {
    alert('You must keep at least one team member.');
    return;
  }
  if (!confirm(`Remove ${name} from the team list? (Existing tasks assigned to ${name} will stay intact.)`)) return;
  teamMembers = teamMembers.filter(m => m !== name);
  if (selectedMember === name) selectedMember = 'ALL_MEMBERS';
  saveMembersLocal();
  refreshMemberButtons();
  renderCurrentMembersList();
  saveLocalAndSync();
  renderAll();
  toast(`Removed member ${name}`);
}

function renderPills() {
  const s = getSheet();
  const owners = new Set(teamMembers);
  (s.days || []).forEach(d => {
    (d.tasks || []).forEach(t => extractOwners(t.text).forEach(o => owners.add(o)));
    (d.attendance || []).forEach(a => owners.add(a.member.toUpperCase()));
  });
  let html = `<button class="pill ${selectedMember==='ALL_MEMBERS'?'active':''}" onclick="selectedMember='ALL_MEMBERS';renderAll()">All</button>`;
  owners.forEach(o => {
    html += `<button class="pill ${selectedMember===o?'active':''}" onclick="selectedMember='${o}';renderAll()">${esc(o)}</button>`;
  });
  document.getElementById('memberPills').innerHTML = html;
}

function renderBoard() {
  const s = getSheet();
  const q = document.getElementById('searchInput').value.trim().toLowerCase();
  const sf = document.getElementById('statusFilter').value;

  const renderSimple = (id, sec, isTodo) => {
    const arr = s[sec] || [];
    document.getElementById(id).innerHTML = arr.length ? arr.map((it, i) => {
      if (isTodo) {
        const icon = it.status==='done'?'✔':it.status==='backlog'?'✖':'—';
        return `<div class="list-item"><button class="status-btn ${it.status}" onclick="cycleTodo(${i})">${icon}</button><div class="list-item-text ${it.status==='done'?'done':''}" onclick="openEditTop('${sec}',${i})">${esc(it.text)}</div><button class="item-del" onclick="delTop('${sec}',${i})">×</button></div>`;
      }
      return `<div class="list-item"><span>•</span><div class="list-item-text" onclick="openEditTop('${sec}',${i})">${esc(it)}</div><button class="item-del" onclick="delTop('${sec}',${i})">×</button></div>`;
    }).join('') : `<div class="empty">Empty</div>`;
  };
  renderSimple('objectivesList','objectives',false);
  renderSimple('todosList','todos',true);
  renderSimple('deadlinesList','deadlines',false);
  renderSimple('notesList','notes',false);

  let total=0, done=0, backlog=0, leave=0;
  document.getElementById('daysGrid').innerHTML = s.days.map((d, di) => {
    d.attendance = d.attendance || [];
    d.tasks = d.tasks || [];
    const fAtt = d.attendance.map((a, ai) => ({...a, ai})).filter(a => {
      if (selectedMember !== 'ALL_MEMBERS' && a.member.toUpperCase() !== selectedMember) return false;
      if (sf !== 'all' && sf !== a.type) return false;
      if (q && !`${a.member} ${a.note||''}`.toLowerCase().includes(q)) return false;
      return true;
    });
    fAtt.forEach(a => { if (a.type === 'leave') leave++; });

    const fTasks = d.tasks.map((t, ti) => ({...t, ti})).filter(t => {
      if (sf !== 'all' && t.status !== sf) return false;
      if (selectedMember !== 'ALL_MEMBERS' && !extractOwners(t.text).includes(selectedMember)) return false;
      if (q && !t.text.toLowerCase().includes(q)) return false;
      return true;
    });
    fTasks.forEach(t => { total++; if(t.status==='done')done++; else if(t.status==='backlog')backlog++; else if(t.status==='leave')leave++; });

    const dayISO = getDayISO(s, di);
    const rosterHits = getRosterStatusesForDate(dayISO).filter(r => {
      if (selectedMember !== 'ALL_MEMBERS' && r.member !== selectedMember) return false;
      if (sf !== 'all' && sf !== r.type) return false;
      if (q && !`${r.member} ${r.label} ${r.code}`.toLowerCase().includes(q)) return false;
      return true;
    });
    rosterHits.forEach(r => { if (r.type === 'leave') leave++; });

    const rosterHtml = rosterHits.map(r => `
      <span class="att-badge ${r.type}" title="Synced from Team Roster 2027 (${r.code})" style="border-style:dashed;opacity:0.95;">
        ${r.type==='leave'?'🏖':'🛡️'} ${esc(r.member)} <small style="opacity:.8;">[${esc(r.code)}]</small>
      </span>`).join('');

    const attHtml = rosterHtml + fAtt.map(a => `
      <span class="att-badge ${a.type}" onclick="openEditAtt(${di},${a.ai})">
        ${a.type==='leave'?'🏖':'🛡️'} ${esc(a.member)}${a.note?` (${esc(a.note)})`:''}
        <span onclick="event.stopPropagation(); delAtt(${di},${a.ai})" style="margin-left:3px;">×</span>
      </span>`).join('');

    const taskHtml = fTasks.map(t => {
      const icon = t.status==='done'?'✔':t.status==='backlog'?'✖':t.status==='leave'?'🏖':'—';
      return `<div class="task-card is-${t.status}" draggable="true" ondragstart="dragSrc={di:${di},ti:${t.ti}}">
        <button class="status-btn ${t.status}" onclick="cycleTask(${di},${t.ti})">${icon}</button>
        <div class="task-body" onclick="openEditTask(${di},${t.ti})">${formatTask(t.text)}</div>
        <button class="item-del" onclick="delTask(${di},${t.ti})">×</button>
      </div>`;
    }).join('');

    const blCount = d.tasks.filter(t => t.status === 'backlog').length;
    return `<div class="day-col" ondragover="event.preventDefault();this.classList.add('drag-over')" ondragleave="this.classList.remove('drag-over')" ondrop="onDrop(event,${di})">
      <div class="day-head">
        <div style="display:flex;align-items:center;"><span class="day-num">${esc(d.dayNum)}</span><div><div style="font-size:12.5px;font-weight:700;">${esc(d.dayName)}</div><div style="font-size:10.5px;opacity:.85;">${esc(d.monthName)}</div></div></div>
        <span style="font-size:11px;background:rgba(0,0,0,0.22);padding:1px 6px;border-radius:999px;">${fTasks.length}</span>
      </div>
      <div class="day-att">${attHtml}<button class="att-add" onclick="openAddAtt(${di})">+ Leave</button></div>
      <div class="day-tasks">${taskHtml || '<div class="empty">No tasks</div>'}</div>
      <div class="day-foot">
        <button class="add-task-btn" onclick="openAddTask(${di})">+ Add Task</button>
        ${blCount ? `<button class="carry-btn" onclick="carryDayBacklogs(${di})">➔ Move Backlogs (${blCount})</button>` : ''}
      </div>
    </div>`;
  }).join('');

  const pct = total ? Math.round((done/total)*100) : 0;
  document.getElementById('statsBar').innerHTML = `
    <span class="stat-chip">Total: ${total}</span>
    <span class="stat-chip done">✔ ${done} (${pct}%)</span>
    <span class="stat-chip backlog">✖ ${backlog}</span>
    ${leave ? `<span class="stat-chip leave">🏖 ${leave}</span>` : ''}
      `;
}

function nextStatus(c) {
  return c==='backlog'?'done':c==='done'?'leave':c==='leave'?'none':'backlog';
}
function cycleTask(di, ti) { getSheet().days[di].tasks[ti].status = nextStatus(getSheet().days[di].tasks[ti].status); saveLocalAndSync(); renderBoard(); }
function cycleTodo(i) { getSheet().todos[i].status = nextStatus(getSheet().todos[i].status); saveLocalAndSync(); renderBoard(); }
function delTask(di, ti) { getSheet().days[di].tasks.splice(ti,1); saveLocalAndSync(); renderBoard(); }
function delTop(sec, i) { getSheet()[sec].splice(i,1); saveLocalAndSync(); renderBoard(); }
function delAtt(di, ai) { getSheet().days[di].attendance.splice(ai,1); saveLocalAndSync(); renderBoard(); }
function onDrop(e, targetDi) {
  e.preventDefault(); e.currentTarget.classList.remove('drag-over');
  if (!dragSrc) return;
  const [m] = getSheet().days[dragSrc.di].tasks.splice(dragSrc.ti, 1);
  getSheet().days[targetDi].tasks.push(m);
  dragSrc = null; saveLocalAndSync(); renderBoard();
}

function onWeekOfChange(val) {
  if (!val) return;
  const s = getSheet(); s.weekOf = val;
  const base = parseISO(val);
  for (let i=0;i<7;i++) {
    const d = new Date(base); d.setDate(base.getDate()+i);
    s.days[i].dayNum = String(d.getDate()).padStart(2,'0');
    s.days[i].dayName = DAY_NAMES[(d.getDay()+6)%7];
    s.days[i].monthName = MONTH_NAMES[d.getMonth()];
  }
  saveLocalAndSync(); renderAll();
}

function carryDayBacklogs(di) {
  const s = getSheet(); const day = s.days[di];
  const bl = day.tasks.filter(t => t.status === 'backlog');
  if (!bl.length) return;
  let dest;
  if (di + 1 < 7) dest = s.days[di+1];
  else {
    if (activeIdx + 1 >= sheets.length) quickNextWeek(false);
    dest = sheets[activeIdx+1].days[0];
  }
  day.tasks = day.tasks.filter(t => t.status !== 'backlog');
  bl.forEach(b => dest.tasks.push({ status:'backlog', text:b.text }));
  saveLocalAndSync(); renderAll(); toast(`Moved ${bl.length} backlog(s).`);
}

function carryAllBacklogs() {
  let moved = 0;
  const s = getSheet();
  for (let i = 5; i >= 0; i--) {
    const bl = s.days[i].tasks.filter(t => t.status === 'backlog');
    if (bl.length) {
      s.days[i].tasks = s.days[i].tasks.filter(t => t.status !== 'backlog');
      s.days[i+1].tasks.push(...bl);
      moved += bl.length;
    }
  }
  saveLocalAndSync(); renderAll(); toast(moved ? `Carried ${moved} backlog(s).` : 'No backlogs to carry.');
}

function quickNextWeek(switchToIt = true) {
  const last = sheets[sheets.length - 1];
  const d = parseISO(last.weekOf); d.setDate(d.getDate() + 7);
  const iso = toISO(d); const [y,m,day] = iso.split('-');
  const next = makeEmptySheet(`WW${m}${day}${y}`, iso);
  sheets.push(next);
  if (switchToIt) activeIdx = sheets.length - 1;
  saveLocalAndSync(); renderAll(); toast(`Created ${next.id}`);
}

function renameSheet() {
  const n = prompt('New tab name:', getSheet().id);
  if (n && n.trim()) { getSheet().id = n.trim(); saveLocalAndSync(); renderAll(); }
}

function deleteCurrentSheet() {
  if (sheets.length <= 1) return alert('Cannot delete the last sheet.');
  if (!confirm(`Delete ${getSheet().id}?`)) return;
  sheets.splice(activeIdx, 1);
  if (activeIdx >= sheets.length) activeIdx = sheets.length - 1;
  saveLocalAndSync(); renderAll();
}

// Modals
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function prefixMember(name) {
  const ta = document.getElementById('itemText');
  ta.value = `${name}: ${ta.value.replace(/^[A-Za-z]+:\s*/, '')}`;
  ta.focus();
}
function openAddTask(di) {
  modalCtx = { type:'task', mode:'add', di };
  document.getElementById('itemModalTitle').textContent = `Add Task — ${getSheet().days[di].dayName}`;
  document.getElementById('itemStatusWrap').style.display = 'block';
  document.getElementById('quickPrefixWrap').style.display = 'block';
  document.getElementById('itemStatus').value = 'backlog';
  document.getElementById('itemText').value = '';
  openModal('itemModal');
}
function openEditTask(di, ti) {
  const t = getSheet().days[di].tasks[ti];
  modalCtx = { type:'task', mode:'edit', di, ti };
  document.getElementById('itemModalTitle').textContent = 'Edit Task';
  document.getElementById('itemStatusWrap').style.display = 'block';
  document.getElementById('quickPrefixWrap').style.display = 'block';
  document.getElementById('itemStatus').value = t.status;
  document.getElementById('itemText').value = t.text;
  openModal('itemModal');
}
function openTopModal(sec) {
  modalCtx = { type:'top', mode:'add', sec };
  document.getElementById('itemModalTitle').textContent = `Add to ${sec}`;
  document.getElementById('itemStatusWrap').style.display = sec==='todos'?'block':'none';
  document.getElementById('quickPrefixWrap').style.display = 'none';
  document.getElementById('itemStatus').value = 'backlog';
  document.getElementById('itemText').value = '';
  openModal('itemModal');
}
function openEditTop(sec, idx) {
  const it = getSheet()[sec][idx];
  modalCtx = { type:'top', mode:'edit', sec, idx };
  document.getElementById('itemModalTitle').textContent = `Edit ${sec}`;
  document.getElementById('itemStatusWrap').style.display = sec==='todos'?'block':'none';
  document.getElementById('quickPrefixWrap').style.display = 'none';
  document.getElementById('itemStatus').value = sec==='todos'?it.status:'none';
  document.getElementById('itemText').value = sec==='todos'?it.text:it;
  openModal('itemModal');
}
function saveItemModal() {
  const text = document.getElementById('itemText').value.trim();
  if (!text) return;
  const status = document.getElementById('itemStatus').value;
  const s = getSheet();
  if (modalCtx.type === 'task') {
    if (modalCtx.mode === 'add') s.days[modalCtx.di].tasks.push({ status, text });
    else s.days[modalCtx.di].tasks[modalCtx.ti] = { status, text };
  } else {
    const sec = modalCtx.sec;
    if (sec === 'todos') {
      if (modalCtx.mode === 'add') s.todos.push({ status, text });
      else s.todos[modalCtx.idx] = { status, text };
    } else {
      if (modalCtx.mode === 'add') s[sec].push(text);
      else s[sec][modalCtx.idx] = text;
    }
  }
  closeModal('itemModal'); saveLocalAndSync(); renderAll();
}

function openAddAtt(di) {
  attCtx = { mode:'add', di };
  document.getElementById('attMember').value = '';
  document.getElementById('attType').value = 'leave';
  document.getElementById('attNote').value = '';
  openModal('attModal');
}
function openEditAtt(di, ai) {
  const a = getSheet().days[di].attendance[ai];
  attCtx = { mode:'edit', di, ai };
  document.getElementById('attMember').value = a.member;
  document.getElementById('attType').value = a.type;
  document.getElementById('attNote').value = a.note || '';
  openModal('attModal');
}
function saveAttModal() {
  const member = document.getElementById('attMember').value.trim().toUpperCase();
  if (!member) return;
  const rec = { member, type: document.getElementById('attType').value, note: document.getElementById('attNote').value.trim() };
  const d = getSheet().days[attCtx.di];
  d.attendance = d.attendance || [];
  if (attCtx.mode === 'add') d.attendance.push(rec); else d.attendance[attCtx.ai] = rec;
  closeModal('attModal'); saveLocalAndSync(); renderAll();
}

// Summary
let sumDrillStatus = null; // 'done' | 'backlog' | null

function toggleSumDrill(status) {
  sumDrillStatus = (sumDrillStatus === status) ? null : status;
  renderSummary();
}

function renderSummary() {
  const scope = document.getElementById('sumScope').value;
  const list = scope === 'current' ? [getSheet()] : sheets;
  let total=0, done=0, backlog=0, leave=0;
  const doneTasks = [], backlogTasks = [];
  const mem = {};
  const ensure = m => (mem[m] ||= { m, total:0, done:0, backlog:0, leave:0 });
  teamMembers.forEach(ensure);

  document.getElementById('sumWeekBody').innerHTML = list.map((s, si) => {
    let wt=0, wd=0, wb=0;
    s.days.forEach((d, di) => {
      (d.attendance||[]).forEach(a => { const mm=ensure(a.member.toUpperCase()); if(a.type==='leave'){leave++;mm.leave++;} });
      getRosterStatusesForDate(getDayISO(s, di)).forEach(r => { const mm=ensure(r.member); if(r.type==='leave'){leave++;mm.leave++;} });
      (d.tasks||[]).forEach(t => {
        total++; wt++;
        const owners = extractOwners(t.text);
        const ownerLabel = owners.length ? owners.join(', ') : 'UNASSIGNED';
        if(t.status==='done'){
          done++; wd++;
          doneTasks.push({ sheet: s.id, day: `${d.dayName}, ${d.monthName} ${d.dayNum}`, owner: ownerLabel, text: t.text });
        } else if(t.status==='backlog'){
          backlog++; wb++;
          backlogTasks.push({ sheet: s.id, day: `${d.dayName}, ${d.monthName} ${d.dayNum}`, owner: ownerLabel, text: t.text });
        }
        (owners.length ? owners : ['UNASSIGNED']).forEach(o => {
          const mm = ensure(o); mm.total++; if(t.status==='done')mm.done++; else if(t.status==='backlog')mm.backlog++;
        });
      });
    });
    return `<tr><td><strong>${esc(s.id)}</strong></td><td>${esc(s.weekOf)}</td><td>${wt}</td><td style="color:var(--done);font-weight:700;">${wd}</td><td style="color:var(--backlog);font-weight:700;">${wb}</td></tr>`;
  }).join('');

  const pct = total ? Math.round((done/total)*100) : 0;
  document.getElementById('sumKpis').innerHTML = `
    <div class="kpi-card"><div class="kpi-label">Total Tasks</div><div class="kpi-val">${total}</div></div>
    <div class="kpi-card clickable ${sumDrillStatus==='done'?'active-done':''}" onclick="toggleSumDrill('done')" title="Click to view all completed tasks">
      <div class="kpi-label">✔ Completed</div>
      <div class="kpi-val" style="color:var(--done);">${done}</div>
      <div class="kpi-hint">${sumDrillStatus==='done'?'▲ Hide list':'▼ View all'}</div>
    </div>
    <div class="kpi-card"><div class="kpi-label">Rate</div><div class="kpi-val">${pct}%</div></div>
    <div class="kpi-card clickable ${sumDrillStatus==='backlog'?'active-backlog':''}" onclick="toggleSumDrill('backlog')" title="Click to view all backlog tasks">
      <div class="kpi-label">✖ Backlogs</div>
      <div class="kpi-val" style="color:var(--backlog);">${backlog}</div>
      <div class="kpi-hint">${sumDrillStatus==='backlog'?'▲ Hide list':'▼ View all'}</div>
    </div>
    <div class="kpi-card"><div class="kpi-label">🏖 On Leave</div><div class="kpi-val" style="color:var(--leave);">${leave}</div></div>
  `;

  const drillEl = document.getElementById('sumTaskDrilldown');
  if (sumDrillStatus === 'done' || sumDrillStatus === 'backlog') {
    const isDone = sumDrillStatus === 'done';
    const items = isDone ? doneTasks : backlogTasks;
    const title = isDone ? `✔ All Completed Tasks (${items.length})` : `✖ All Backlog Tasks (${items.length})`;
    const accent = isDone ? 'var(--done)' : 'var(--backlog)';
    const rowsHtml = items.length
      ? items.map(it => `<tr><td><strong>${esc(it.sheet)}</strong></td><td style="white-space:nowrap;">${esc(it.day)}</td><td><strong>${esc(it.owner)}</strong></td><td>${esc(it.text)}</td></tr>`).join('')
      : `<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:16px;">No ${isDone?'completed':'backlog'} tasks found for this scope.</td></tr>`;
    drillEl.style.display = 'block';
    drillEl.innerHTML = `
      <div class="card" style="border-left:4px solid ${accent};">
        <div class="card-head">
          <span style="color:${accent};font-weight:800;">${title}</span>
          <button class="btn-sm" onclick="toggleSumDrill(null)">× Close</button>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;max-height:360px;overflow-y:auto;">
          <table>
            <thead><tr><th>Sheet</th><th>Day / Date</th><th>Owner(s)</th><th>Task</th></tr></thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
      </div>
    `;
  } else {
    drillEl.style.display = 'none';
    drillEl.innerHTML = '';
  }

  document.getElementById('sumMemberBody').innerHTML = Object.values(mem).map(m => {
    const r = m.total ? Math.round((m.done/m.total)*100) : 0;
    return `<tr><td><strong>${esc(m.m)}</strong></td><td>${m.total}</td><td style="color:var(--done);font-weight:700;">${m.done}</td><td style="color:var(--backlog);font-weight:700;">${m.backlog}</td><td>${r}%</td><td>${m.leave}</td></tr>`;
  }).join('');
}

// Exports
function download(content, name, mime) {
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([content], { type: mime }));
  a.download = name; a.click();
}
function exportCSV() {
  const s = getSheet();
  const rows = [['Sheet','Day','Date','Status','Task']];
  s.days.forEach(d => d.tasks.forEach(t => rows.push([s.id, d.dayName, `${d.monthName} ${d.dayNum}`, t.status, t.text])));
  download(rows.map(r => r.map(c => `"${String(c).replace(/"/g,'""')}"`).join(',')).join('\r\n'), `${s.id}.csv`, 'text/csv');
}
function exportSummaryCSV() {
  const rows = [['Sheet','WeekOf','Day','Status','Task']];
  sheets.forEach(s => s.days.forEach(d => d.tasks.forEach(t => rows.push([s.id, s.weekOf, d.dayName, t.status, t.text]))));
  download(rows.map(r => r.map(c => `"${String(c).replace(/"/g,'""')}"`).join(',')).join('\r\n'), 'Summary_2027.csv', 'text/csv');
}

// Firebase Firestore Sync (Clean, debounced, pre-configured)
function loadFs() {
  try {
    const raw = localStorage.getItem(FS_KEY);
    if (raw) return JSON.parse(raw);
  } catch (e) {}
  return DEFAULT_FS;
}
function openSyncModal() {
  const cfg = loadFs();
  document.getElementById('fsCol').value = cfg.collection;
  document.getElementById('fsDoc').value = cfg.docId;
  document.getElementById('fsRosterDoc').value = cfg.rosterDocId || 'team_roster_2027_team';
  document.getElementById('fsCfg').value = JSON.stringify(cfg.config, null, 2);
  document.getElementById('fsEnabled').checked = !!cfg.enabled;
  openModal('syncModal');
}
function saveSyncSettings() {
  try {
    const cfg = {
      enabled: document.getElementById('fsEnabled').checked,
      collection: document.getElementById('fsCol').value.trim(),
      docId: document.getElementById('fsDoc').value.trim(),
      rosterDocId: (document.getElementById('fsRosterDoc').value || 'team_roster_2027_team').trim(),
      config: JSON.parse(document.getElementById('fsCfg').value)
    };
    localStorage.setItem(FS_KEY, JSON.stringify(cfg));
    closeModal('syncModal');
    connectFirestore();
  } catch (e) {
    alert('Invalid JSON config: ' + e.message);
  }
}

function connectFirestore() {
  if (fsUnsub) { fsUnsub(); fsUnsub = null; }
  const cfg = loadFs();
  if (!cfg.enabled) {
    setBanner('local', 'Local Mode — Cloud sync disabled.');
    return;
  }
  if (typeof firebase === 'undefined' || !firebase.firestore) {
    setBanner('error', 'Firebase SDK blocked or offline — running in local mode.');
    return;
  }
  setBanner('syncing', 'Connecting to Firestore...');
  try {
    const appName = 'wrp_clean_' + cfg.config.projectId;
    const app = firebase.apps.find(a => a.name === appName) || firebase.initializeApp(cfg.config, appName);
    fsDb = app.firestore();
    connectRosterBridge(fsDb, cfg);
    fsUnsub = fsDb.collection(cfg.collection).doc(cfg.docId).onSnapshot(
      (snap) => {
        const now = new Date().toLocaleTimeString();
        if (!snap.exists) {
          setBanner('live', `Live: <strong>${esc(cfg.docId)}</strong> (empty — click ⬆ Push to initialize)`, now);
          return;
        }
        const data = snap.data() || {};
        if (Array.isArray(data.teamMembers) && data.teamMembers.length) {
          const remoteMembers = data.teamMembers.map(m => String(m).trim().toUpperCase()).filter(Boolean);
          if (JSON.stringify(remoteMembers) !== JSON.stringify(teamMembers)) {
            teamMembers = remoteMembers;
            if (selectedMember !== 'ALL_MEMBERS' && !teamMembers.includes(selectedMember)) selectedMember = 'ALL_MEMBERS';
            renderCurrentMembersList();
            if (activeView === 'summary') renderSummary(); else renderAll();
          }
        }
        if (data.memberColors && typeof data.memberColors === 'object') {
          Object.assign(OWNER_COLORS, data.memberColors);
        }
        saveMembersLocal();
        if (Array.isArray(data.sheets) && data.sheets.length) {
          const incoming = JSON.stringify(data.sheets);
          if (incoming !== JSON.stringify(sheets)) {
            isApplyingRemote = true;
            sheets = data.sheets;
            if (activeIdx >= sheets.length) activeIdx = sheets.length - 1;
            localStorage.setItem(STORAGE_KEY, incoming);
            if (activeView === 'summary') renderSummary(); else renderAll();
            isApplyingRemote = false;
            toast('☁️ Live update received');
          }
        }
        setBanner('live', `Live: <strong>${esc(cfg.collection)}/${esc(cfg.docId)}</strong>`, now);
      },
      (err) => {
        console.error('Firestore listener error:', err);
        setBanner('error', `Sync error: ${esc(err.message || err.code)}`);
      }
    );
  } catch (err) {
    console.error(err);
    setBanner('error', `Init failed: ${esc(err.message)}`);
  }
}

function schedulePush() {
  const cfg = loadFs();
  if (!cfg.enabled || !fsDb) return;
  if (pushTimer) clearTimeout(pushTimer);
  pushTimer = setTimeout(() => forcePushCloud(true), 400);
}

async function forcePushCloud(silent = false) {
  const cfg = loadFs();
  if (!cfg.enabled || !fsDb) return !silent && toast('Enable Cloud Sync first.');
  setBanner('syncing', 'Saving to Firestore...');
  try {
    await fsDb.collection(cfg.collection).doc(cfg.docId).set({
      sheets,
      teamMembers,
      memberColors: OWNER_COLORS,
      updatedAt: new Date().toISOString()
    });
    setBanner('live', `Live: <strong>${esc(cfg.collection)}/${esc(cfg.docId)}</strong>`, new Date().toLocaleTimeString());
    if (!silent) toast('⬆ Pushed to Firestore.');
  } catch (err) {
    setBanner('error', `Push failed: ${esc(err.message)}`);
    if (!silent) alert('Push failed: ' + err.message);
  }
}

async function forcePullCloud() {
  const cfg = loadFs();
  if (!cfg.enabled || !fsDb) return toast('Enable Cloud Sync first.');
  setBanner('syncing', 'Pulling from Firestore...');
  try {
    const snap = await fsDb.collection(cfg.collection).doc(cfg.docId).get();
    if (snap.exists && Array.isArray(snap.data().sheets)) {
      const pData = snap.data();
      if (Array.isArray(pData.teamMembers) && pData.teamMembers.length) {
        teamMembers = pData.teamMembers.map(m => String(m).trim().toUpperCase()).filter(Boolean);
        if (selectedMember !== 'ALL_MEMBERS' && !teamMembers.includes(selectedMember)) selectedMember = 'ALL_MEMBERS';
      }
      if (pData.memberColors && typeof pData.memberColors === 'object') {
        Object.assign(OWNER_COLORS, pData.memberColors);
      }
      saveMembersLocal();
      isApplyingRemote = true;
      sheets = pData.sheets;
      if (activeIdx >= sheets.length) activeIdx = sheets.length - 1;
      localStorage.setItem(STORAGE_KEY, JSON.stringify(sheets));
      renderAll();
      isApplyingRemote = false;
      const rSnap = await fsDb.collection(cfg.collection).doc(cfg.rosterDocId || 'team_roster_2027_team').get();
      if (rSnap.exists && rSnap.data().state) {
        rosterState = rSnap.data().state;
        try { localStorage.setItem(ROSTER_STORAGE_KEY, JSON.stringify(rosterState)); } catch (e) {}
      }
      toast('⬇ Pulled latest from Firestore.');
    }
    setBanner('live', `Live: <strong>${esc(cfg.collection)}/${esc(cfg.docId)}</strong>`, new Date().toLocaleTimeString());
  } catch (err) {
    setBanner('error', `Pull failed: ${esc(err.message)}`);
  }
}


// --- Team Roster 2027 Bridge (Read-Only Leave / On Call) ---
const ROSTER_STORAGE_KEY = 'team_roster_2027_v1';
const LEAVE_CODES = new Set(['AL', 'SL', 'EL', 'BL', 'LEAVE']);
const CALL_CODES  = new Set(['OC', 'ONCALL', 'ON_CALL']);

let rosterState = null;
let rosterUnsub = null;

const ROSTER_NAME_ALIASES = {
  KEN: 'KEN',
  CHARM: 'CHARM',
  RIEL: 'RIELMART',
  RIELMART: 'RIELMART',
  CRIS: 'CRIS',
  DREW: 'ANDREW',
  ANDREW: 'ANDREW',
  CARMIE: 'CARMIE'
};

function normalizeRosterKey(name) {
  const k = String(name || '').trim().toUpperCase();
  return ROSTER_NAME_ALIASES[k] || k;
}

function loadRosterCache() {
  try {
    const raw = localStorage.getItem(ROSTER_STORAGE_KEY);
    if (raw) {
      const p = JSON.parse(raw);
      if (p && p.roster) { rosterState = p; return; }
    }
  } catch (e) {}
}

function getDayISO(sheet, di) {
  if (sheet && sheet.weekOf) {
    const base = parseISO(sheet.weekOf);
    const d = new Date(base);
    d.setDate(base.getDate() + di);
    return toISO(d);
  }
  return null;
}

function getRosterStatusesForDate(isoDate) {
  if (!isoDate || !rosterState || !rosterState.roster) return [];
  const [y, m, dayStr] = isoDate.split('-');
  const ym = `${y}-${m}`;
  const dayIdx = Number(dayStr) - 1;
  const monthMap = rosterState.roster[ym];
  if (!monthMap) return [];

  const byNorm = {};
  Object.keys(monthMap).forEach(memberName => {
    byNorm[normalizeRosterKey(memberName)] = {
      display: memberName.toUpperCase(),
      code: String((monthMap[memberName] || [])[dayIdx] || '').trim().toUpperCase()
    };
  });

  const results = [];
  const seen = new Set();

  teamMembers.forEach(m => {
    const norm = normalizeRosterKey(m);
    const entry = byNorm[norm];
    if (!entry || seen.has(norm)) return;
    seen.add(norm);
    if (LEAVE_CODES.has(entry.code)) {
      results.push({ member: m, code: entry.code, type: 'leave', label: 'On Leave' });
    } else if (CALL_CODES.has(entry.code)) {
      results.push({ member: m, code: entry.code, type: 'duty', label: 'On Call' });
    }
  });

  Object.keys(byNorm).forEach(norm => {
    if (seen.has(norm)) return;
    const entry = byNorm[norm];
    if (LEAVE_CODES.has(entry.code)) {
      results.push({ member: entry.display, code: entry.code, type: 'leave', label: 'On Leave' });
    } else if (CALL_CODES.has(entry.code)) {
      results.push({ member: entry.display, code: entry.code, type: 'duty', label: 'On Call' });
    }
  });

  return results;
}

function connectRosterBridge(db, cfg) {
  if (rosterUnsub) { rosterUnsub(); rosterUnsub = null; }
  const rosterDoc = (cfg.rosterDocId || 'team_roster_2027_team').trim();
  if (!db || !rosterDoc) return;
  try {
    rosterUnsub = db.collection(cfg.collection).doc(rosterDoc).onSnapshot(
      (snap) => {
        if (!snap.exists) return;
        const data = snap.data() || {};
        if (data.state && data.state.roster) {
          rosterState = data.state;
          try { localStorage.setItem(ROSTER_STORAGE_KEY, JSON.stringify(rosterState)); } catch (e) {}
          if (activeView === 'summary') renderSummary(); else renderBoard();
        }
      },
      (err) => { console.warn('Roster bridge listener error:', err); }
    );
  } catch (e) { console.warn('Roster bridge init failed:', e); }
}

loadRosterCache();
loadLocal();
renderAll();
connectFirestore();
</script>
</body>
</html>
