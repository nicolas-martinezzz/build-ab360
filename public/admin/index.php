<?php
declare(strict_types=1);
require_once file_exists(__DIR__ . "/.local") ? __DIR__ . "/auth.local.php" : __DIR__ . "/auth.php";
requireAuth();

$userEmail = $_SESSION["admin_email"] ?? "";
$csrf      = csrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Yutopias Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/ag-grid-community@31.3.2/dist/ag-grid-community.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.14.0/dist/driver.css" integrity="sha384-BJfO5/tOobs3YQKlK7AV19ilZxd21Hf8EaBcHREEzsJqlntNPqPWP27BSUqHQ45G" crossorigin="anonymous">
  <script src="https://cdn.jsdelivr.net/npm/driver.js@1.14.0/dist/driver.js.iife.js" integrity="sha384-0fSBYDd+zN+yo/szH/rAT0tN30dPGCDcfyS9XXEQtz/tXLMqBh/ewu0KDMlZQKjQ" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.7/Sortable.min.js" integrity="sha384-DgmC6Xe2bSN2WjTDXzWYbUbxyhNP+NNkGDR/g78pCXV7E7rcVTGxVg0uIVCUUcBc" crossorigin="anonymous"></script>

  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:         #09090B;
      --surface:    #111113;
      --surface-2:  #18181B;
      --border:     #27272A;
      --border-2:   #3F3F46;
      --text:       #FAFAFA;
      --text-2:     #A1A1AA;
      --text-3:     #71717A;
      --accent:     #166534;
      --accent-lt:  #22C55E;
      --radius:     6px;
    }

    html.light {
      --bg:         #F4F4F5;
      --surface:    #FFFFFF;
      --surface-2:  #F4F4F5;
      --border:     #E4E4E7;
      --border-2:   #D4D4D8;
      --text:       #09090B;
      --text-2:     #3F3F46;
      --text-3:     #71717A;
      --accent:     #166534;
      --accent-lt:  #16A34A;
    }

    html.light .ag-theme-alpine-dark {
      --ag-background-color:              #FFFFFF;
      --ag-header-background-color:       #F4F4F5;
      --ag-odd-row-background-color:      #FFFFFF;
      --ag-row-hover-color:               rgba(0,0,0,.03);
      --ag-selected-row-background-color: rgba(22,163,74,.06);
      --ag-border-color:                  #E4E4E7;
      --ag-header-foreground-color:       #71717A;
      --ag-foreground-color:              #3F3F46;
    }

    /* ── Theme toggle button ────────────────────────────────── */
    .btn-theme {
      display: flex; align-items: center; justify-content: center;
      width: 32px; height: 32px;
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); cursor: pointer;
      color: var(--text-3); transition: color .15s, border-color .15s;
    }
    .btn-theme:hover { color: var(--text); border-color: var(--border-2); }
    .icon-dark  { display: block; }
    .icon-light { display: none; }
    html.light .icon-dark  { display: none; }
    html.light .icon-light { display: block; }

    html, body {
      height: 100%;
      font-family: "Inter", -apple-system, BlinkMacSystemFont, sans-serif;
      font-size: 13px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }
    body { background: var(--bg); color: var(--text); display: flex; flex-direction: column; }

    /* ── Topbar ───────────────────────────────────────────────── */
    .topbar {
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 20px; height: 52px;
      background: var(--surface); border-bottom: 1px solid var(--border);
      flex-shrink: 0; position: sticky; top: 0; z-index: 10;
    }
    .topbar-brand {
      font-size: 13px; font-weight: 600; letter-spacing: .08em;
      text-transform: uppercase; color: var(--text); user-select: none;
    }
    .topbar-brand span { color: var(--text-3); font-weight: 400; margin-left: 6px; text-transform: none; letter-spacing: 0; }
    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .topbar-user {
      display: flex; align-items: center; gap: 8px;
      padding: 4px 10px; border-radius: var(--radius);
      background: var(--surface-2); border: 1px solid var(--border);
    }
    .topbar-avatar {
      width: 22px; height: 22px; border-radius: 50%;
      background: var(--accent); display: flex; align-items: center; justify-content: center;
      font-size: 11px; font-weight: 600; color: #fff; flex-shrink: 0;
    }
    .topbar-email { font-size: 12px; color: var(--text-2); }
    .btn-logout {
      padding: 5px 12px; background: transparent;
      border: 1px solid var(--border); border-radius: var(--radius);
      color: var(--text-3); font-size: 12px; font-family: inherit;
      cursor: pointer; transition: color .15s, border-color .15s;
    }
    .btn-logout:hover { color: var(--text); border-color: var(--border-2); }

    /* ── Layout ──────────────────────────────────────────────── */
    .layout { display: flex; flex: 1; overflow: hidden; min-height: 0; }

    /* ── Sidebar ─────────────────────────────────────────────── */
    .sidebar {
      width: 216px; flex-shrink: 0;
      background: var(--surface); border-right: 1px solid var(--border);
      padding: 16px 0; overflow-y: auto;
      display: flex; flex-direction: column;
    }
    .sidebar-section {
      padding: 0 12px; margin-bottom: 4px;
    }
    .sidebar-label {
      font-size: 11px; font-weight: 500; color: var(--text-3);
      text-transform: uppercase; letter-spacing: .06em;
      padding: 8px 8px 4px;
    }
    .nav-item {
      display: flex; align-items: center; gap: 8px;
      padding: 7px 8px; font-size: 13px; cursor: pointer;
      color: var(--text-2); border-radius: var(--radius);
      transition: all .12s; user-select: none; font-weight: 400;
    }
    .nav-item:hover { color: var(--text); background: var(--surface-2); }
    .nav-item.active { color: var(--text); background: var(--surface-2); font-weight: 500; }
    .nav-item.active .nav-dot { background: var(--accent-lt); }
    .nav-dot {
      width: 6px; height: 6px; border-radius: 50%;
      background: var(--border-2); flex-shrink: 0; transition: background .12s;
    }
    .sidebar-divider {
      height: 1px; background: var(--border); margin: 8px 12px;
    }

    /* ── Main ────────────────────────────────────────────────── */
    .main { flex: 1; overflow-y: auto; padding: 28px 32px; min-width: 0; }

    /* ── Section ─────────────────────────────────────────────── */
    .section { display: none; }
    .section.active { display: block; }

    .page-header { margin-bottom: 24px; }
    .page-title { font-size: 18px; font-weight: 600; color: var(--text); }
    .page-subtitle { font-size: 13px; color: var(--text-3); margin-top: 2px; }

    /* ── Stat cards ─────────────────────────────────────────── */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
      gap: 12px; margin-bottom: 28px;
    }
    .stat-card {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 16px 18px;
      transition: border-color .15s;
    }
    .stat-card:hover { border-color: var(--border-2); }
    .stat-label {
      font-size: 11px; font-weight: 500; color: var(--text-3);
      text-transform: uppercase; letter-spacing: .05em;
    }
    .stat-value {
      font-size: 26px; font-weight: 600; margin-top: 8px;
      color: var(--text); letter-spacing: -.02em;
    }
    .stat-sub { font-size: 11px; color: var(--text-3); margin-top: 4px; }

    /* ── Live indicator ──────────────────────────────────────── */
    .live-badge {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: 11px; color: var(--text-3); float: right; margin-top: 4px;
    }
    .live-dot {
      width: 6px; height: 6px; border-radius: 50%;
      background: var(--accent-lt); animation: pulse 2s infinite;
    }
    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: .3; }
    }
    .refresh-timer { font-size: 11px; color: var(--text-3); }

    /* ── Charts ──────────────────────────────────────────────── */
    .charts-grid {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 16px; margin-bottom: 28px;
    }
    .chart-card {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px;
    }
    .chart-card.wide { grid-column: span 2; }
    .chart-label {
      font-size: 11px; font-weight: 500; color: var(--text-3);
      text-transform: uppercase; letter-spacing: .05em; margin-bottom: 16px;
    }

    /* ── Dashboard blocks ────────────────────────────────────────── */
    .dash-block {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 20px;
    }
    .dash-block-title {
      font-size: 11px; font-weight: 500; color: var(--text-3);
      text-transform: uppercase; letter-spacing: .05em; margin-bottom: 16px;
    }

    /* ── Funnel bars ─────────────────────────────────────────────── */
    .funnel-row {
      display: grid; grid-template-columns: 200px 1fr 60px 64px;
      align-items: center; gap: 12px;
    }
    /* Sin nowrap: una etiqueta larga parte en dos lineas en vez de desbordar la
       columna y pintarse por debajo de la barra. Las cortas no se enteran. */
    .funnel-label {
      font-size: 12px; color: var(--text-2);
      line-height: 1.3; overflow-wrap: break-word;
    }
    .funnel-track { height: 8px; background: var(--border); border-radius: 4px; overflow: hidden; }
    .funnel-fill  { height: 100%; border-radius: 4px; background: var(--accent-lt); transition: width .5s; }
    .funnel-val   { font-size: 13px; font-weight: 600; color: var(--text); text-align: right; }
    .funnel-pct   { font-size: 11px; color: var(--text-3); text-align: right; }

    /* ── KPI card delta ──────────────────────────────────────────── */
    .stat-trend { font-size: 11px; margin-top: 6px; }
    .stat-trend.up   { color: #22C55E; }
    .stat-trend.down { color: #EF4444; }
    .stat-trend.neutral { color: var(--text-3); }
    .chart-wrap { position: relative; height: 200px; }

    /* ── Table toolbar ───────────────────────────────────────── */
    .table-toolbar {
      display: flex; align-items: center; gap: 8px;
      margin-bottom: 12px; flex-wrap: wrap;
    }
    .search-wrap {
      position: relative; flex: 1; min-width: 200px; max-width: 320px;
    }
    .search-icon {
      position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
      color: var(--text-3); pointer-events: none;
    }
    .search-input {
      width: 100%; padding: 7px 10px 7px 30px;
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); color: var(--text);
      font-size: 12px; font-family: inherit; outline: none;
      transition: border-color .15s;
    }
    .search-input::placeholder { color: var(--text-3); }
    .search-input:focus { border-color: var(--border-2); }

    .toolbar-select {
      padding: 7px 10px; background: var(--surface-2);
      border: 1px solid var(--border); border-radius: var(--radius);
      color: var(--text-2); font-size: 12px; font-family: inherit;
      outline: none; cursor: pointer;
    }
    .btn-export {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 7px 12px; background: var(--surface-2);
      border: 1px solid var(--border); border-radius: var(--radius);
      color: var(--text-2); font-size: 12px; font-family: inherit;
      cursor: pointer; text-decoration: none; transition: all .15s;
      white-space: nowrap;
    }
    .btn-export:hover { color: var(--text); border-color: var(--border-2); }
    .table-info { margin-left: auto; font-size: 12px; color: var(--text-3); }

    /* ── AG Grid ─────────────────────────────────────────────── */
    .ag-wrap { width: 100%; height: 520px; border-radius: var(--radius); overflow: hidden; }

    .ag-theme-alpine-dark {
      --ag-background-color:          #111113;
      --ag-header-background-color:   #09090B;
      --ag-odd-row-background-color:  #111113;
      --ag-row-hover-color:           rgba(255,255,255,.03);
      --ag-selected-row-background-color: rgba(34,197,94,.06);
      --ag-border-color:              #27272A;
      --ag-header-foreground-color:   #71717A;
      --ag-foreground-color:          #A1A1AA;
      --ag-font-size:                 12px;
      --ag-font-family:               "Inter", sans-serif;
      --ag-cell-horizontal-padding:   14px;
      --ag-row-height:                40px;
      --ag-header-height:             40px;
    }

    /* ── Pagination ──────────────────────────────────────────── */
    .pagination {
      display: flex; align-items: center; gap: 8px; margin-top: 12px;
      justify-content: flex-end;
    }
    .page-btn {
      padding: 5px 12px; background: var(--surface-2);
      border: 1px solid var(--border); border-radius: var(--radius);
      color: var(--text-2); font-size: 12px; font-family: inherit;
      cursor: pointer; transition: all .12s;
    }
    .page-btn:disabled { opacity: .3; cursor: not-allowed; }
    .page-btn:not(:disabled):hover { color: var(--text); border-color: var(--border-2); }
    .page-info { font-size: 12px; color: var(--text-3); padding: 0 4px; }

    /* ── Empty state ─────────────────────────────────────────── */
    .empty { padding: 48px 0; text-align: center; color: var(--text-3); font-size: 13px; }

    /* ── Drawer ──────────────────────────────────────────────── */
    .drawer-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,.5);
      z-index: 40; opacity: 0; pointer-events: none; transition: opacity .2s;
    }
    .drawer-overlay.open { opacity: 1; pointer-events: all; }
    .drawer {
      position: fixed; top: 0; right: 0; bottom: 0;
      width: min(680px, 100vw); background: var(--surface);
      border-left: 1px solid var(--border); z-index: 50;
      display: flex; flex-direction: column;
      transform: translateX(100%); transition: transform .25s cubic-bezier(.4,0,.2,1);
      overflow: hidden;
    }
    .drawer.open { transform: translateX(0); }
    .drawer-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      padding: 16px 20px; border-bottom: 1px solid var(--border); flex-shrink: 0;
    }
    .drawer-title { font-size: 14px; font-weight: 600; color: var(--text); }
    .drawer-subtitle { font-size: 12px; color: var(--text-3); margin-top: 2px; }
    .btn-close {
      display: flex; align-items: center; justify-content: center;
      width: 28px; height: 28px; border-radius: var(--radius);
      background: var(--surface-2); border: 1px solid var(--border);
      color: var(--text-3); cursor: pointer; flex-shrink: 0; transition: all .12s;
    }
    .btn-close:hover { color: var(--text); border-color: var(--border-2); }
    .drawer-body { flex: 1; overflow-y: auto; padding: 20px; }
    .drawer-meta {
      display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px;
    }
    .drawer-meta-item {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 10px 12px;
    }
    .drawer-meta-label { font-size: 10px; font-weight: 500; color: var(--text-3); text-transform: uppercase; letter-spacing: .05em; }
    .drawer-meta-value { font-size: 13px; color: var(--text); margin-top: 3px; font-weight: 500; }
    .drawer-score-bar {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 14px 16px; margin-bottom: 20px;
    }
    .drawer-score-title { font-size: 11px; font-weight: 500; color: var(--text-3); text-transform: uppercase; letter-spacing: .05em; margin-bottom: 12px; }
    .dim-bars { display: flex; flex-direction: column; gap: 8px; }
    .dim-row { display: flex; align-items: center; gap: 10px; }
    .dim-label { font-size: 11px; color: var(--text-2); width: 180px; flex-shrink: 0; }
    .dim-track { flex: 1; height: 6px; background: var(--border); border-radius: 3px; overflow: hidden; }
    .dim-fill { height: 100%; border-radius: 3px; transition: width .4s; }
    .dim-val { font-size: 11px; color: var(--text-3); width: 32px; text-align: right; flex-shrink: 0; }
    .questions-list { display: flex; flex-direction: column; gap: 12px; }
    .q-section-title { font-size: 11px; font-weight: 500; color: var(--text-3); text-transform: uppercase; letter-spacing: .05em; margin-bottom: 12px; }
    .q-card {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 14px 16px;
    }
    .q-header { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px; }
    .q-num {
      font-size: 10px; font-weight: 600; color: var(--text-3);
      background: var(--border); border-radius: 3px; padding: 2px 6px; flex-shrink: 0; margin-top: 1px;
    }
    .q-dim { font-size: 10px; font-weight: 600; padding: 2px 6px; border-radius: 3px; flex-shrink: 0; margin-top: 1px; }
    .q-dim-A { background: rgba(34,197,94,.15); color: #22C55E; }
    .q-dim-B { background: rgba(34,197,94,.12); color: #4ADE80; }
    .q-dim-C { background: rgba(34,197,94,.1);  color: #86EFAC; }
    .q-dim-D { background: rgba(22,101,52,.4);  color: #86EFAC; }
    .q-text { font-size: 12px; color: var(--text); font-weight: 500; line-height: 1.5; }
    .q-opts { display: flex; flex-direction: column; gap: 5px; margin-top: 10px; }
    .q-opt {
      display: flex; align-items: flex-start; gap: 8px;
      padding: 8px 10px; border-radius: 4px; font-size: 12px;
      color: var(--text-3); line-height: 1.4; border: 1px solid transparent;
    }
    .q-opt.sel-0   { background: rgba(34,197,94,.1);  border-color: rgba(34,197,94,.3);  color: var(--text); }
    .q-opt.sel-30  { background: rgba(132,204,22,.08); border-color: rgba(132,204,22,.25);color: var(--text); }
    .q-opt.sel-70  { background: rgba(234,179,8,.08);  border-color: rgba(234,179,8,.25); color: var(--text); }
    .q-opt.sel-100 { background: rgba(239,68,68,.08);  border-color: rgba(239,68,68,.25); color: var(--text); }
    .q-opt-marker {
      width: 14px; height: 14px; border-radius: 50%; flex-shrink: 0; margin-top: 2px;
      border: 1.5px solid var(--border-2);
    }
    .q-opt.sel-0   .q-opt-marker { border-color: #22C55E; background: #22C55E; }
    .q-opt.sel-30  .q-opt-marker { border-color: #84CC16; background: #84CC16; }
    .q-opt.sel-70  .q-opt-marker { border-color: #EAB308; background: #EAB308; }
    .q-opt.sel-100 .q-opt-marker { border-color: #EF4444; background: #EF4444; }
    .drawer-loading { padding: 40px 0; text-align: center; color: var(--text-3); font-size: 13px; }
    .click-hint { font-size: 11px; color: var(--text-3); }

    /* ── Content section ─────────────────────────────────────────────────────── */
    .content-toolbar {
      display: flex; align-items: center; gap: 8px;
      margin-bottom: 12px; flex-wrap: wrap;
    }
    .btn-primary {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 7px 14px; background: var(--accent);
      border: 1px solid var(--accent); border-radius: var(--radius);
      color: #fff; font-size: 12px; font-family: inherit;
      cursor: pointer; transition: opacity .15s; white-space: nowrap;
    }
    .btn-primary:hover { opacity: .85; }
    .btn-danger {
      padding: 5px 10px; background: transparent;
      border: 1px solid #EF4444; border-radius: var(--radius);
      color: #EF4444; font-size: 11px; font-family: inherit;
      cursor: pointer; transition: opacity .15s;
    }
    .btn-danger:hover { opacity: .7; }
    .btn-edit {
      padding: 5px 10px; background: transparent;
      border: 1px solid var(--border-2); border-radius: var(--radius);
      color: var(--text-2); font-size: 11px; font-family: inherit;
      cursor: pointer; transition: all .12s;
    }
    .btn-edit:hover { color: var(--text); border-color: var(--text-3); }
    .type-badge {
      display: inline-block; padding: 2px 7px; border-radius: 3px;
      font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
    }
    .type-badge.article { background: rgba(34,197,94,.15); color: #22C55E; }
    .type-badge.ebook   { background: rgba(129,140,248,.15); color: #818CF8; }

    /* ── Modal ───────────────────────────────────────────────────────────────── */
    .modal-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,.6);
      z-index: 60; opacity: 0; pointer-events: none; transition: opacity .2s;
      display: flex; align-items: flex-start; justify-content: center;
      padding: 40px 16px; overflow-y: auto;
    }
    .modal-overlay.open { opacity: 1; pointer-events: all; }
    .modal {
      background: var(--surface); border: 1px solid var(--border);
      border-radius: 8px; width: 100%; max-width: 860px;
      display: flex; flex-direction: column;
      transform: translateY(-16px); transition: transform .25s cubic-bezier(.4,0,.2,1);
      flex-shrink: 0;
    }
    .modal-overlay.open .modal { transform: translateY(0); }
    .modal-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 16px 20px; border-bottom: 1px solid var(--border); flex-shrink: 0;
    }
    .modal-title { font-size: 14px; font-weight: 600; color: var(--text); }
    .modal-body { padding: 20px; overflow-y: auto; }
    .modal-footer {
      display: flex; align-items: center; justify-content: flex-end; gap: 8px;
      padding: 14px 20px; border-top: 1px solid var(--border);
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
    .form-row.full { grid-template-columns: 1fr; }
    .form-row.three { grid-template-columns: 1fr 1fr 1fr; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    .form-label { font-size: 11px; font-weight: 500; color: var(--text-3); text-transform: uppercase; letter-spacing: .05em; }
    .form-input, .form-select, .form-textarea {
      padding: 7px 10px; background: var(--surface-2);
      border: 1px solid var(--border); border-radius: var(--radius);
      color: var(--text); font-size: 12px; font-family: inherit;
      outline: none; transition: border-color .15s;
    }
    .form-input:focus, .form-select:focus, .form-textarea:focus { border-color: var(--border-2); }
    .form-textarea { resize: vertical; min-height: 80px; }
    .form-checkbox-row { display: flex; align-items: center; gap: 8px; }
    .form-checkbox-row input { accent-color: var(--accent-lt); width: 14px; height: 14px; cursor: pointer; }
    .form-checkbox-row label { font-size: 12px; color: var(--text-2); cursor: pointer; }

    /* ── Locale tabs ─────────────────────────────────────────────────────────── */
    .locale-tabs { display: flex; gap: 4px; margin-bottom: 14px; border-bottom: 1px solid var(--border); }
    .locale-tab {
      padding: 7px 14px; font-size: 12px; font-weight: 500;
      color: var(--text-3); cursor: pointer; border-bottom: 2px solid transparent;
      margin-bottom: -1px; transition: all .12s;
    }
    .locale-tab:hover { color: var(--text); }
    .locale-tab.active { color: var(--accent-lt); border-bottom-color: var(--accent-lt); }
    .locale-panel { display: none; }
    .locale-panel.active { display: block; }

    /* ── Content JSON editor ─────────────────────────────────────────────────── */
    .content-editor {
      font-family: "Consolas", "Monaco", monospace; font-size: 11px;
      min-height: 180px; line-height: 1.5;
    }
    .sections-builder { display: flex; flex-direction: column; gap: 8px; }
    .section-item {
      background: var(--surface-2); border: 1px solid var(--border);
      border-radius: var(--radius); padding: 10px 12px;
      display: flex; flex-direction: column; gap: 8px;
    }
    .section-item-header { display: flex; align-items: center; gap: 8px; }
    .section-item-type {
      font-size: 10px; font-weight: 600; color: var(--text-3);
      background: var(--border); border-radius: 3px; padding: 2px 6px;
    }
    .section-item-actions { margin-left: auto; display: flex; gap: 4px; }
    .btn-icon {
      display: flex; align-items: center; justify-content: center;
      width: 24px; height: 24px; border-radius: 4px;
      background: transparent; border: 1px solid var(--border);
      color: var(--text-3); cursor: pointer; font-size: 13px; line-height: 1;
      transition: all .12s;
    }
    .btn-icon:hover { color: var(--text); border-color: var(--border-2); }
    .btn-icon.danger:hover { color: #EF4444; border-color: #EF4444; }
    .add-section-bar {
      display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px;
    }
    .btn-add-section {
      padding: 4px 10px; background: transparent;
      border: 1px dashed var(--border-2); border-radius: var(--radius);
      color: var(--text-3); font-size: 11px; font-family: inherit;
      cursor: pointer; transition: all .12s;
    }
    .btn-add-section:hover { color: var(--text); border-color: var(--text-3); }

    /* ── Artículos y eBooks (editor) ─────────────────────────────────────────── */
    :root { --ce-warn:#FBBF24; --ce-err:#F87171; --ce-ok:#4ADE80; --ce-warn-bg:rgba(251,191,36,.10); --ce-err-bg:rgba(248,113,113,.10); --ce-ok-bg:rgba(74,222,128,.10); }
    html.light { --ce-warn:#92400E; --ce-err:#B91C1C; --ce-ok:#166534; --ce-warn-bg:rgba(180,83,9,.08); --ce-err-bg:rgba(185,28,28,.07); --ce-ok-bg:rgba(22,101,52,.08); }
    .sr-only { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
    .ce-overlay button:focus-visible, .ce-overlay a:focus-visible, .ce-overlay input:focus-visible, .ce-overlay select:focus-visible,
    .ce-overlay textarea:focus-visible, #section-contenido button:focus-visible, #section-contenido input:focus-visible,
    #section-contenido select:focus-visible, .ce-lib-item:focus-visible { outline:2px solid var(--accent-lt); outline-offset:2px; }
    .btn-primary[disabled], .btn-edit[disabled], .btn-danger[disabled] { opacity:.5; cursor:not-allowed; }
    .ce-notice { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; margin-bottom:12px; border:1px solid var(--border); border-left:3px solid var(--ce-ok); background:var(--surface); border-radius:var(--radius); font-size:13px; color:var(--text); }
    .ce-notice.error { border-left-color:var(--ce-err); }
    .ce-list { list-style:none; display:flex; flex-direction:column; border:1px solid var(--border); border-radius:8px; background:var(--surface); overflow:hidden; }
    .ce-row { display:grid; grid-template-columns:72px minmax(0,1fr) auto; gap:14px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--border); }
    .ce-row:last-child { border-bottom:0; }
    .ce-thumb { width:72px; height:48px; border-radius:4px; object-fit:cover; background:var(--surface-2); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; font-size:10px; color:var(--text-2); text-align:center; }
    .ce-title { font-size:14px; font-weight:600; color:var(--text); overflow-wrap:anywhere; }
    .ce-slug { font-family:monospace; font-size:11px; color:var(--text-2); overflow-wrap:anywhere; }
    .ce-meta { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-top:4px; font-size:12px; color:var(--text-2); }
    .ce-badge { display:inline-block; padding:2px 7px; border-radius:3px; font-size:10px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; }
    .ce-badge.published { background:var(--ce-ok-bg); color:var(--ce-ok); border:1px solid var(--ce-ok); }
    .ce-badge.draft { background:var(--surface-2); color:var(--text-2); border:1px solid var(--border-2); }
    .ce-chips { display:inline-flex; gap:4px; }
    .ce-chip { font-size:10px; font-weight:600; padding:1px 6px; border-radius:3px; border:1px dashed var(--border-2); color:var(--text-2); opacity:.65; }
    .ce-chip.on { border:1px solid var(--ce-ok); color:var(--ce-ok); background:var(--ce-ok-bg); opacity:1; }
    .ce-problems { margin-top:6px; font-size:12px; color:var(--ce-warn); }
    .ce-actions { display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-end; }
    .ce-actions button, .ce-foot button { min-height:32px; }
    @media (max-width:760px) {
      .ce-row { grid-template-columns:56px minmax(0,1fr); }
      .ce-thumb { width:56px; height:40px; }
      .ce-actions { grid-column:1 / -1; justify-content:flex-start; }
    }

    .ce-overlay { position:fixed; inset:0; z-index:70; background:rgba(0,0,0,.6); display:none; justify-content:center; }
    .ce-overlay.open { display:flex; }
    .ce-dialog { width:100%; max-width:1040px; height:100%; background:var(--surface); display:flex; flex-direction:column; min-height:0; }
    @media (min-width:1100px) { .ce-overlay { padding:16px 0; } .ce-dialog { border:1px solid var(--border); border-radius:8px; } }
    .ce-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 20px; border-bottom:1px solid var(--border); flex-shrink:0; }
    .ce-head h2 { font-size:15px; font-weight:600; color:var(--text); }
    .ce-head-info { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:2px; font-size:12px; color:var(--text-2); }
    .ce-state.dirty { color:var(--ce-warn); }
    .ce-state.saved { color:var(--ce-ok); }
    .ce-body { flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:16px; min-height:0; }
    .ce-foot { display:flex; flex-wrap:wrap; align-items:center; justify-content:flex-end; gap:8px; padding:12px 20px; border-top:1px solid var(--border); flex-shrink:0; }
    .ce-foot .ce-spacer { margin-right:auto; }
    .ce-foot-msg { font-size:13px; font-weight:500; color:var(--ce-ok); }
    .ce-foot-msg.warn { color:var(--ce-warn); }
    .ce-foot-msg.error { color:var(--ce-err); }
    .ce-card { border:1px solid var(--border); border-radius:8px; padding:16px; background:var(--surface); }
    .ce-card > h3 { font-size:13px; font-weight:600; color:var(--text); margin-bottom:12px; }
    .ce-card .form-label, .ce-body .form-label { text-transform:none; letter-spacing:0; font-size:12px; font-weight:500; color:var(--text-2); }
    .ce-card .form-input, .ce-card .form-select, .ce-card .form-textarea { font-size:13px; }
    .ce-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-bottom:12px; }
    .ce-help { font-size:12px; color:var(--text-2); }
    .ce-count { font-size:11px; color:var(--text-2); }
    .ce-count.over { color:var(--ce-warn); }
    .ce-warnline { font-size:12px; color:var(--ce-warn); }
    .ce-checks { display:flex; flex-wrap:wrap; gap:6px 18px; border:0; }
    .ce-checks legend { font-size:12px; font-weight:500; color:var(--text-2); margin-bottom:6px; }
    .ce-check { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text); cursor:pointer; }
    .ce-check input { accent-color:var(--accent-lt); width:16px; height:16px; }
    .ce-msg { border:1px solid var(--border); border-left:3px solid var(--ce-ok); border-radius:var(--radius); padding:12px 14px; font-size:13px; color:var(--text); background:var(--surface-2); }
    .ce-msg.error { border-left-color:var(--ce-err); background:var(--ce-err-bg); }
    .ce-msg.warn { border-left-color:var(--ce-warn); background:var(--ce-warn-bg); }
    .ce-msg strong { display:block; margin-bottom:4px; }
    .ce-msg ul { margin:4px 0 0 18px; }
    .ce-msg[hidden] { display:none; }
    .ce-media { display:flex; flex-direction:column; gap:8px; }
    .ce-media-preview { display:flex; align-items:center; gap:12px; }
    .ce-media-img { width:120px; height:80px; object-fit:cover; border-radius:4px; border:1px solid var(--border); background:var(--surface-2); }
    .ce-media-empty { width:120px; height:80px; border-radius:4px; border:1px dashed var(--border-2); display:flex; align-items:center; justify-content:center; font-size:11px; color:var(--text-2); text-align:center; padding:4px; }
    .ce-media-actions { display:flex; flex-wrap:wrap; gap:6px; }
    .ce-progress { height:8px; background:var(--surface-2); border:1px solid var(--border); border-radius:4px; overflow:hidden; }
    .ce-progress > div { height:100%; background:var(--accent-lt); width:0; transition:width .15s; }
    .ce-err { font-size:12px; color:var(--ce-err); }
    .ce-tabs { display:flex; gap:4px; border-bottom:1px solid var(--border); margin-bottom:14px; flex-wrap:wrap; }
    .ce-tab { padding:9px 16px; font-size:13px; font-weight:500; font-family:inherit; color:var(--text-2); background:none; border:0; border-bottom:2px solid transparent; margin-bottom:-1px; cursor:pointer; display:inline-flex; gap:6px; align-items:center; }
    .ce-tab:hover { color:var(--text); }
    .ce-tab[aria-selected="true"] { color:var(--accent-lt); border-bottom-color:var(--accent-lt); }
    .ce-tab .ce-dot { font-size:11px; color:var(--text-2); }
    .ce-tab .ce-dot.ok { color:var(--ce-ok); }
    .ce-fields { display:flex; flex-direction:column; gap:12px; margin-bottom:18px; }
    .ce-blocks { display:flex; flex-direction:column; gap:10px; }
    .ce-block { background:var(--surface-2); border:1px solid var(--border); border-radius:var(--radius); padding:12px; display:flex; flex-direction:column; gap:10px; }
    .ce-block-head { display:flex; align-items:center; gap:8px; }
    .ce-block-name { font-size:13px; font-weight:600; color:var(--text); }
    .ce-block-actions { margin-left:auto; display:flex; gap:4px; }
    .ce-block .btn-icon { width:32px; height:32px; font-size:15px; }
    .ce-head-tools { display:flex; align-items:center; gap:8px; }
    .ce-block .ce-drag { cursor:grab; touch-action:none; }
    .ce-block.sortable-ghost { opacity:.4; }
    .ce-block .btn-icon[disabled] { opacity:.35; cursor:not-allowed; }
    .ce-subrow { border:1px solid var(--border-2); border-radius:var(--radius); padding:10px; display:flex; flex-direction:column; gap:8px; }
    .ce-subrow legend { font-size:11px; font-weight:600; color:var(--text-2); padding:0 4px; }
    .ce-listrow { display:flex; gap:6px; align-items:flex-start; }
    .ce-listrow > .form-group { flex:1; min-width:0; }
    .ce-menu-wrap { margin-top:12px; }
    .ce-menu-wrap .ce-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
    .ce-menu { margin-top:8px; border:1px solid var(--border-2); border-radius:8px; background:var(--surface); padding:6px; display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:4px; }
    .ce-menu[hidden] { display:none; }
    .ce-menu button { text-align:left; background:none; border:1px solid transparent; border-radius:6px; padding:8px 10px; color:var(--text); font-family:inherit; font-size:13px; cursor:pointer; }
    .ce-menu button:hover { background:var(--surface-2); border-color:var(--border); }
    .ce-menu button span { display:block; font-size:12px; color:var(--text-2); margin-top:2px; }
    .ce-lib-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:10px; }
    .ce-hist-list { display:flex; flex-direction:column; }
    .ce-lib-item { background:var(--surface-2); border:1px solid var(--border); border-radius:6px; padding:6px; cursor:pointer; text-align:left; font-family:inherit; color:var(--text); display:flex; flex-direction:column; gap:4px; }
    .ce-lib-item:hover { border-color:var(--accent-lt); }
    .ce-lib-item img { width:100%; height:100px; object-fit:cover; border-radius:4px; }
    .ce-lib-item span { font-size:11px; color:var(--text-2); overflow-wrap:anywhere; }
    .ce-lib-overlay { z-index:90; }
    @media (max-width:640px) {
      .ce-body { padding:14px 12px; } .ce-head, .ce-foot { padding:10px 12px; }
      .ce-foot button { flex:1 1 auto; }
    }
  </style>
</head>
<body>

<header class="topbar">
  <div class="topbar-brand">
    Yutopias <span>Admin</span>
  </div>
  <div class="topbar-right">
    <div class="topbar-user">
      <div class="topbar-avatar"><?= strtoupper(substr($userEmail, 0, 1)) ?></div>
      <span class="topbar-email"><?= htmlspecialchars($userEmail) ?></span>
    </div>
    <button class="btn-theme" id="btn-theme" title="Cambiar tema" onclick="toggleTheme()">
      <svg class="icon-dark" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
      </svg>
      <svg class="icon-light" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
        <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
      </svg>
    </button>
    <form id="logout-form" method="POST" action="logout.php" style="display:none">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    </form>
    <button class="btn-logout" onclick="document.getElementById('logout-form').submit()">Salir</button>
  </div>
</header>

<div class="layout">
  <nav class="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-label">General</div>
      <div class="nav-item active" data-section="dashboard">
        <span class="nav-dot"></span> Dashboard
      </div>
    </div>
    <div class="sidebar-divider"></div>
    <div class="sidebar-section">
      <div class="sidebar-label">Contenido</div>
      <div class="nav-item" data-section="contenido">
        <span class="nav-dot"></span> Artículos &amp; eBooks
      </div>
    </div>
    <div class="sidebar-divider"></div>
    <div class="sidebar-section">
      <div class="sidebar-label">Datos</div>
      <div class="nav-item" data-section="diagnosticos">
        <span class="nav-dot"></span> Autodiagnóstico
      </div>
      <div class="nav-item" data-section="reservaplaza">
        <span class="nav-dot"></span> Reserva-Plaza
      </div>
      <div class="nav-item" data-section="leads">
        <span class="nav-dot"></span> Leads diagnóstico
      </div>
      <div class="nav-item" data-section="newsletter">
        <span class="nav-dot"></span> Newsletter
      </div>
      <div class="nav-item" data-section="bootcamp">
        <span class="nav-dot"></span> Bootcamp
      </div>
      <div class="nav-item" data-section="retos">
        <span class="nav-dot"></span> Retos
      </div>
      <div class="nav-item" data-section="ebook">
        <span class="nav-dot"></span> Ebook Leads
      </div>
      <div class="nav-item" data-section="openlab">
        <span class="nav-dot"></span> OpenLab
      </div>
    </div>
  </nav>

  <main class="main">

    <!-- Dashboard -->
    <section id="section-dashboard" class="section active">
      <div class="page-header">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px">
          <div>
            <div class="page-title">Dashboard</div>
            <div class="page-subtitle">Resumen general de actividad</div>
          </div>
          <div style="display:flex;align-items:center;gap:12px">
            <span class="live-badge"><span class="live-dot"></span> Live</span>
            <span class="refresh-timer" id="refresh-timer"></span>
          </div>
        </div>
      </div>

      <!-- KPI cards -->
      <div class="stats-grid" id="stats-grid"></div>

      <!-- Conversion funnel (horizontal) -->
      <div class="dash-block" style="margin-bottom:16px">
        <div class="dash-block-title">Embudo de conversión</div>
        <div id="funnel-bars" style="display:flex;flex-direction:column;gap:8px;padding:4px 0"></div>
      </div>

      <!-- Row 1: leads over time (wide) + dimension scores -->
      <div class="charts-grid" style="margin-bottom:16px">
        <div class="chart-card wide">
          <div class="chart-label">Actividad últimos 60 días — diagnósticos · newsletter · ebook</div>
          <div class="chart-wrap" style="height:220px"><canvas id="chart-leads-time"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Madurez promedio por dimensión <span style="font-weight:400;text-transform:none;letter-spacing:0">(0 = más maduro)</span></div>
          <div class="chart-wrap"><canvas id="chart-dims"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Score promedio por perfil</div>
          <div class="chart-wrap"><canvas id="chart-score-profile"></canvas></div>
        </div>
      </div>

      <!-- Row 2: abandono + perfiles + scores + locales -->
      <div class="charts-grid" style="margin-bottom:16px">
        <div class="chart-card wide">
          <div class="chart-label">Respuestas por pregunta — abandono del diagnóstico</div>
          <div class="chart-wrap" style="height:200px"><canvas id="chart-dropout"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Distribución de scores</div>
          <div class="chart-wrap"><canvas id="chart-scores"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Perfiles</div>
          <div class="chart-wrap"><canvas id="chart-profiles"></canvas></div>
        </div>
      </div>

      <!-- Row 3: top retos + ebook fuentes + idiomas -->
      <div class="charts-grid">
        <div class="chart-card" style="grid-column:span 2">
          <div class="chart-label">Top retos identificados</div>
          <div class="chart-wrap" style="height:200px"><canvas id="chart-retos"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Fuentes de descarga del ebook</div>
          <div class="chart-wrap"><canvas id="chart-ebook-src"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-label">Idiomas</div>
          <div class="chart-wrap"><canvas id="chart-locales"></canvas></div>
        </div>
      </div>
    </section>

    <!-- Diagnósticos -->
    <section id="section-diagnosticos" class="section">
      <div class="page-header">
        <div class="page-title">Diagnósticos</div>
        <div class="page-subtitle">Todas las sesiones con resultados completos</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="diag-search" placeholder="Buscar...">
        </div>
        <select class="toolbar-select" id="diag-status">
          <option value="all">Todos los estados</option>
          <option value="completed">Completados</option>
        </select>
        <a id="export-diag-full-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="diag-info"></span>
        <span class="click-hint">↗ Clic en fila para ver respuestas</span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-diagnosticos"></div>
      <div class="pagination">
        <button class="page-btn" id="diag-prev" disabled>Anterior</button>
        <span class="page-info" id="diag-page">1</span>
        <button class="page-btn" id="diag-next">Siguiente</button>
      </div>
    </section>

    <!-- Reserva-Plaza -->
    <section id="section-reservaplaza" class="section">
      <div class="page-header">
        <div class="page-title">Reserva-Plaza</div>
        <div class="page-subtitle">Solicitudes del formulario de Bootcamp Zero</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="rp-search" placeholder="Buscar...">
        </div>
        <a id="export-rp-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="rp-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-reservaplaza"></div>
      <div class="pagination">
        <button class="page-btn" id="rp-prev" disabled>Anterior</button>
        <span class="page-info" id="rp-page">1</span>
        <button class="page-btn" id="rp-next">Siguiente</button>
      </div>
    </section>

    <!-- Leads diagnóstico -->
    <section id="section-leads" class="section">
      <div class="page-header">
        <div class="page-title">Leads diagnóstico</div>
        <div class="page-subtitle">Contactos que completaron el formulario de datos</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="ld-search" placeholder="Buscar...">
        </div>
        <a id="export-ld-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="ld-info"></span>
        <span class="click-hint">↗ Clic en fila para ver respuestas</span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-leads"></div>
      <div class="pagination">
        <button class="page-btn" id="ld-prev" disabled>Anterior</button>
        <span class="page-info" id="ld-page">1</span>
        <button class="page-btn" id="ld-next">Siguiente</button>
      </div>
    </section>

    <!-- Newsletter -->
    <section id="section-newsletter" class="section">
      <div class="page-header">
        <div class="page-title">Newsletter</div>
        <div class="page-subtitle">Suscriptores del footer</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="nl-search" placeholder="Buscar...">
        </div>
        <a id="export-nl-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="nl-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-newsletter"></div>
      <div class="pagination">
        <button class="page-btn" id="nl-prev" disabled>Anterior</button>
        <span class="page-info" id="nl-page">1</span>
        <button class="page-btn" id="nl-next">Siguiente</button>
      </div>
    </section>

    <!-- Bootcamp -->
    <section id="section-bootcamp" class="section">
      <div class="page-header">
        <div class="page-title">Bootcamp</div>
        <div class="page-subtitle">Leads del formulario de bootcamp</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="bc-search" placeholder="Buscar...">
        </div>
        <a id="export-bc-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="bc-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-bootcamp"></div>
      <div class="pagination">
        <button class="page-btn" id="bc-prev" disabled>Anterior</button>
        <span class="page-info" id="bc-page">1</span>
        <button class="page-btn" id="bc-next">Siguiente</button>
      </div>
    </section>

    <!-- Ebook Leads -->
    <section id="section-ebook" class="section">
      <div class="page-header">
        <div class="page-title">Ebook Leads</div>
        <div class="page-subtitle">Contactos que descargaron el ebook gratuito</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="eb-search" placeholder="Buscar...">
        </div>
        <a id="export-eb-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="eb-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-ebook"></div>
      <div class="pagination">
        <button class="page-btn" id="eb-prev" disabled>Anterior</button>
        <span class="page-info" id="eb-page">1</span>
        <button class="page-btn" id="eb-next">Siguiente</button>
      </div>
    </section>

    <!-- OpenLab -->
    <section id="section-openlab" class="section">
      <div class="page-header">
        <div class="page-title">OpenLab</div>
        <div class="page-subtitle">Solicitudes del formulario Súmate al OpenLab</div>
      </div>
      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="ol-search" placeholder="Buscar...">
        </div>
        <a id="export-ol-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="ol-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-openlab"></div>
      <div class="pagination">
        <button class="page-btn" id="ol-prev" disabled>Anterior</button>
        <span class="page-info" id="ol-page">1</span>
        <button class="page-btn" id="ol-next">Siguiente</button>
      </div>
    </section>

    <section id="section-retos" class="section">
      <div class="page-header">
        <div class="page-title">Retos</div>
        <div class="page-subtitle">Respuestas del formulario de retos (landing del Bootcamp)</div>
      </div>

      <div class="stats-grid" id="rt-stats"></div>

      <div class="chart-card" style="margin-bottom:28px">
        <div class="chart-title">Retos mas marcados</div>
        <div id="rt-ranking" style="display:flex;flex-direction:column;gap:8px;padding:4px 0"></div>
      </div>

      <div class="table-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="rt-search" placeholder="Buscar...">
        </div>
        <a id="export-rt-excel" class="btn-export" href="#">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Excel
        </a>
        <span class="table-info" id="rt-info"></span>
      </div>
      <div class="ag-wrap ag-theme-alpine-dark" id="grid-retos"></div>
      <div class="pagination">
        <button class="page-btn" id="rt-prev" disabled>Anterior</button>
        <span class="page-info" id="rt-page">1</span>
        <button class="page-btn" id="rt-next">Siguiente</button>
      </div>
    </section>

    <!-- Contenido -->
    <section id="section-contenido" class="section">
      <div class="page-header">
        <div class="page-title">Artículos &amp; eBooks</div>
        <div class="page-subtitle">Crea, edita y publica los contenidos de la web sin tocar código</div>
      </div>
      <div id="ct-notice"></div>
      <div class="content-toolbar">
        <div class="search-wrap">
          <svg class="search-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input class="search-input" type="text" id="ct-search" placeholder="Buscar por título..." aria-label="Buscar por título">
        </div>
        <select class="toolbar-select" id="ct-type-filter" aria-label="Filtrar por tipo">
          <option value="all">Todos los tipos</option>
          <option value="article">Solo artículos</option>
          <option value="ebook">Solo eBooks</option>
        </select>
        <select class="toolbar-select" id="ct-status-filter" aria-label="Filtrar por estado">
          <option value="all">Todos los estados</option>
          <option value="draft">Borradores</option>
          <option value="published">Publicados</option>
        </select>
        <button class="btn-primary" type="button" id="btn-new-article" onclick="ceOpen(0, 'article')">+ Nuevo artículo</button>
        <button class="btn-primary" type="button" id="btn-new-ebook" onclick="ceOpen(0, 'ebook')">+ Nuevo eBook</button>
        <button class="btn-edit" type="button" id="btn-tour-list" onclick="ceTourRun('list')">¿Cómo funciona?</button>
        <span class="table-info" id="ct-info" role="status" aria-live="polite"></span>
      </div>
      <div id="ct-list"></div>
    </section>

  </main>
</div>

<!-- Editor de contenido -->
<div class="ce-overlay" id="ce-overlay">
  <div class="ce-dialog" id="ce-dialog" role="dialog" aria-modal="true" aria-labelledby="ce-title">
    <div class="ce-head">
      <div>
        <h2 id="ce-title">Contenido</h2>
        <div class="ce-head-info"><span id="ce-badge"></span><span id="ce-state" class="ce-state" role="status" aria-live="polite"></span></div>
      </div>
      <div class="ce-head-tools">
        <button class="btn-close" type="button" id="ce-tour-btn" onclick="ceTourRun('editor')" aria-label="Ver el recorrido del editor" title="Ver el recorrido">?</button>
        <button class="btn-close" type="button" onclick="ceRequestClose()" aria-label="Cerrar el editor" title="Cerrar">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>
    <div class="ce-body" id="ce-body"></div>
    <div class="ce-foot" id="ce-foot"></div>
  </div>
</div>
<div class="sr-only" id="ce-live" role="status" aria-live="polite"></div>

<!-- Drawer overlay + panel -->
<div class="drawer-overlay" id="drawer-overlay" onclick="closeDrawer()"></div>
<div class="drawer" id="drawer">
  <div class="drawer-header">
    <div>
      <div class="drawer-title" id="drawer-title">Respuestas del diagnóstico</div>
      <div class="drawer-subtitle" id="drawer-subtitle"></div>
    </div>
    <button class="btn-close" onclick="closeDrawer()" title="Cerrar">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
  </div>
  <div class="drawer-body" id="drawer-body">
    <div class="drawer-loading">Cargando...</div>
  </div>
</div>

<script>
const CSRF = <?= json_encode($csrf) ?>;

// ─── Theme toggle ────────────────────────────────────────────────────────────
(function() {
  const saved = localStorage.getItem("admin_theme");
  if (saved === "light") document.documentElement.classList.add("light");
})();

function toggleTheme() {
  const isLight = document.documentElement.classList.toggle("light");
  localStorage.setItem("admin_theme", isLight ? "light" : "dark");
}

// ─── Navigation ──────────────────────────────────────────────────────────────
const gridsInited = {};

document.querySelectorAll(".nav-item").forEach(el => {
  el.addEventListener("click", () => {
    document.querySelectorAll(".nav-item").forEach(n => n.classList.remove("active"));
    document.querySelectorAll(".section").forEach(s => s.classList.remove("active"));
    el.classList.add("active");
    const sec = el.dataset.section;
    document.getElementById("section-" + sec).classList.add("active");
    if (!gridsInited[sec]) {
      gridsInited[sec] = true;
      if (sec === "diagnosticos")  initGrid("diagnosticos");
      if (sec === "reservaplaza")  initGrid("reservaplaza");
      if (sec === "leads")         initGrid("leads");
      if (sec === "newsletter")    initGrid("newsletter");
      if (sec === "bootcamp")      initGrid("bootcamp");
      if (sec === "ebook")         initGrid("ebook");
      if (sec === "openlab")       initGrid("openlab");
      if (sec === "retos")       { initGrid("retos"); loadRetosStats(); }
    }
  });
});

// ─── API ─────────────────────────────────────────────────────────────────────
async function api(params) {
  const qs = new URLSearchParams({ ...params, _csrf: CSRF });
  const r = await fetch("api.php?" + qs);
  if (!r.ok) throw new Error("API " + r.status);
  return r.json();
}

function exportUrl(table, format) {
  return `export.php?table=${table}&format=${format}&_csrf=${encodeURIComponent(CSRF)}`;
}

// ─── AG Grid factory ─────────────────────────────────────────────────────────
const gridApis = {};

function createGrid(containerId, colDefs, opts = {}) {
  const el = document.getElementById(containerId);
  agGrid.createGrid(el, {
    columnDefs: colDefs,
    rowData: [],
    defaultColDef: { sortable: true, resizable: true, filter: true, minWidth: 80, flex: 1 },
    animateRows: true,
    suppressMovableColumns: false,
    rowStyle: opts.onRowClicked ? { cursor: "pointer" } : {},
    onRowClicked: opts.onRowClicked ?? null,
    onGridReady: (e) => { gridApis[containerId] = e.api; },
  });
}

function setRows(containerId, rows) {
  gridApis[containerId]?.setGridOption("rowData", rows);
}

function setFilter(containerId, text) {
  gridApis[containerId]?.setGridOption("quickFilterText", text);
}

// ─── Generic grid loader ─────────────────────────────────────────────────────
const pageState = {};
const LIMIT = 100;

async function loadPage(key, action, extraParams = {}) {
  const page = pageState[key] ?? 0;
  const { data, total } = await api({ action, page, limit: LIMIT, ...extraParams });

  const containerId = "grid-" + key;
  setRows(containerId, data);

  const prefix = prefixMap[key];
  const searchVal = document.getElementById(prefix + "-search")?.value ?? "";
  if (searchVal) setFilter(containerId, searchVal);

  const totalPages = Math.ceil(total / LIMIT);
  document.getElementById(prefix + "-info").textContent  = `${total} registros`;
  document.getElementById(prefix + "-page").textContent  = `Página ${page + 1} / ${totalPages || 1}`;
  document.getElementById(prefix + "-prev").disabled = page === 0;
  document.getElementById(prefix + "-next").disabled = (page + 1) * LIMIT >= total;
}

// ─── Column definitions ───────────────────────────────────────────────────────
const diagCols = [
    { field: "session_id",     headerName: "ID",          maxWidth: 80 },
    { field: "created_at",     headerName: "Fecha",       minWidth: 148 },
    { field: "status",         headerName: "Estado",      maxWidth: 110 },
    { field: "locale",         headerName: "Idioma",      maxWidth: 80 },
    { field: "profile",        headerName: "Perfil",      maxWidth: 100 },
    { field: "first_name",     headerName: "Nombre",      minWidth: 110 },
    { field: "last_name",      headerName: "Apellido",    minWidth: 110 },
    { field: "email",          headerName: "Email",       minWidth: 200 },
    { field: "company",        headerName: "Empresa",     minWidth: 130 },
    { field: "role_name",      headerName: "Rol",         minWidth: 130 },
    { field: "score_over_10",  headerName: "Score",       maxWidth: 80 },
    { field: "weighted_score", headerName: "Ponderado",   maxWidth: 100 },
    { field: "score_a",        headerName: "A",           maxWidth: 60 },
    { field: "score_b",        headerName: "B",           maxWidth: 60 },
    { field: "score_c",        headerName: "C",           maxWidth: 60 },
    { field: "score_d",        headerName: "D",           maxWidth: 60 },
    { field: "top_reto_1",     headerName: "Reto 1",      minWidth: 160 },
    { field: "top_reto_2",     headerName: "Reto 2",      minWidth: 160 },
    { field: "top_reto_3",     headerName: "Reto 3",      minWidth: 160 },
    { field: "challenge_text", headerName: "Desafío",     minWidth: 200 },
    { field: "completed_at",   headerName: "Completado",  minWidth: 148 },
];

// Claves que guarda public/api/bootcamp-challenges.php -> etiqueta legible.
// Version corta de los titulos de la landing, para que quepan en la grilla.
const RETO_LABELS = {
  predictive:  "Estimar coste y huella",
  deviations:  "Ver los desvios a tiempo",
  objectives:  "Proyectos alineados con la estrategia",
  eu_taxonomy: "Cumplir la Taxonomia europea",
  dashboards:  "Datos listos para el comite",
};

// Una respuesta sin casilla de contacto marcada se guarda sin datos
// personales: la celda vacia es correcta, no un dato perdido.
const anonCell = p => (p.value === null || p.value === "") ? "(anonimo)" : p.value;

const cols = {
  diagnosticos: diagCols,
  reservaplaza: [
    { field: "id",               headerName: "ID",         maxWidth: 70 },
    { field: "name",             headerName: "Nombre",     minWidth: 160 },
    { field: "company",          headerName: "Empresa",    minWidth: 160 },
    { field: "email",            headerName: "Email",      minWidth: 220 },
    { field: "locale",           headerName: "Idioma",     maxWidth: 80 },
    { field: "privacy_accepted", headerName: "Privacidad", maxWidth: 100 },
    { field: "created_at",       headerName: "Fecha",      minWidth: 148 },
  ],
  leads: [
    { field: "first_name",     headerName: "Nombre",      minWidth: 120 },
    { field: "last_name",      headerName: "Apellido",    minWidth: 120 },
    { field: "email",          headerName: "Email",       minWidth: 210 },
    { field: "company",        headerName: "Empresa",     minWidth: 140 },
    { field: "role_name",      headerName: "Rol",         minWidth: 140 },
    { field: "locale",         headerName: "Idioma",      maxWidth: 80 },
    { field: "status",         headerName: "Estado",      maxWidth: 110 },
    { field: "score_over_10",  headerName: "Score",       maxWidth: 80 },
    { field: "top_reto_1",     headerName: "Reto 1",      minWidth: 170 },
    { field: "top_reto_2",     headerName: "Reto 2",      minWidth: 170 },
    { field: "top_reto_3",     headerName: "Reto 3",      minWidth: 170 },
    { field: "challenge_text", headerName: "Desafío",     minWidth: 200 },
    { field: "created_at",     headerName: "Fecha",       minWidth: 148 },
    { field: "session_id",     headerName: "Sesión",      minWidth: 220 },
  ],
  newsletter: [
    { field: "id",               headerName: "ID",          maxWidth: 70 },
    { field: "email",            headerName: "Email",       minWidth: 240 },
    { field: "name",             headerName: "Nombre",      minWidth: 150 },
    { field: "locale",           headerName: "Idioma",      maxWidth: 80 },
    { field: "source",           headerName: "Fuente",      minWidth: 140 },
    { field: "privacy_accepted", headerName: "Privacidad",  maxWidth: 100 },
    { field: "created_at",       headerName: "Fecha",       minWidth: 148 },
    { field: "ip_hash",          headerName: "IP hash",     minWidth: 200 },
  ],
  bootcamp: [
    { field: "id",             headerName: "ID",          maxWidth: 70 },
    { field: "name",           headerName: "Nombre",      minWidth: 180 },
    { field: "email",          headerName: "Email",       minWidth: 210 },
    { field: "role_name",      headerName: "Rol",         minWidth: 150 },
    { field: "company",        headerName: "Empresa",     minWidth: 150 },
    { field: "locale",         headerName: "Idioma",      maxWidth: 80 },
    { field: "lunch",          headerName: "Almuerzo",    maxWidth: 110,
      valueFormatter: p => p.value === "yes" ? "Si" : p.value === "no" ? "No" : "" },
    { field: "company_type",   headerName: "Empresa APCE", minWidth: 130,
      valueFormatter: p => p.value === "member" ? "Asociada" : p.value === "non_member" ? "No asociada" : "" },
    { field: "created_at",     headerName: "Fecha",       minWidth: 148 },
  ],
  retos: [
    { field: "id",              headerName: "ID",         maxWidth: 70 },
    { field: "full_name",       headerName: "Nombre",     minWidth: 180, valueFormatter: anonCell },
    { field: "email",           headerName: "Email",      minWidth: 210, valueFormatter: anonCell },
    { field: "company",         headerName: "Empresa",    minWidth: 160, valueFormatter: anonCell },
    { field: "challenges",      headerName: "Retos",      minWidth: 300,
      valueFormatter: p => (p.value || "").split(",").filter(Boolean).map(k => RETO_LABELS[k] || k).join(" · ") },
    { field: "challenge_other", headerName: "Otro reto",  minWidth: 200 },
    { field: "wants_contact",   headerName: "Contactar",  maxWidth: 110,
      valueFormatter: p => Number(p.value) === 1 ? "Si" : "No" },
    { field: "locale",          headerName: "Idioma",     maxWidth: 80 },
    { field: "created_at",      headerName: "Fecha",      minWidth: 148 },
  ],
  ebook: [
    { field: "id",               headerName: "ID",         maxWidth: 70 },
    { field: "email",            headerName: "Email",      minWidth: 240 },
    { field: "source_article",   headerName: "Fuente",     minWidth: 160 },
    { field: "locale",           headerName: "Idioma",     maxWidth: 80 },
    { field: "consent_accepted", headerName: "Consentido", maxWidth: 110 },
    { field: "created_at",       headerName: "Fecha",      minWidth: 148 },
    { field: "updated_at",       headerName: "Actualizado",minWidth: 148 },
  ],
  openlab: [
    { field: "id",         headerName: "ID",           maxWidth: 70 },
    { field: "name",       headerName: "Nombre",       minWidth: 180 },
    { field: "email",      headerName: "Email",        minWidth: 220 },
    { field: "org",        headerName: "Organización", minWidth: 180 },
    { field: "priority",   headerName: "Prioridad",    minWidth: 130 },
    { field: "newsletter", headerName: "Newsletter",   maxWidth: 100 },
    { field: "locale",     headerName: "Idioma",       maxWidth: 80 },
    { field: "message",    headerName: "Mensaje",      minWidth: 260 },
    { field: "created_at", headerName: "Fecha",        minWidth: 148 },
  ],
};

// Una respuesta puede marcar varios retos, asi que los porcentajes del ranking
// se calculan sobre respuestas y suman mas de 100: es lo que se quiere leer.
async function loadRetosStats() {
  const grid = document.getElementById("rt-stats");
  const rank = document.getElementById("rt-ranking");
  try {
    const res  = await api({ action: "retos_stats" });
    const d    = res.data;
    const resp = d.totals.responses;

    const cards = [
      ["Respuestas",    resp,                   "formularios enviados"],
      ["Retos marcados", d.totals.marks,        "suma de casillas"],
      ["Quieren contacto", d.totals.with_contact,
        resp ? Math.round(d.totals.with_contact / resp * 100) + "% del total" : ""],
      ["Anonimas",      d.totals.anonymous,     "sin datos de contacto"],
      ["Con otro reto", d.totals.with_other,    "texto libre"],
    ];
    grid.innerHTML = cards.map(([label, value, sub]) => `<div class="stat-card">
      <div class="stat-label">${label}</div>
      <div class="stat-value">${value}</div>
      <div class="stat-sub">${sub}</div>
    </div>`).join("");

    const max = Math.max(...d.ranking.map(r => r.count), 1);
    rank.innerHTML = d.ranking.map(r => `
      <div class="funnel-row">
        <div class="funnel-label">${RETO_LABELS[r.key] || r.key}</div>
        <div class="funnel-track"><div class="funnel-fill" style="width:${Math.round(r.count / max * 100)}%"></div></div>
        <div class="funnel-val">${r.count}</div>
        <div class="funnel-pct">${resp ? Math.round(r.count / resp * 100) + "%" : ""}</div>
      </div>`).join("");
  } catch (e) {
    grid.innerHTML = "";
    rank.innerHTML = '<div class="stat-sub">No se han podido cargar las estadisticas.</div>';
  }
}

const actionMap = {
  diagnosticos: "table_diagnostics",
  reservaplaza: "table_reservaplaza",
  leads:        "table_leads",
  newsletter:   "table_newsletter",
  bootcamp:     "table_bootcamp",
  ebook:        "table_ebook_leads",
  openlab:      "table_openlab",
  retos:        "table_retos",
};

const exportTableMap = {
  diagnosticos: "diagnostics",
  reservaplaza: "reservaplaza",
  leads:        "leads",
  newsletter:   "newsletter",
  bootcamp:     "bootcamp",
  ebook:        "ebook_leads",
  openlab:      "openlab",
  retos:        "retos",
};

const prefixMap = { diagnosticos: "diag", reservaplaza: "rp", leads: "ld", newsletter: "nl", bootcamp: "bc", ebook: "eb", openlab: "ol", retos: "rt" };

function initGrid(key) {
  const rowClickable = key === "diagnosticos" || key === "leads";
  const gridOpts = rowClickable ? { onRowClicked: (e) => openDrawer(e.data) } : {};
  createGrid("grid-" + key, cols[key], gridOpts);
  pageState[key] = 0;

  const prefix = prefixMap[key];
  const action = actionMap[key];

  const load = (extraParams = {}) => loadPage(key, action, extraParams);

  const hasStatusFilter = key === "diagnosticos";
  const statusSelectId = prefix + "-status";

  // Initial load
  if (hasStatusFilter) {
    load({ status: document.getElementById(statusSelectId).value });
    document.getElementById(statusSelectId).addEventListener("change", () => {
      pageState[key] = 0;
      load({ status: document.getElementById(statusSelectId).value });
    });
  } else {
    load();
  }

  // Pagination
  document.getElementById(prefix + "-prev").addEventListener("click", () => {
    pageState[key]--;
    hasStatusFilter ? load({ status: document.getElementById(statusSelectId).value }) : load();
  });
  document.getElementById(prefix + "-next").addEventListener("click", () => {
    pageState[key]++;
    hasStatusFilter ? load({ status: document.getElementById(statusSelectId).value }) : load();
  });

  // Search
  document.getElementById(prefix + "-search").addEventListener("input", (e) => {
    setFilter("grid-" + key, e.target.value);
  });

  // Export links — single Excel button per section
  const excelTable = key === "diagnosticos" ? "diagnostics_full" : exportTableMap[key];
  const excelId    = key === "diagnosticos" ? "export-diag-full-excel" : "export-" + prefix + "-excel";
  document.getElementById(excelId).href = exportUrl(excelTable, "excel");
}

// ─── Dashboard ───────────────────────────────────────────────────────────────
const CHART_COLOR   = "#22C55E";
const CHART_DIM     = "rgba(34,197,94,.15)";
const PALETTE       = ["#22C55E","#166534","#4ADE80","#15803D","#86EFAC","#14532D"];
const CHART_OPTS = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { labels: { color: "#71717A", font: { size: 11, family: "Inter" }, boxWidth: 10 } } },
  scales: {
    x: { ticks: { color: "#71717A", font: { size: 11 } }, grid: { color: "#1C1C1F" } },
    y: { ticks: { color: "#71717A", font: { size: 11 } }, grid: { color: "#1C1C1F" } },
  },
};
const NO_SCALES = { responsive: true, maintainAspectRatio: false,
  plugins: { legend: { labels: { color: "#71717A", font: { size: 11, family: "Inter" }, boxWidth: 10 } } } };

let charts = {};

// ─── Auto-refresh (30s) ───────────────────────────────────────────────────────
const REFRESH_SECS = 3600;
let countdown = REFRESH_SECS;
loadDashboard();

setInterval(() => {
  countdown--;
  const el = document.getElementById("refresh-timer");
  if (el) {
    const m = Math.floor(countdown / 60);
    const s = countdown % 60;
    el.textContent = `Actualizando en ${m}:${String(s).padStart(2, "0")}`;
  }
  if (countdown <= 0) {
    countdown = REFRESH_SECS;
    loadDashboard();
    const activeSection = document.querySelector(".section.active")?.id?.replace("section-", "");
    if (activeSection && activeSection !== "dashboard" && gridsInited[activeSection]) {
      const key = activeSection;
      const pfx = prefixMap[key];
      const hasStatus = key === "diagnosticos" || key === "reservaplaza";
      if (hasStatus) {
        loadPage(key, actionMap[key], { status: document.getElementById(pfx + "-status").value });
      } else {
        loadPage(key, actionMap[key]);
      }
    }
  }
}, 1000);

// ─── Dashboard stats labels ───────────────────────────────────────────────────
const _statsLabels = {
  total_diagnostics:      ["Diagnósticos totales",  "sesiones iniciadas"],
  completed_diagnostics:  ["Completados",            "con resultado"],
  total_leads:            ["Leads diagnóstico",      "contactos captados"],
  newsletter_subscribers: ["Newsletter",             "suscriptores"],
  bootcamp_leads:         ["Bootcamp",               "leads registrados"],
  avg_score:              ["Score promedio",          "sobre 10"],
  ebook_leads:            ["Ebook Leads",            "descargas registradas"],
  openlab_contacts:       ["OpenLab",                "solicitudes recibidas"],
};

// ─── Questions bank (mirrors src/lib/diagnostic/data.ts QS) ──────────────────
const QS = [
  { dim: "A", text: "En la fase de anteproyecto o viabilidad, ¿qué información económica y ambiental maneja el equipo técnico?",
    opts: ["Principalmente el coste de construcción. El impacto ambiental, si se calcula, llega después y por separado.",
           "Tenemos ratios de coste por tipología y algún indicador de carbono, pero no los cruzamos en el mismo modelo.",
           "Usamos herramientas de presupuesto y de huella de carbono, pero cada una vive en su propio sistema.",
           "Trabajamos con un modelo que genera simultáneamente ratios económicas y ambientales desde el primer boceto."],
    scores: [100, 70, 30, 0] },
  { dim: "A", text: "Cuando hay que justificar el presupuesto de un proyecto ante dirección o ante un cliente, ¿qué argumento respalda las cifras?",
    opts: ["La experiencia del técnico que lo elabora. Si él lo dice, se asume que es razonable.",
           "Comparamos con proyectos anteriores, pero la búsqueda es manual y los datos no siempre son comparables.",
           "Tenemos una base de ratios de proyectos anteriores, aunque no está conectada al modelo actual del proyecto.",
           "El presupuesto se contrasta automáticamente con históricos de la misma tipología, fase y escala."],
    scores: [100, 70, 30, 0] },
  { dim: "A", text: "Piensa en el último proyecto donde hubo un sobrecoste relevante. ¿En qué momento se supo?",
    opts: ["Cuando ya estaba ejecutado o muy avanzado. La desviación se gestionó cuando no había mucho margen.",
           "Relativamente tarde; alguien del equipo lo detectó revisando las certificaciones o el cierre mensual.",
           "Con cierta antelación gracias al seguimiento del director de proyecto, aunque el proceso es manual.",
           "Se detectó en fase de diseño gracias a un sistema de alertas antes de que afectara a la ejecución."],
    scores: [100, 70, 30, 0] },
  { dim: "A", text: "¿Qué ocurre cuando un financiador o socio inversor pregunta por el cumplimiento de la Taxonomía Europea del proyecto?",
    opts: ["Es un tema pendiente. Sabemos que viene pero aún no tenemos un proceso para gestionarlo.",
           "Lo gestiona un técnico o consultor externo recopilando datos manualmente del proyecto. Lleva tiempo.",
           "Tenemos alguna herramienta o proceso, pero los indicadores no salen directamente del modelo del proyecto.",
           "Los indicadores DNSH y ratios financieras exigidas se generan desde el propio modelo del proyecto."],
    scores: [100, 70, 30, 0] },
  { dim: "B", text: "Imagina que mañana tu técnico con más años en la empresa decide irse. ¿Qué se va con él?",
    opts: ["Se va gran parte del criterio técnico real. Hay documentos, pero no capturan el razonamiento detrás.",
           "Se va más de lo que quisiéramos. Hay carpetas y correos, pero reconstruir su lógica lleva semanas.",
           "Tenemos algo documentado, pero la base no está estructurada de forma que sea fácilmente reutilizable.",
           "El conocimiento está en el modelo de la organización. Su marcha sería una pérdida, no una descapitalización."],
    scores: [100, 70, 30, 0] },
  { dim: "B", text: "Cuando llega un pliego de licitación de 300 páginas, ¿cuánto tarda el equipo en tener una lectura técnica útil?",
    opts: ["Días. Cada técnico lee lo que le toca y se pone en común. Hay riesgo de que algo se escape.",
           "Tenemos un esquema de análisis propio que ayuda, pero sigue siendo un proceso manual intensivo.",
           "Usamos alguna herramienta de IA para extraer puntos clave, aunque no está integrada con nuestros proyectos.",
           "Un asistente procesa el pliego en minutos, extrae los requisitos clave y los cruza con proyectos similares."],
    scores: [100, 70, 30, 0] },
  { dim: "B", text: "Al arrancar el estudio económico de un proyecto nuevo, ¿cómo influyen los proyectos ya entregados?",
    opts: ["Poco o nada de forma sistemática. Cada proyecto nuevo arranca sin aprender formalmente del anterior.",
           "Alguien del equipo recuerda proyectos similares y ajusta a ojo. Depende de quién haga el estudio.",
           "Tenemos una base de datos de costes reales, pero consultarla y aplicarla al nuevo proyecto es manual.",
           "Los costes reales de proyectos cerrados actualizan automáticamente las bases de referencia para los siguientes."],
    scores: [100, 70, 30, 0] },
  { dim: "C", text: "A mitad de un proyecto complejo, ¿cuántas 'versiones del proyecto' coexisten entre los distintos agentes?",
    opts: ["Varias, con diferencias que se descubren tarde. Los conflictos de versiones son una fuente habitual de retrabajo.",
           "Intentamos mantener una referencia común, pero la coordinación es por correo y reuniones; hay desfases.",
           "Compartimos un repositorio (BIM o similar), pero los cambios no siempre se trazan ni se comunican bien.",
           "Todos trabajan sobre el mismo modelo con trazabilidad de cambios. Los conflictos de versión no existen."],
    scores: [100, 70, 30, 0] },
  { dim: "C", text: "Si asignas a un equipo distinto un proyecto del mismo tipo que ya has entregado bien, ¿qué nivel de resultado esperas?",
    opts: ["Honestamente, el resultado varía bastante. Hay equipos que funcionan mejor que otros con el mismo tipo de proyecto.",
           "Hay procedimientos escritos, pero en la práctica cada equipo los adapta. El resultado es desigual.",
           "Los procesos están bastante definidos, aunque su seguimiento y actualización requieren esfuerzo manual.",
           "El resultado debería ser equivalente. Trabajamos con procedimientos estándar que el equipo aplica sin ambigüedad."],
    scores: [100, 70, 30, 0] },
  { dim: "C", text: "Si dentro de dos años alguien cuestiona judicialmente una decisión técnica tomada hoy, ¿qué prueba existe de quién la tomó, con qué información y por qué?",
    opts: ["Correos y actas dispersas. Reconstruir la trazabilidad completa llevaría días y probablemente quedaría incompleta.",
           "Hay documentación, pero no está centralizada ni organizada para ser fácilmente auditable.",
           "Tenemos un sistema de registro de decisiones, aunque no está completamente integrado con el modelo del proyecto.",
           "Existe un historial estructurado e inalterable con la decisión, el responsable, la fecha y el contexto técnico."],
    scores: [100, 70, 30, 0] },
  { dim: "D", text: "Si esta tarde dirección te pregunta cuál es el riesgo financiero real de la cartera de proyectos en curso, ¿en cuánto tiempo tienes una respuesta fiable?",
    opts: ["Días. Necesitaría pedir datos a cada equipo, consolidar en Excel y revisar que no hay errores.",
           "Algunas horas. Tengo dashboards parciales pero necesito completar huecos manualmente.",
           "Tengo visibilidad por proyecto, pero la vista consolidada de cartera requiere trabajo adicional.",
           "Menos de una hora. El cuadro de mando muestra el estado en tiempo real sin trabajo adicional."],
    scores: [100, 70, 30, 0] },
  { dim: "D", text: "Cuando se toma una decisión técnica relevante en obra (cambio de material, modificación de sistema, ajuste de coste), ¿cómo llega ese impacto a la dirección financiera?",
    opts: ["No llega de forma automática. El director de obra lo comunica cuando puede, o lo descubren en la siguiente reunión.",
           "Hay un proceso de comunicación, pero tarda días. El análisis de impacto financiero es manual.",
           "Usamos herramientas de gestión que lo registran, aunque la conexión con el modelo financiero requiere trabajo manual.",
           "El cambio técnico actualiza el modelo financiero al instante. La dirección lo ve en su cuadro de mando."],
    scores: [100, 70, 30, 0] },
];

const DIM_NAMES = {
  A: "Decidir con datos",
  B: "Conocimiento del equipo",
  C: "Decisiones coordinadas",
  D: "Visión en tiempo real",
};

// ─── Drawer logic ─────────────────────────────────────────────────────────────
function openDrawer(rowData) {
  const sid = rowData.session_id;
  if (!sid) return;

  const drawer  = document.getElementById("drawer");
  const overlay = document.getElementById("drawer-overlay");
  const body    = document.getElementById("drawer-body");
  const title   = document.getElementById("drawer-title");
  const sub     = document.getElementById("drawer-subtitle");

  const name = [rowData.first_name, rowData.last_name].filter(Boolean).join(" ") || "—";
  title.textContent = name;
  sub.textContent   = rowData.email || sid;

  body.innerHTML = '<div class="drawer-loading">Cargando respuestas...</div>';
  drawer.classList.add("open");
  overlay.classList.add("open");
  document.body.style.overflow = "hidden";

  api({ action: "session_answers", session_id: sid })
    .then(res => renderDrawer(body, rowData, res.data || []))
    .catch(() => { body.innerHTML = '<div class="drawer-loading">Error al cargar respuestas.</div>'; });
}

function closeDrawer() {
  document.getElementById("drawer").classList.remove("open");
  document.getElementById("drawer-overlay").classList.remove("open");
  document.body.style.overflow = "";
}

document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeDrawer(); });

function renderDrawer(body, row, answers) {
  // Index answers by question_index
  const byQ = {};
  answers.forEach(a => { byQ[a.question_index] = a; });

  // Meta section
  const scoreColor = (s) => {
    const v = parseFloat(s) || 0;
    if (v <= 3) return "#22C55E";
    if (v <= 5) return "#84CC16";
    if (v <= 7) return "#EAB308";
    return "#EF4444";
  };

  const dimScores = { A: row.score_a, B: row.score_b, C: row.score_c, D: row.score_d };
  // score_a/b/c/d are 0-100 (higher = less mature), invert for bar fill
  const dimBarPct = (v) => {
    const n = parseFloat(v) || 0;
    return Math.round((100 - n));
  };
  const dimBarColor = (v) => {
    const n = parseFloat(v) || 0;
    if (n <= 25)  return "#22C55E";
    if (n <= 50)  return "#84CC16";
    if (n <= 75)  return "#EAB308";
    return "#EF4444";
  };

  let html = `<div class="drawer-meta">`;
  if (row.company)     html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Empresa</div><div class="drawer-meta-value">${esc(row.company)}</div></div>`;
  if (row.role_name)   html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Rol</div><div class="drawer-meta-value">${esc(row.role_name)}</div></div>`;
  if (row.profile)     html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Perfil</div><div class="drawer-meta-value">${esc(row.profile)}</div></div>`;
  if (row.locale)      html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Idioma</div><div class="drawer-meta-value">${esc(row.locale)}</div></div>`;
  if (row.score_over_10 != null) html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Score</div><div class="drawer-meta-value" style="color:${scoreColor(row.score_over_10)}">${row.score_over_10} / 10</div></div>`;
  if (row.status)      html += `<div class="drawer-meta-item"><div class="drawer-meta-label">Estado</div><div class="drawer-meta-value">${esc(row.status)}</div></div>`;
  html += `</div>`;

  // Dimension bars
  if (row.score_a != null) {
    html += `<div class="drawer-score-bar">
      <div class="drawer-score-title">Madurez por dimensión <small style="text-transform:none;letter-spacing:0;font-weight:400">(verde = más maduro)</small></div>
      <div class="dim-bars">`;
    Object.entries(DIM_NAMES).forEach(([k, label]) => {
      const val = parseFloat(dimScores[k]) || 0;
      const pct = dimBarPct(val);
      const col = dimBarColor(val);
      html += `<div class="dim-row">
        <div class="dim-label">${label}</div>
        <div class="dim-track"><div class="dim-fill" style="width:${pct}%;background:${col}"></div></div>
        <div class="dim-val">${Math.round(100 - val)}%</div>
      </div>`;
    });
    html += `</div></div>`;
  }

  // Questions
  html += `<div class="q-section-title">Respuestas al diagnóstico</div><div class="questions-list">`;

  if (answers.length === 0) {
    html += `<div class="drawer-loading" style="padding:24px 0">Sin respuestas registradas para esta sesión.</div>`;
  } else {
    QS.forEach((q, i) => {
      const ans = byQ[i];
      html += `<div class="q-card">
        <div class="q-header">
          <span class="q-num">P${i + 1}</span>
          <span class="q-dim q-dim-${q.dim}">${q.dim} · ${DIM_NAMES[q.dim]}</span>
          <span class="q-text">${esc(q.text)}</span>
        </div>
        <div class="q-opts">`;
      q.opts.forEach((opt, oi) => {
        const score = q.scores[oi];
        const isSelected = ans && parseInt(ans.option_index) === oi;
        const selClass = isSelected ? `sel-${score}` : "";
        html += `<div class="q-opt ${selClass}">
          <div class="q-opt-marker"></div>
          <span>${esc(opt)}</span>
        </div>`;
      });
      html += `</div></div>`;
    });
  }

  html += `</div>`;
  body.innerHTML = html;
}

function esc(s) {
  return String(s ?? "").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;");
}

async function loadDashboard() {
  // Run all requests in parallel
  const [
    statsRes, convRes, dimsRes, dropRes, profileScoreRes,
    retosRes, ebookSrcRes, leadsTimeRes,
    profilesRes, scoresRes, localesRes
  ] = await Promise.allSettled([
    api({ action: "stats" }),
    api({ action: "chart_conversion" }),
    api({ action: "chart_dim_scores" }),
    api({ action: "chart_question_dropout" }),
    api({ action: "chart_score_by_profile" }),
    api({ action: "chart_top_retos" }),
    api({ action: "chart_ebook_sources" }),
    api({ action: "chart_leads_over_time" }),
    api({ action: "chart_profiles" }),
    api({ action: "chart_scores" }),
    api({ action: "chart_locales" }),
  ]);

  // ── KPI cards ────────────────────────────────────────────────────────────────
  if (statsRes.status === "fulfilled") {
    const data = statsRes.value.data;
    const grid = document.getElementById("stats-grid");
    grid.innerHTML = "";
    Object.entries(data).forEach(([k, v]) => {
      const [label, sub] = _statsLabels[k] || [k, ""];
      grid.innerHTML += `<div class="stat-card">
        <div class="stat-label">${label}</div>
        <div class="stat-value">${v}</div>
        <div class="stat-sub">${sub}</div>
      </div>`;
    });
  }

  // ── Funnel horizontal ──────────────────────────────────────────────────────
  if (convRes.status === "fulfilled") {
    const data = convRes.value.data;
    const maxVal = Math.max(...data.map(r => r.value), 1);
    const container = document.getElementById("funnel-bars");
    container.innerHTML = data.map(r => `
      <div class="funnel-row">
        <div class="funnel-label">${r.label}</div>
        <div class="funnel-track"><div class="funnel-fill" style="width:${Math.round(r.value/maxVal*100)}%"></div></div>
        <div class="funnel-val">${r.value}</div>
        <div class="funnel-pct">${r.pct !== null ? r.pct + "%" : ""}</div>
      </div>`).join("");
  }

  // ── Actividad últimos 60 días ───────────────────────────────────────────────
  if (leadsTimeRes.status === "fulfilled") {
    const data = leadsTimeRes.value.data;
    if (charts.leadsTime) charts.leadsTime.destroy();
    charts.leadsTime = new Chart(document.getElementById("chart-leads-time"), {
      type: "line",
      data: {
        labels: data.map(r => r.day.slice(5)),
        datasets: [
          { label: "Diagnósticos", data: data.map(r => r.diagnosticos),
            borderColor: "#22C55E", backgroundColor: "rgba(34,197,94,.1)",
            fill: true, tension: .4, pointRadius: 0, borderWidth: 1.5 },
          { label: "Newsletter",   data: data.map(r => r.newsletter),
            borderColor: "#818CF8", backgroundColor: "rgba(129,140,248,.08)",
            fill: true, tension: .4, pointRadius: 0, borderWidth: 1.5 },
          { label: "Ebook",        data: data.map(r => r.ebook),
            borderColor: "#FB923C", backgroundColor: "rgba(251,146,60,.08)",
            fill: true, tension: .4, pointRadius: 0, borderWidth: 1.5 },
        ],
      },
      options: { ...CHART_OPTS, scales: {
        x: { ticks: { color: "#71717A", font: { size: 10 }, maxTicksLimit: 12 }, grid: { color: "#1C1C1F" } },
        y: { ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" }, beginAtZero: true },
      }},
    });
  }

  // ── Dimensiones promedio ────────────────────────────────────────────────────
  if (dimsRes.status === "fulfilled") {
    const data = dimsRes.value.data;
    if (charts.dims) charts.dims.destroy();
    charts.dims = new Chart(document.getElementById("chart-dims"), {
      type: "bar",
      data: {
        labels: data.map(r => r.dim),
        datasets: [{ data: data.map(r => r.avg), backgroundColor: ["#22C55E","#4ADE80","#86EFAC","#166534"], borderRadius: 4 }],
      },
      options: { ...CHART_OPTS,
        indexAxis: "y",
        plugins: { ...CHART_OPTS.plugins, legend: { display: false } },
        scales: {
          x: { min: 0, max: 100, ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" } },
          y: { ticks: { color: "#A1A1AA", font: { size: 10 } }, grid: { display: false } },
        },
      },
    });
  }

  // ── Score por perfil ────────────────────────────────────────────────────────
  if (profileScoreRes.status === "fulfilled") {
    const data = profileScoreRes.value.data;
    if (charts.scoreProfile) charts.scoreProfile.destroy();
    charts.scoreProfile = new Chart(document.getElementById("chart-score-profile"), {
      type: "bar",
      data: {
        labels: data.map(r => r.profile),
        datasets: [{ label: "Score /10", data: data.map(r => r.avg_score),
          backgroundColor: PALETTE, borderRadius: 4 }],
      },
      options: { ...CHART_OPTS,
        plugins: { ...CHART_OPTS.plugins, legend: { display: false } },
        scales: {
          x: { ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" } },
          y: { min: 0, max: 10, ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" } },
        },
      },
    });
  }

  // ── Abandono por pregunta ───────────────────────────────────────────────────
  if (dropRes.status === "fulfilled") {
    const data = dropRes.value.data;
    if (charts.dropout) charts.dropout.destroy();
    charts.dropout = new Chart(document.getElementById("chart-dropout"), {
      type: "bar",
      data: {
        labels: data.map(r => r.question),
        datasets: [{ label: "Respondidas", data: data.map(r => r.answered),
          backgroundColor: data.map(r => {
            const p = r.pct;
            if (p >= 80) return "#22C55E";
            if (p >= 50) return "#EAB308";
            return "#EF4444";
          }),
          borderRadius: 3 }],
      },
      options: { ...CHART_OPTS,
        plugins: { ...CHART_OPTS.plugins, legend: { display: false },
          tooltip: { callbacks: { label: ctx => `${ctx.raw} sesiones (${data[ctx.dataIndex].pct}%)` } } },
        scales: {
          x: { ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" } },
          y: { ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" }, beginAtZero: true },
        },
      },
    });
  }

  // ── Distribución de scores ──────────────────────────────────────────────────
  if (scoresRes.status === "fulfilled") {
    const data = scoresRes.value.data;
    if (charts.scores) charts.scores.destroy();
    charts.scores = new Chart(document.getElementById("chart-scores"), {
      type: "bar",
      data: {
        labels: data.map(r => r.bucket),
        datasets: [{ label: "Sesiones", data: data.map(r => r.total), backgroundColor: PALETTE, borderRadius: 4 }],
      },
      options: { ...CHART_OPTS, plugins: { ...CHART_OPTS.plugins, legend: { display: false } } },
    });
  }

  // ── Perfiles ────────────────────────────────────────────────────────────────
  if (profilesRes.status === "fulfilled") {
    const data = profilesRes.value.data;
    if (charts.profiles) charts.profiles.destroy();
    charts.profiles = new Chart(document.getElementById("chart-profiles"), {
      type: "doughnut",
      data: {
        labels: data.map(r => r.profile || "Sin perfil"),
        datasets: [{ data: data.map(r => r.total), backgroundColor: PALETTE, borderWidth: 0 }],
      },
      options: { ...NO_SCALES, cutout: "62%" },
    });
  }

  // ── Top retos ───────────────────────────────────────────────────────────────
  if (retosRes.status === "fulfilled") {
    const data = retosRes.value.data;
    if (charts.retos) charts.retos.destroy();
    charts.retos = new Chart(document.getElementById("chart-retos"), {
      type: "bar",
      data: {
        labels: data.map(r => r.reto),
        datasets: [{ data: data.map(r => r.total), backgroundColor: PALETTE, borderRadius: 4 }],
      },
      options: { ...CHART_OPTS,
        indexAxis: "y",
        plugins: { ...CHART_OPTS.plugins, legend: { display: false } },
        scales: {
          x: { ticks: { color: "#71717A", font: { size: 10 } }, grid: { color: "#1C1C1F" }, beginAtZero: true },
          y: { ticks: { color: "#A1A1AA", font: { size: 10 } }, grid: { display: false } },
        },
      },
    });
  }

  // ── Fuentes ebook ───────────────────────────────────────────────────────────
  if (ebookSrcRes.status === "fulfilled") {
    const data = ebookSrcRes.value.data;
    if (charts.ebookSrc) charts.ebookSrc.destroy();
    charts.ebookSrc = new Chart(document.getElementById("chart-ebook-src"), {
      type: "doughnut",
      data: {
        labels: data.map(r => r.source_article),
        datasets: [{ data: data.map(r => r.total), backgroundColor: PALETTE, borderWidth: 0 }],
      },
      options: { ...NO_SCALES, cutout: "55%" },
    });
  }

  // ── Idiomas ─────────────────────────────────────────────────────────────────
  if (localesRes.status === "fulfilled") {
    const data = localesRes.value.data;
    if (charts.locales) charts.locales.destroy();
    charts.locales = new Chart(document.getElementById("chart-locales"), {
      type: "pie",
      data: {
        labels: data.map(r => r.locale || "—"),
        datasets: [{ data: data.map(r => r.total), backgroundColor: PALETTE, borderWidth: 0 }],
      },
      options: { ...NO_SCALES },
    });
  }
}

// ─── Navigation: wire up "contenido" section ─────────────────────────────────
document.querySelectorAll(".nav-item").forEach(el => {
  el.addEventListener("click", () => {
    const sec = el.dataset.section;
    // The generic handler above marks the section as initialised first, so the list is
    // loaded here on every visit (also keeps it fresh after edits elsewhere).
    if (sec === "contenido") loadContentList();
  });
});

// ─── Recorridos guiados (Driver.js) ──────────────────────────────────────────
// Each one starts by itself the first time and is remembered once finished or
// closed; the buttons «¿Cómo funciona?» and «?» repeat it. Without the library
// (CDN blocked) the panel works the same, just without tours.
const CE_TOURS = {
  list: { key: "ce-tour-list-v1", steps: () => [
    { element: "#ct-list .ce-row .ce-meta", title: "Qué muestra la lista", text: "Cada fila indica si el contenido es un artículo o un eBook, si está publicado o es un borrador, y en qué idiomas está completo (ES, EN, CA)." },
    { element: ".content-toolbar .search-wrap", title: "Buscar y filtrar", text: "Escribe parte del título para encontrar un contenido. Con los filtros de al lado ves solo artículos o eBooks, borradores o publicados." },
    { element: "#btn-new-article", title: "Nuevo artículo", text: "Crea un artículo desde cero. Se guarda como borrador hasta que lo publiques." },
    { element: "#btn-new-ebook", title: "Nuevo eBook", text: "Crea la página de descarga de un eBook, con su PDF." },
    { element: "#ct-list .ce-row .ce-actions", title: "Acciones de cada fila", text: "Editar abre el editor. Vista previa muestra cómo quedará en la web. Publicar o Despublicar cambia lo que ven los visitantes. Eliminar borra el contenido en todos los idiomas." },
  ] },
  editor: { key: "ce-tour-editor-v1", steps: () => [
    { element: "#ce-card-general", title: "Datos generales", text: "El tipo, la dirección en la web, la fecha y las categorías. La dirección se rellena sola a partir del título." },
    { element: "#ce-card-cover", title: "Portada", text: "La imagen principal. También se usa al compartir el contenido en redes." },
    { element: "#ce-tabs", title: "Idiomas", text: "Escribe el texto en cada pestaña. Una pestaña con ✓ está completa y se verá en la web en ese idioma." },
    { element: "#ce-add", title: "Bloques de contenido", text: "Con «+ Añadir bloque» sumas párrafos, títulos, imágenes y más. Para cambiar el orden arrastra el asa de cada bloque, o usa las flechas ↑ y ↓." },
    { element: "#ce-foot [data-act=preview]", title: "Vista previa", text: "Mira cómo quedará en la web antes de publicar." },
    { element: "#ce-foot [data-act=save]", title: "Guardar", text: "Guarda tus cambios sin publicarlos. El resultado aparece aquí mismo, junto a los botones." },
    { element: "#ce-foot [data-act=publish]", title: "Publicar", text: "Hace que el contenido se vea en la web, en los idiomas completos." },
    { element: "#ce-foot [data-act=history]", title: "Historial", text: "Cada guardado conserva la versión anterior. Desde aquí puedes volver a una de ellas." },
  ] },
};
function ceTourSeen(key) { try { return localStorage.getItem(key) === "1"; } catch { return false; } }
function ceTourMark(key) { try { localStorage.setItem(key, "1"); } catch { /* sin almacenamiento: el recorrido volverá a salir */ } }
let ceTourActive = null;
function ceTourRun(name) {
  const make = window.driver && window.driver.js && window.driver.js.driver;
  const tour = CE_TOURS[name];
  if (!make || !tour || ceTourActive) return;
  const steps = tour.steps().filter(s => document.querySelector(s.element))
    .map(s => ({ element: s.element, popover: { title: s.title, description: s.text } }));
  if (!steps.length) return;
  ceTourActive = make({ showProgress: true, progressText: "{{current}} de {{total}}", prevBtnText: "Anterior", nextBtnText: "Siguiente", doneBtnText: "Entendido",
    steps, onDestroyed: () => { ceTourActive = null; ceTourMark(tour.key); } });
  ceTourActive.drive();
}
// Starts the tour by itself, once, when the thing it explains is on screen.
function ceTourAuto(name, stillThere) {
  if (ceTourSeen(CE_TOURS[name].key)) return;
  setTimeout(() => { if (stillThere()) ceTourRun(name); }, 400);
}

// ─── Artículos y eBooks: utilidades ──────────────────────────────────────────
const CE_LOCALES = ["es", "en", "ca"];
const CE_LOCALE_NAMES = { es: "Español", en: "Inglés", ca: "Catalán" };
const CE_CATEGORIES = [["datos", "Datos"], ["sostenibilidad", "Sostenibilidad"], ["tecnologia", "Tecnología"], ["estrategia", "Estrategia"]];
const CE_MAX_IMAGE_BYTES = 8 * 1048576;
const CE_MAX_PDF_BYTES = 40 * 1048576;
const CE_MAX_WIDTH = 2400;
const CE_MARKS_HELP = "Puedes usar **negrita** y [texto del enlace](https://enlace).";

let ceSiteBase = "https://yutopias.com";
let ceUidCounter = 0;
const ceUid = (p) => p + "-" + (++ceUidCounter);

// Construye elementos con la API del DOM: el contenido del usuario siempre va como texto.
function ceEl(tag, attrs, ...kids) {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs || {})) {
    if (v === false || v == null) continue;
    if (k === "class") el.className = v;
    else if (k === "text") el.textContent = v;
    else if (k === "value") el.value = v;
    else if (k.startsWith("on") && typeof v === "function") el.addEventListener(k.slice(2), v);
    else el.setAttribute(k, v === true ? "" : v);
  }
  for (const kid of kids.flat()) {
    if (kid == null || kid === false) continue;
    el.append(kid);
  }
  return el;
}

// replaceChildren that ignores null/false (optional children).
function ceFill(el, ...kids) { el.replaceChildren(...kids.flat().filter(k => k != null && k !== false)); }

function ceSlugify(s) {
  return String(s || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase()
    .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 120).replace(/-+$/, "");
}
function ceFold(s) { return String(s || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase(); }
function ceDate(d) { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(d || ""); return m ? `${m[3]}/${m[2]}/${m[1]}` : "—"; }
function ceBytes(n) { return n >= 1048576 ? (n / 1048576).toFixed(1).replace(".", ",") + " MB" : Math.max(1, Math.round(n / 1024)) + " KB"; }
function ceAnnounce(msg) { const l = document.getElementById("ce-live"); l.textContent = ""; setTimeout(() => { l.textContent = msg; }, 30); }

// Miniatura: los archivos subidos salen de la base de datos; los antiguos, de la web.
function ceMediaSrc(path) {
  if (!path) return "";
  const m = /^\/media\/([0-9a-f]{64})\./.exec(path);
  if (m) return "api.php?action=media_raw&h=" + m[1] + "&_csrf=" + encodeURIComponent(CSRF);
  return ceSiteBase + path;
}

class CeError extends Error {
  constructor(errors, status) { super(errors.join(" ")); this.errors = errors; this.status = status; }
}

async function ceFetch(action, opts = {}) {
  const qs = new URLSearchParams({ action, ...(opts.query || {}), _csrf: CSRF });
  const init = { method: opts.method || "GET" };
  if (opts.raw !== undefined) { init.body = opts.raw; init.headers = { "Content-Type": "application/octet-stream" }; }
  else if (opts.body !== undefined) { init.body = JSON.stringify(opts.body); init.headers = { "Content-Type": "application/json" }; }
  let res;
  try { res = await fetch("api.php?" + qs, init); }
  catch { throw new CeError(["No se ha podido conectar con el servidor. Revisa tu conexión e inténtalo de nuevo."], 0); }
  let json = null;
  try { json = await res.json(); } catch { json = null; }
  if (json && json.ok) return json;
  let errors = json && Array.isArray(json.errors) && json.errors.length ? json.errors : null;
  if (!errors) {
    if (!json || res.status === 401 || res.status === 403) errors = ["Tu sesión ha caducado. Recarga la página y vuelve a entrar."];
    else if (res.status >= 500) errors = ["Error del servidor. Vuelve a intentarlo en unos minutos."];
    else errors = ["No se ha podido completar la acción."];
  }
  throw new CeError(errors, res.status);
}

// ─── Capas (editor, biblioteca): Escape y foco atrapado ──────────────────────
const ceLayers = [];
const CE_FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

function cePushLayer(overlay, dialog, onEscape) {
  const layer = { overlay, dialog, onEscape, opener: document.activeElement };
  ceLayers.push(layer);
  overlay.classList.add("open");
  document.body.style.overflow = "hidden";
  return layer;
}
function cePopLayer(layer) {
  const i = ceLayers.indexOf(layer);
  if (i >= 0) ceLayers.splice(i, 1);
  layer.overlay.classList.remove("open");
  if (!ceLayers.length) document.body.style.overflow = "";
  if (layer.opener && document.contains(layer.opener)) layer.opener.focus();
}
document.addEventListener("keydown", (e) => {
  const L = ceLayers[ceLayers.length - 1];
  if (!L) return;
  // A guided tour has its own popover outside the dialog: it owns Escape and Tab.
  if (ceTourActive) {
    if (e.key === "Escape") { e.preventDefault(); e.stopImmediatePropagation(); ceTourActive.destroy(); }
    return;
  }
  if (e.key === "Escape") { e.preventDefault(); e.stopImmediatePropagation(); L.onEscape(); return; }
  if (e.key !== "Tab") return;
  const items = [...L.dialog.querySelectorAll(CE_FOCUSABLE)].filter(x => x.offsetParent !== null);
  if (!items.length) { e.preventDefault(); return; }
  const first = items[0], last = items[items.length - 1];
  if (!L.dialog.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
  else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
  else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
}, true);

// ─── Bloques (contrato C1) ───────────────────────────────────────────────────
// kind: line | short | area | level | style | media | textlist | rows
const CE_BLOCKS = {
  paragraph: { name: "Párrafo", desc: "Texto normal del artículo.",
    fields: [{ k: "text", label: "Texto", kind: "area", rows: 5, marks: true }] },
  lead: { name: "Párrafo de entrada", desc: "Primer párrafo, en tamaño mayor, para abrir el artículo.",
    fields: [{ k: "text", label: "Texto", kind: "area", rows: 4, marks: true }] },
  heading: { name: "Subtítulo", desc: "Título de una sección (nivel 2) o de un apartado (nivel 3).",
    fields: [{ k: "level", label: "Nivel", kind: "level" }, { k: "text", label: "Texto del subtítulo", kind: "line" }] },
  list: { name: "Lista", desc: "Lista con viñetas o numerada.",
    fields: [{ k: "style", label: "Tipo de lista", kind: "style" },
      { k: "items", label: "Elementos", kind: "textlist", itemName: "Elemento", addLabel: "+ Añadir elemento", marks: true }] },
  quote: { name: "Cita", desc: "Cita textual con la persona que la dijo.",
    fields: [{ k: "text", label: "Cita", kind: "area", rows: 3, marks: true }, { k: "attribution", label: "Autor de la cita", kind: "line" }] },
  callout: { name: "Recuadro", desc: "Texto destacado en un recuadro, por ejemplo «Lo que puedes hacer esta semana».",
    fields: [{ k: "text", label: "Texto del recuadro", kind: "area", rows: 4, marks: true }] },
  image: { name: "Imagen", desc: "Imagen dentro del texto, con descripción y pie de foto.",
    fields: [{ k: "src", label: "Imagen", kind: "media" },
      { k: "alt", label: "Texto alternativo (describe la imagen)", kind: "line" }, { k: "caption", label: "Pie de foto", kind: "line" }] },
  stats: { name: "Cifras", desc: "De 1 a 4 datos grandes con su explicación.",
    fields: [{ k: "items", label: "Cifras", kind: "rows", rowName: "Cifra", addLabel: "+ Añadir cifra", max: 4,
      cols: [{ k: "value", label: "Dato (por ejemplo −48 %)", kind: "short" }, { k: "label", label: "Explicación", kind: "line" }] }] },
  card: { name: "Tarjeta de certificación", desc: "Sello o certificación con su título, subtítulo, nota y texto.",
    fields: [{ k: "badgeTitle", label: "Título del sello (por ejemplo LEED Platinum)", kind: "short" },
      { k: "badgeSubtitle", label: "Subtítulo del sello", kind: "short" }, { k: "badgeNote", label: "Nota del sello", kind: "short" },
      { k: "eyebrow", label: "Antetítulo de la tarjeta", kind: "line" }, { k: "text", label: "Texto", kind: "area", rows: 4, marks: true },
      { k: "footnote", label: "Nota al pie", kind: "area", rows: 2, marks: true }] },
  statement: { name: "Frase destacada", desc: "Texto grande sobre fondo oscuro con una parte en verde.",
    fields: [{ k: "text", label: "Texto principal (en blanco)", kind: "area", rows: 3 },
      { k: "accent", label: "Parte destacada (en verde, a continuación del texto)", kind: "area", rows: 2 }] },
  steps: { name: "Pasos", desc: "Lista numerada de pasos con un título.",
    fields: [{ k: "title", label: "Título", kind: "line" },
      { k: "items", label: "Pasos", kind: "textlist", itemName: "Paso", addLabel: "+ Añadir paso", marks: true }] },
  faq: { name: "Preguntas frecuentes", desc: "Preguntas con sus respuestas.",
    fields: [{ k: "title", label: "Título", kind: "line" },
      { k: "items", label: "Preguntas", kind: "rows", rowName: "Pregunta", addLabel: "+ Añadir pregunta",
        cols: [{ k: "q", label: "Pregunta", kind: "line" }, { k: "a", label: "Respuesta", kind: "area", rows: 3, marks: true }] }] },
  references: { name: "Referencias", desc: "Fuentes y enlaces, cada uno con su nota.",
    fields: [{ k: "title", label: "Título", kind: "line" },
      { k: "items", label: "Referencias", kind: "rows", rowName: "Referencia", addLabel: "+ Añadir referencia",
        cols: [{ k: "label", label: "Nombre de la fuente", kind: "line" }, { k: "url", label: "Enlace (https://…)", kind: "line", type: "url" },
          { k: "note", label: "Nota", kind: "line" }] }] },
  author: { name: "Ficha del autor", desc: "Foto, nombre, biografía y LinkedIn de la ficha.",
    note: "La foto, el nombre, el cargo y el LinkedIn se toman de la sección «Autor» de más arriba.",
    fields: [{ k: "bio", label: "Biografía", kind: "area", rows: 4, marks: true }] },
  cta: { name: "Llamada a la acción", desc: "Título, texto y un botón con enlace.",
    fields: [{ k: "title", label: "Título", kind: "line" }, { k: "text", label: "Texto", kind: "area", rows: 3, marks: true },
      { k: "buttonLabel", label: "Texto del botón", kind: "short" }, { k: "buttonUrl", label: "Enlace del botón (https://…)", kind: "line", type: "url" }] },
};

function ceEmptyRow(cols) { const r = {}; cols.forEach(c => { r[c.k] = ""; }); return r; }
function ceNewBlock(type) {
  const b = { type };
  for (const f of CE_BLOCKS[type].fields) {
    if (f.kind === "level") b[f.k] = 2;
    else if (f.kind === "style") b[f.k] = "bullet";
    else if (f.kind === "textlist") b[f.k] = [""];
    else if (f.kind === "rows") b[f.k] = [ceEmptyRow(f.cols)];
    else b[f.k] = "";
  }
  return b;
}
// Completa lo que falte de un bloque guardado.
function ceNormBlock(raw) {
  if (!raw || !CE_BLOCKS[raw.type]) return null;
  const b = ceNewBlock(raw.type);
  for (const f of CE_BLOCKS[raw.type].fields) {
    const v = raw[f.k];
    if (f.kind === "level") b[f.k] = Number(v) === 3 ? 3 : 2;
    else if (f.kind === "style") b[f.k] = v === "number" ? "number" : "bullet";
    else if (f.kind === "textlist") b[f.k] = Array.isArray(v) ? v.map(x => String(x ?? "")) : [];
    else if (f.kind === "rows") b[f.k] = Array.isArray(v) ? v.map(r => { const o = ceEmptyRow(f.cols); f.cols.forEach(c => { o[c.k] = String((r && r[c.k]) ?? ""); }); return o; }) : [];
    else b[f.k] = String(v ?? "");
  }
  return b;
}
function ceBlockHasContent(b) {
  return CE_BLOCKS[b.type].fields.some(f => {
    if (f.kind === "level" || f.kind === "style") return false;
    if (f.kind === "textlist") return b[f.k].some(x => x.trim() !== "");
    if (f.kind === "rows") return b[f.k].some(r => Object.values(r).some(x => String(x).trim() !== ""));
    return String(b[f.k] || "").trim() !== "";
  });
}

function ceBlankTr() { return { title: "", kicker: "", excerpt: "", seo_title: "", seo_description: "", cover_alt: "", cover_caption: "", blocks: [] }; }
function ceBlankItem(type) {
  return { id: 0, slug: "", type, status: "draft", published_at: new Date().toISOString().slice(0, 10), reading_time_min: 5,
    categories: [], featured: false, sort_order: 0, cover_src: "", pdf_src: "", author_name: "", author_role: "",
    author_photo: "", author_linkedin: "", translations: { es: ceBlankTr(), en: ceBlankTr(), ca: ceBlankTr() } };
}
function ceNormItem(it) {
  const out = { ...ceBlankItem(it.type === "ebook" ? "ebook" : "article"), ...it };
  out.categories = Array.isArray(it.categories) ? [...it.categories] : [];
  out.translations = {};
  for (const loc of CE_LOCALES) {
    const t = (it.translations || {})[loc] || {};
    const tr = { ...ceBlankTr() };
    for (const k of Object.keys(tr)) if (k !== "blocks") tr[k] = String(t[k] ?? "");
    tr.blocks = (Array.isArray(t.blocks) ? t.blocks : []).map(ceNormBlock).filter(Boolean);
    out.translations[loc] = tr;
  }
  return out;
}
function ceLocaleComplete(tr, type) {
  return tr.title.trim() !== "" && tr.excerpt.trim() !== "" && (type === "ebook" || tr.blocks.length > 0);
}
function ceTrHasContent(tr) {
  return ["title", "kicker", "excerpt", "seo_title", "seo_description", "cover_alt", "cover_caption"].some(k => tr[k].trim() !== "") || tr.blocks.length > 0;
}

// ─── Subida de archivos ──────────────────────────────────────────────────────
const CE_IMG_TYPES = { jpg: "image/jpeg", jpeg: "image/jpeg", png: "image/png", webp: "image/webp", gif: "image/gif" };

function ceCheckFile(file, kind) {
  const ext = (file.name.split(".").pop() || "").toLowerCase();
  if (kind === "pdf") {
    if (file.type !== "application/pdf" && ext !== "pdf") throw new CeError(["Este archivo no es un PDF. Elige un archivo con extensión .pdf."], 0);
    if (file.size > CE_MAX_PDF_BYTES) throw new CeError([`El PDF pesa ${ceBytes(file.size)}; el máximo es ${ceBytes(CE_MAX_PDF_BYTES)}.`], 0);
    return file.type === "application/pdf" ? file : new File([file], file.name, { type: "application/pdf" });
  }
  if (file.type === "image/svg+xml" || ext === "svg") throw new CeError(["Las imágenes SVG no están permitidas. Usa una imagen JPG, PNG, WebP o GIF."], 0);
  const mime = CE_IMG_TYPES[ext] || (Object.values(CE_IMG_TYPES).includes(file.type) ? file.type : "");
  if (!mime || (file.type && file.type !== mime && !Object.values(CE_IMG_TYPES).includes(file.type))) {
    throw new CeError(["Formato de imagen no admitido. Usa JPG, PNG, WebP o GIF."], 0);
  }
  return file.type === mime ? file : new File([file], file.name, { type: mime });
}

async function ceDownscale(file) {
  if (file.type === "image/gif") return file;
  let bmp;
  try { bmp = await createImageBitmap(file); } catch { return file; }
  if (bmp.width <= CE_MAX_WIDTH) { if (bmp.close) bmp.close(); return file; }
  const w = CE_MAX_WIDTH, h = Math.round(bmp.height * w / bmp.width);
  const canvas = document.createElement("canvas");
  canvas.width = w; canvas.height = h;
  canvas.getContext("2d").drawImage(bmp, 0, 0, w, h);
  if (bmp.close) bmp.close();
  const type = file.type === "image/png" ? "image/png" : file.type === "image/webp" ? "image/webp" : "image/jpeg";
  const blob = await new Promise(r => canvas.toBlob(r, type, 0.9));
  if (!blob || blob.type !== type) return file;
  return new File([blob], file.name, { type });
}

async function ceSha256(buf) {
  if (!window.crypto || !crypto.subtle) throw new CeError(["Tu navegador no permite subir archivos desde esta dirección (hace falta una conexión segura, HTTPS)."], 0);
  const digest = await crypto.subtle.digest("SHA-256", buf);
  return [...new Uint8Array(digest)].map(b => b.toString(16).padStart(2, "0")).join("");
}

async function ceUpload(file, kind, onProgress) {
  let f = ceCheckFile(file, kind);
  if (kind === "image") {
    f = await ceDownscale(f);
    if (f.size > CE_MAX_IMAGE_BYTES) throw new CeError([`La imagen pesa ${ceBytes(f.size)}; el máximo es ${ceBytes(CE_MAX_IMAGE_BYTES)}. Prueba con una imagen más pequeña.`], 0);
  }
  onProgress(0.02);
  const buf = await f.arrayBuffer();
  const sha256 = await ceSha256(buf);
  onProgress(0.05);
  const begin = await ceFetch("media_begin", { method: "POST", body: { name: f.name, size: f.size, kind, sha256 } });
  if (begin.done) { onProgress(1); return begin.media; }
  const { id, chunkSize, chunks } = begin;
  for (let seq = 0; seq < chunks; seq++) {
    const part = buf.slice(seq * chunkSize, (seq + 1) * chunkSize);
    let lastErr = null;
    for (let attempt = 1; attempt <= 3; attempt++) {
      try { await ceFetch("media_chunk", { method: "POST", query: { id, seq }, raw: part }); lastErr = null; break; }
      catch (e) {
        lastErr = e;
        if (e.status >= 400 && e.status < 500 && e.status !== 408 && e.status !== 429) break;
        await new Promise(r => setTimeout(r, 400 * attempt));
      }
    }
    if (lastErr) throw lastErr;
    onProgress(0.05 + 0.9 * (seq + 1) / chunks);
  }
  const fin = await ceFetch("media_finish", { method: "POST", body: { id } });
  onProgress(1);
  return fin.media;
}

// ─── Lista ───────────────────────────────────────────────────────────────────
let contentItems = [];
let ceListLoaded = false;

function ceNotice(kind, text, dismissible) {
  const box = document.getElementById("ct-notice");
  box.replaceChildren();
  if (!text) return;
  const children = [ceEl("span", { text })];
  if (dismissible) children.push(ceEl("button", { class: "btn-edit", type: "button", text: "Cerrar aviso", onclick: () => box.replaceChildren() }));
  box.append(ceEl("div", { class: "ce-notice" + (kind === "error" ? " error" : ""), role: kind === "error" ? "alert" : "status" }, children));
}

async function loadContentList() {
  const list = document.getElementById("ct-list");
  if (!ceListLoaded) list.replaceChildren(ceEl("div", { class: "empty", text: "Cargando contenidos…" }));
  try {
    const res = await ceFetch("content_list");
    contentItems = res.data || [];
    ceSiteBase = res.siteBase || ceSiteBase;
    const firstLoad = !ceListLoaded;
    ceListLoaded = true;
    if (firstLoad) ceTourAuto("list", () => document.getElementById("section-contenido").classList.contains("active") && !ceLayers.length);
    if (res.seeded > 0) ceNotice("ok", `Se han cargado ${res.seeded} contenidos iniciales`, true);
    renderContentList();
  } catch (e) {
    list.replaceChildren(ceEl("div", { class: "empty", text: "No se han podido cargar los contenidos." }));
    ceNotice("error", e.errors.join(" "), false);
  }
}

function ceFirstLocale(r) { return (r.locales && r.locales[0]) || "es"; }
function ceWebUrl(r) { return `${ceSiteBase}/${ceFirstLocale(r)}/resources/${r.slug}/`; }

function renderContentList() {
  const q = ceFold(document.getElementById("ct-search").value.trim());
  const type = document.getElementById("ct-type-filter").value;
  const status = document.getElementById("ct-status-filter").value;
  const rows = contentItems.filter(r =>
    (type === "all" || r.type === type) && (status === "all" || r.status === status) &&
    (!q || ceFold(r.title).includes(q) || ceFold(r.slug).includes(q)));
  document.getElementById("ct-info").textContent = `${rows.length} de ${contentItems.length} contenidos`;

  const list = document.getElementById("ct-list");
  if (!rows.length) {
    list.replaceChildren(ceEl("div", { class: "empty", text: contentItems.length
      ? "Ningún contenido coincide con la búsqueda o los filtros."
      : "Todavía no hay contenidos. Crea el primero con «+ Nuevo artículo» o «+ Nuevo eBook»." }));
    return;
  }
  const ul = ceEl("ul", { class: "ce-list" });
  for (const r of rows) {
    const published = r.status === "published";
    const title = r.title || "(Sin título)";
    const thumb = r.cover_src
      ? ceEl("img", { class: "ce-thumb", src: ceMediaSrc(r.cover_src), alt: "", loading: "lazy" })
      : ceEl("div", { class: "ce-thumb", text: "Sin portada" });
    const chips = ceEl("span", { class: "ce-chips", role: "group", "aria-label": "Idiomas completos" },
      CE_LOCALES.map(l => {
        const on = (r.locales || []).includes(l);
        return ceEl("span", { class: "ce-chip" + (on ? " on" : ""), title: `${CE_LOCALE_NAMES[l]}: ${on ? "completo" : "incompleto"}` },
          l.toUpperCase(), ceEl("span", { class: "sr-only", text: on ? " completo" : " incompleto" }));
      }));
    const meta = ceEl("div", { class: "ce-meta" },
      ceEl("span", { class: "type-badge " + r.type, text: r.type === "ebook" ? "eBook" : "Artículo" }),
      ceEl("span", { class: "ce-badge " + (published ? "published" : "draft"), text: published ? "Publicado" : "Borrador" }),
      chips, ceEl("span", { text: ceDate(r.published_at) }));
    const info = ceEl("div", {}, ceEl("div", { class: "ce-title", text: title }), ceEl("div", { class: "ce-slug", text: "/" + r.slug }), meta);
    if (r.problems && r.problems.length) {
      info.append(ceEl("div", { class: "ce-problems" }, ceEl("span", { "aria-hidden": "true", text: "⚠ " }),
        ceEl("span", { text: (published ? "Atención: " : "Para publicar: ") + r.problems.join(" ") })));
    }
    const actions = ceEl("div", { class: "ce-actions" },
      ceEl("button", { class: "btn-edit", type: "button", text: "Editar", "aria-label": `Editar ${title}`, onclick: () => ceOpen(r.id) }),
      ceEl("button", { class: "btn-edit", type: "button", text: "Vista previa", "aria-label": `Vista previa de ${title}`, onclick: () => ceListPreview(r) }),
      published ? ceEl("button", { class: "btn-edit", type: "button", text: "Ver en la web", "aria-label": `Ver en la web ${title}`,
        onclick: () => window.open(ceWebUrl(r), "_blank", "noopener") }) : null,
      ceEl("button", { class: "btn-edit", type: "button", text: published ? "Despublicar" : "Publicar",
        "aria-label": `${published ? "Despublicar" : "Publicar"} ${title}`, onclick: () => ceListStatus(r, published ? "draft" : "published") }),
      ceEl("button", { class: "btn-danger", type: "button", text: "Eliminar", "aria-label": `Eliminar ${title}`, onclick: () => ceListDelete(r) }));
    ul.append(ceEl("li", { class: "ce-row" }, thumb, info, actions));
  }
  list.replaceChildren(ul);
}

async function ceListStatus(r, status) {
  const title = r.title || r.slug;
  const ask = status === "published"
    ? `¿Publicar «${title}»? Se verá en la web de inmediato.`
    : `¿Despublicar «${title}»? Dejará de verse en la web.`;
  if (!confirm(ask)) return;
  try {
    await ceFetch("content_status", { method: "POST", body: { id: r.id, status } });
    ceNotice("ok", status === "published" ? `«${title}» ya está publicado.` : `«${title}» vuelve a ser un borrador.`, true);
  } catch (e) {
    ceNotice("error", `No se ha podido cambiar el estado de «${title}». ` + e.errors.join(" "), false);
  }
  loadContentList();
}

async function ceListDelete(r) {
  const title = r.title || r.slug;
  if (!confirm(`¿Eliminar «${title}»? Se borrará en todos los idiomas y no se puede deshacer.`)) return;
  try {
    await ceFetch("content_delete", { method: "POST", body: { id: r.id } });
    ceNotice("ok", `«${title}» se ha eliminado.`, true);
  } catch (e) { ceNotice("error", e.errors.join(" "), false); }
  loadContentList();
}

async function ceListPreview(r) {
  const win = ceOpenWindow();
  try {
    const res = await ceFetch("content_preview", { method: "POST", body: { id: r.id, locale: ceFirstLocale(r) } });
    if (!win) { ceNotice("error", "El navegador ha bloqueado la ventana de la vista previa. Permite las ventanas emergentes para este sitio y vuelve a intentarlo.", false); return; }
    ceNavigate(win, res.url);
  } catch (e) { if (win) win.close(); ceNotice("error", e.errors.join(" "), false); }
}

// La ventana se abre dentro del clic (si no, el navegador bloquea la ventana emergente) y se dirige después.
function ceOpenWindow() {
  const win = window.open("", "_blank");
  if (win) {
    try { win.opener = null; win.document.title = "Vista previa"; win.document.body.textContent = "Preparando la vista previa…"; } catch { /* ignorar */ }
  }
  return win;
}
function ceNavigate(win, url) {
  if (win) win.location.href = url;
}

document.getElementById("ct-search").addEventListener("input", renderContentList);
document.getElementById("ct-type-filter").addEventListener("change", renderContentList);
document.getElementById("ct-status-filter").addEventListener("change", renderContentList);

// ─── Editor ──────────────────────────────────────────────────────────────────
const CE = { item: null, dirty: false, slugTouched: false, originalSlug: "", locale: "es", busy: false, uploads: 0,
  mediaMeta: {}, layer: null, menuOpen: false, loaded: false, changed: false, footMsg: null };

function ceTouch() {
  const wasClean = !CE.dirty;
  CE.dirty = true;
  ceRenderHead();
  // There is something to save again, and the last outcome no longer describes the screen.
  if (wasClean || CE.footMsg) { CE.footMsg = null; ceRenderFooter(); }
}

async function ceOpen(id, type) {
  CE.item = null; CE.dirty = false; CE.busy = false; CE.uploads = 0; CE.locale = "es"; CE.loaded = false; CE.changed = false; CE.menuOpen = false; CE.footMsg = null;
  document.getElementById("ce-title").textContent = id ? "Editar contenido" : (type === "ebook" ? "Nuevo eBook" : "Nuevo artículo");
  document.getElementById("ce-badge").replaceChildren();
  document.getElementById("ce-state").textContent = "";
  const body = document.getElementById("ce-body");
  const foot = document.getElementById("ce-foot");
  body.replaceChildren(ceEl("div", { class: "empty", text: id ? "Cargando…" : "" }));
  foot.replaceChildren(ceEl("button", { class: "btn-export", type: "button", text: "Cerrar", onclick: ceRequestClose }));
  CE.layer = cePushLayer(document.getElementById("ce-overlay"), document.getElementById("ce-dialog"), ceOnEscape);
  if (id) {
    try {
      const res = await ceFetch("content_get", { query: { id } });
      ceSiteBase = res.siteBase || ceSiteBase;
      CE.item = ceNormItem(res.data);
      CE.slugTouched = true;
      CE.originalSlug = CE.item.slug;
    } catch (e) {
      body.replaceChildren(ceEl("div", { class: "ce-msg error", role: "alert" }, ceEl("strong", { text: "No se ha podido abrir el contenido." }), e.errors.join(" ")));
      return;
    }
  } else {
    CE.item = ceBlankItem(type === "ebook" ? "ebook" : "article");
    CE.slugTouched = false;
    CE.originalSlug = "";
  }
  CE.loaded = true;
  ceBuild();
  ceTourAuto("editor", () => CE.layer && ceLayers.includes(CE.layer));
  ceLoadPdfMeta();
  const first = body.querySelector("input,select,textarea");
  if (first) first.focus();
}

function ceOnEscape() {
  if (CE.menuOpen) { ceCloseMenu(true); return; }
  ceRequestClose();
}

function ceRequestClose() {
  if (CE.busy) return;
  if (CE.uploads > 0 && !confirm("Hay una subida en curso. Si cierras ahora se perderá. ¿Cerrar de todos modos?")) return;
  if (CE.dirty && !confirm("Tienes cambios sin guardar. Si cierras ahora se perderán. ¿Cerrar de todos modos?")) return;
  ceForceClose();
}
function ceForceClose() {
  CE.dirty = false;
  if (CE.layer) cePopLayer(CE.layer);
  CE.layer = null;
  CE.item = null;
  if (ceListLoaded) loadContentList();
}
window.addEventListener("beforeunload", (e) => { if (CE.layer && CE.dirty) { e.preventDefault(); e.returnValue = ""; } });

function ceRenderHead() {
  const it = CE.item;
  if (!it) return;
  document.getElementById("ce-title").textContent = it.id ? "Editar contenido" : (it.type === "ebook" ? "Nuevo eBook" : "Nuevo artículo");
  const published = it.status === "published";
  document.getElementById("ce-badge").replaceChildren(
    ceEl("span", { class: "ce-badge " + (published ? "published" : "draft"), text: published ? "Publicado" : "Borrador" }));
  const st = document.getElementById("ce-state");
  if (CE.busy) { st.className = "ce-state"; st.textContent = "Guardando…"; }
  else if (CE.dirty) { st.className = "ce-state dirty"; st.textContent = "Cambios sin guardar"; }
  else if (!it.id) { st.className = "ce-state"; st.textContent = "Contenido nuevo, todavía sin guardar"; }
  else { st.className = "ce-state saved"; st.textContent = "Guardado"; }
}

function ceRenderFooter() {
  const it = CE.item;
  if (!it) return;
  const foot = document.getElementById("ce-foot");
  const active = document.activeElement && document.activeElement.dataset ? document.activeElement.dataset.act : null;
  const published = it.status === "published";
  const dis = CE.busy;
  // Saved and unchanged: nothing to save. Right after «Publicar» this button takes
  // its place, so a second click there must not save the same content again.
  const clean = Boolean(it.id) && !CE.dirty;
  const btn = (act, cls, text, fn, off) => ceEl("button", { class: cls, type: "button", "data-act": act, text, onclick: fn, disabled: dis || off });
  const save = btn("save", "btn-edit", published ? "Guardar cambios" : "Guardar borrador", () => ceSave(published ? "published" : "draft"), clean);
  if (clean) save.title = "No hay cambios sin guardar";
  ceFill(foot,
    ceEl("button", { class: "btn-export ce-spacer", type: "button", "data-act": "close", text: "Cerrar", onclick: ceRequestClose, disabled: dis }),
    // The outcome of the last action, next to the buttons: the box at the top of
    // the form may be scrolled out of view.
    CE.footMsg ? ceEl("span", { class: "ce-foot-msg " + CE.footMsg.kind, id: "ce-foot-msg", text: CE.footMsg.text }) : null,
    btn("preview", "btn-edit", "Vista previa", cePreview),
    it.id ? btn("history", "btn-edit", "Historial", ceOpenHistory) : null,
    published ? ceEl("button", { class: "btn-edit", type: "button", "data-act": "web", text: "Ver en la web", onclick: ceViewOnWeb, disabled: dis }) : null,
    published ? btn("unpublish", "btn-edit", "Despublicar", ceUnpublish) : null,
    save,
    published ? null : btn("publish", "btn-primary", "Publicar", () => ceSave("published")));
  if (active) { const t = foot.querySelector(`[data-act="${active}"]`); if (t) t.focus(); }
}

function ceSetBusy(b) { CE.busy = b; ceRenderHead(); ceRenderFooter(); }

// `foot` is the short version shown next to the buttons; by default, the title.
function ceShowMsg(kind, title, items, foot) {
  CE.footMsg = { kind, text: foot || title.replace(/:$/, ".") };
  ceRenderFooter();
  const box = document.getElementById("ce-msg");
  if (!box) return;
  box.className = "ce-msg" + (kind === "error" ? " error" : kind === "warn" ? " warn" : "");
  box.setAttribute("role", kind === "error" ? "alert" : "status");
  box.hidden = false;
  ceFill(box, ceEl("strong", { text: title }), items && items.length ? ceEl("ul", {}, items.map(t => ceEl("li", { text: t }))) : null);
  if (kind === "error") { document.getElementById("ce-body").scrollTop = 0; box.focus(); }
}
function ceClearMsg() { CE.footMsg = null; const box = document.getElementById("ce-msg"); if (box) { box.hidden = true; box.replaceChildren(); } }

function ceCompleteLocales() { return CE_LOCALES.filter(l => ceLocaleComplete(CE.item.translations[l], CE.item.type)); }

async function ceSave(status) {
  if (CE.busy) return false;
  if (CE.uploads > 0) { ceShowMsg("error", "Espera a que termine la subida del archivo antes de guardar.", []); return false; }
  ceClearMsg();
  ceSetBusy(true);
  const it = CE.item;
  const wasPublished = it.status === "published";
  const payload = { ...it, status };
  if (!payload.id) delete payload.id;
  try {
    const res = await ceFetch("content_save", { method: "POST", body: payload });
    it.id = res.id;
    it.status = res.data ? res.data.status : status;
    if (res.data) { it.slug = res.data.slug; it.updated_at = res.data.updated_at; const si = document.getElementById("ce-slug"); if (si) si.value = it.slug; }
    CE.originalSlug = it.slug;
    CE.slugTouched = true;
    CE.dirty = false;
    CE.changed = true;
    CE.busy = false;
    ceBuildTypeVisibility();
    ceRenderHead(); ceRenderFooter(); ceUpdateSlugInfo();
    if (it.status === "published") ceShowMsg("ok", wasPublished ? "Cambios guardados. Ya se ven en la web." : "Contenido publicado. Ya se puede ver en la web.", []);
    else if (wasPublished) ceShowMsg("ok", "Contenido despublicado. Ya no se ve en la web.", []);
    else if (res.problems && res.problems.length) ceShowMsg("warn", "Borrador guardado. Para poder publicarlo todavía falta:", res.problems,
      "Borrador guardado. Arriba tienes lo que falta para publicarlo.");
    else ceShowMsg("ok", "Borrador guardado. Ya se puede publicar.", []);
    ceAnnounce("Cambios guardados");
    return true;
  } catch (e) {
    CE.busy = false;
    ceRenderHead(); ceRenderFooter();
    const failed = status === "published" ? "No se ha podido publicar" : "No se ha podido guardar";
    ceShowMsg("error", failed + ":", e.errors, failed + ". Revisa el aviso de arriba.");
    return false;
  }
}

async function ceUnpublish() {
  if (!confirm("¿Despublicar este contenido? Dejará de verse en la web y pasará a ser un borrador.")) return;
  await ceSave("draft");
}

function ceViewOnWeb() {
  const loc = ceCompleteLocales()[0] || "es";
  window.open(`${ceSiteBase}/${loc}/resources/${CE.item.slug}/`, "_blank", "noopener");
}

async function cePreview() {
  if (CE.busy) return;
  const win = ceOpenWindow();
  if (CE.dirty || !CE.item.id) {
    const ok = await ceSave(CE.item.status);
    if (!ok) { if (win) win.close(); return; }
  }
  try {
    const res = await ceFetch("content_preview", { method: "POST", body: { id: CE.item.id, locale: CE.locale } });
    if (!win) { ceShowMsg("warn", "El navegador ha bloqueado la ventana de la vista previa. Permite las ventanas emergentes para este sitio y vuelve a pulsar «Vista previa».", [],
      "El navegador ha bloqueado la vista previa. Revisa el aviso de arriba."); return; }
    ceNavigate(win, res.url);
  } catch (e) { if (win) win.close(); ceShowMsg("error", "No se ha podido abrir la vista previa:", e.errors); }
}

// ── Construcción del formulario ──
function ceField({ label, value, onInput, kind = "line", rows = 3, help, counter, type = "text", id, placeholder, attrs }) {
  const fid = id || ceUid("f");
  const group = ceEl("div", { class: "form-group" });
  group.append(ceEl("label", { class: "form-label", for: fid, text: label }));
  const descr = [];
  const common = { id: fid, class: kind === "area" ? "form-textarea" : "form-input", placeholder, ...(attrs || {}) };
  const input = kind === "area"
    ? ceEl("textarea", { ...common, rows, style: "min-height:0" })
    : ceEl("input", { ...common, type });
  input.value = value ?? "";
  group.append(input);
  if (help) { const hid = fid + "-h"; descr.push(hid); group.append(ceEl("span", { class: "ce-help", id: hid, text: help })); }
  let countEl = null;
  if (counter) {
    const cid = fid + "-c"; descr.push(cid);
    countEl = ceEl("span", { class: "ce-count", id: cid });
    group.append(countEl);
  }
  if (descr.length) input.setAttribute("aria-describedby", descr.join(" "));
  const refresh = () => {
    if (!countEl) return;
    const n = input.value.length;
    countEl.textContent = `${n} caracteres (recomendado: unos ${counter})`;
    countEl.classList.toggle("over", n > counter);
  };
  input.addEventListener("input", () => { onInput(input.value); refresh(); });
  refresh();
  group.input = input;
  return group;
}

function ceCard(title, ...kids) { return ceEl("section", { class: "ce-card" }, ceEl("h3", { text: title }), kids); }

function ceBuild() {
  const it = CE.item;
  const body = document.getElementById("ce-body");
  const msg = ceEl("div", { id: "ce-msg", class: "ce-msg", tabindex: "-1", hidden: true });

  // General
  const typeSel = ceEl("select", { class: "form-select", id: "ce-type" },
    ceEl("option", { value: "article", text: "Artículo", selected: it.type === "article" }),
    ceEl("option", { value: "ebook", text: "eBook", selected: it.type === "ebook" }));
  typeSel.addEventListener("change", () => { it.type = typeSel.value; ceBuildTypeVisibility(); ceUpdateTabs(); ceTouch(); ceRenderLocaleNote(); });
  const typeGroup = ceEl("div", { class: "form-group" }, ceEl("label", { class: "form-label", for: "ce-type", text: "Tipo de contenido" }), typeSel);

  const slugGroup = ceField({ label: "Dirección en la web", id: "ce-slug", value: it.slug,
    onInput: (v) => { CE.slugTouched = true; it.slug = v; ceUpdateSlugInfo(); ceTouch(); }, attrs: { autocomplete: "off", spellcheck: "false" } });
  slugGroup.append(ceEl("span", { class: "ce-help", id: "ce-slug-url" }), ceEl("span", { class: "ce-warnline", id: "ce-slug-warn" }));

  const dateGroup = ceField({ label: "Fecha de publicación", type: "date", value: it.published_at, onInput: v => { it.published_at = v; ceTouch(); } });
  const readGroup = ceField({ label: "Minutos de lectura", type: "number", value: it.reading_time_min, attrs: { min: 0, max: 240 },
    onInput: v => { it.reading_time_min = Math.max(0, Math.min(240, parseInt(v, 10) || 0)); ceTouch(); } });
  const sortGroup = ceField({ label: "Orden", type: "number", value: it.sort_order, attrs: { min: -999, max: 999 }, help: "Los números mayores salen antes.",
    onInput: v => { it.sort_order = Math.max(-999, Math.min(999, parseInt(v, 10) || 0)); ceTouch(); } });

  const cats = ceEl("fieldset", { class: "ce-checks" }, ceEl("legend", { text: "Categorías" }),
    CE_CATEGORIES.map(([val, name]) => {
      const cb = ceEl("input", { type: "checkbox", value: val });
      cb.checked = it.categories.includes(val);
      cb.addEventListener("change", () => {
        it.categories = cb.checked ? [...it.categories.filter(c => c !== val), val] : it.categories.filter(c => c !== val);
        ceTouch();
      });
      return ceEl("label", { class: "ce-check" }, cb, name);
    }));
  const featured = ceEl("input", { type: "checkbox" });
  featured.checked = !!it.featured;
  featured.addEventListener("change", () => { it.featured = featured.checked; ceTouch(); });
  const featuredRow = ceEl("label", { class: "ce-check", style: "margin-top:12px" }, featured, "Destacado (aparece en primer lugar en la web)");

  const general = ceCard("Datos generales", typeGroup && ceEl("div", { class: "ce-grid" }, typeGroup, slugGroup),
    ceEl("div", { class: "ce-grid" }, dateGroup, readGroup, sortGroup), cats, featuredRow);

  // Portada, PDF, autor
  const cover = ceCard("Portada", ceMediaField({ label: "Imagen de portada", kind: "image", get: () => it.cover_src, set: v => { it.cover_src = v; },
    help: "Imagen principal del artículo. Se usa también al compartirlo en redes." }));
  const pdf = ceCard("PDF del eBook", ceMediaField({ label: "Archivo PDF", kind: "pdf", get: () => it.pdf_src, set: v => { it.pdf_src = v; },
    help: "Es el archivo que se descarga desde la página del eBook." }));
  pdf.id = "ce-pdf-card";
  const author = ceCard("Autor",
    ceEl("div", { class: "ce-grid" },
      ceField({ label: "Nombre", value: it.author_name, onInput: v => { it.author_name = v; ceTouch(); } }),
      ceField({ label: "Cargo", value: it.author_role, onInput: v => { it.author_role = v; ceTouch(); } }),
      ceField({ label: "URL de LinkedIn", value: it.author_linkedin, type: "url", placeholder: "https://www.linkedin.com/in/…", onInput: v => { it.author_linkedin = v; ceTouch(); } })),
    ceMediaField({ label: "Foto del autor", kind: "image", get: () => it.author_photo, set: v => { it.author_photo = v; } }));

  // Idiomas
  const tabs = ceEl("div", { class: "ce-tabs", role: "tablist", "aria-label": "Idioma del contenido", id: "ce-tabs" },
    CE_LOCALES.map(l => ceEl("button", { class: "ce-tab", type: "button", role: "tab", id: "ce-tab-" + l, "data-loc": l,
      "aria-controls": "ce-panel", onclick: () => ceSelectLocale(l), onkeydown: ceTabKeys })));
  const panel = ceEl("div", { id: "ce-panel", role: "tabpanel", tabindex: "0", "aria-labelledby": "ce-tab-es" });
  const content = ceCard("Contenido por idioma", ceEl("p", { class: "ce-help", style: "margin-bottom:12px",
    text: "Una pestaña marcada con ✓ está completa y se verá en la web en ese idioma. Si un idioma no está completo, simplemente no se muestra." }), tabs, panel);

  general.id = "ce-card-general";
  cover.id = "ce-card-cover";
  body.replaceChildren(msg, general, cover, pdf, author, content);
  ceBuildTypeVisibility();
  ceUpdateSlugInfo();
  ceSelectLocale(CE.locale);
  ceRenderHead();
  ceRenderFooter();
}

function ceBuildTypeVisibility() {
  const card = document.getElementById("ce-pdf-card");
  if (card) card.hidden = CE.item.type !== "ebook";
  const sel = document.getElementById("ce-type");
  if (sel) sel.value = CE.item.type;
  ceRenderHead();
}

function ceUpdateSlugInfo() {
  const it = CE.item;
  const url = document.getElementById("ce-slug-url");
  if (!url) return;
  url.textContent = it.slug ? `Dirección completa: ${ceSiteBase}/es/resources/${it.slug}/`
    // Typing in the field stops it from following the title.
    : CE.slugTouched ? "Escribe la dirección: letras minúsculas, números y guiones."
    : "Se rellena sola al escribir el título.";
  const warn = document.getElementById("ce-slug-warn");
  if (it.status === "published" && it.id) {
    warn.textContent = it.slug !== CE.originalSlug
      ? "Atención: has cambiado la dirección de un contenido publicado. El enlace antiguo dejará de funcionar."
      : "Este contenido ya está publicado: si cambias la dirección, el enlace antiguo dejará de funcionar.";
  } else warn.textContent = "";
}

function ceTabKeys(e) {
  const keys = { ArrowRight: 1, ArrowLeft: -1 };
  if (!(e.key in keys)) return;
  e.preventDefault();
  const i = CE_LOCALES.indexOf(e.currentTarget.dataset.loc);
  const next = CE_LOCALES[(i + keys[e.key] + CE_LOCALES.length) % CE_LOCALES.length];
  ceSelectLocale(next);
  document.getElementById("ce-tab-" + next).focus();
}

function ceUpdateTabs() {
  if (!CE.item) return;
  for (const l of CE_LOCALES) {
    const tab = document.getElementById("ce-tab-" + l);
    if (!tab) continue;
    const ok = ceLocaleComplete(CE.item.translations[l], CE.item.type);
    tab.replaceChildren(CE_LOCALE_NAMES[l] + " (" + l.toUpperCase() + ")",
      ceEl("span", { class: "ce-dot" + (ok ? " ok" : ""), "aria-hidden": "true", text: ok ? "✓" : "○" }),
      ceEl("span", { class: "sr-only", text: ok ? "completo" : "incompleto" }));
    tab.setAttribute("aria-selected", String(l === CE.locale));
    tab.tabIndex = l === CE.locale ? 0 : -1;
  }
  const panel = document.getElementById("ce-panel");
  if (panel) panel.setAttribute("aria-labelledby", "ce-tab-" + CE.locale);
}

function ceChanged() { ceUpdateTabs(); ceTouch(); }

function ceSelectLocale(loc) {
  CE.locale = loc;
  CE.menuOpen = false;
  ceUpdateTabs();
  const it = CE.item;
  const tr = it.translations[loc];
  const panel = document.getElementById("ce-panel");
  // The browser's spell-checker follows the language of the tab being written,
  // one-line fields included (some browsers only check multi-line ones).
  panel.lang = loc;
  panel.spellcheck = true;
  const frag = [];

  if (loc !== "es") {
    frag.push(ceEl("div", { style: "margin-bottom:14px" },
      ceEl("button", { class: "btn-edit", type: "button", text: "Copiar desde ES", onclick: () => ceCopyFromEs(loc) }),
      ceEl("span", { class: "ce-help", style: "margin-left:8px", text: "Rellena esta pestaña con el texto en español, para que lo traduzcas." })));
  }
  const f = (label, key, opts = {}) => ceField({ label, value: tr[key], onInput: v => {
    tr[key] = v;
    if (key === "title" && loc === "es" && !CE.slugTouched && it.status !== "published") {
      it.slug = ceSlugify(v);
      const si = document.getElementById("ce-slug"); if (si) si.value = it.slug;
      ceUpdateSlugInfo();
    }
    ceChanged();
  }, ...opts });
  frag.push(ceEl("div", { class: "ce-fields" },
    f("Título", "title"),
    f("Antetítulo", "kicker", { help: "Texto corto encima del título, por ejemplo la categoría." }),
    f("Entradilla", "excerpt", { kind: "area", rows: 3, help: "Resumen de dos o tres líneas. Aparece en el listado y al compartir el artículo." }),
    f("Título SEO", "seo_title", { counter: 60, help: "Título que verán en Google. Si lo dejas vacío se usa el título." }),
    f("Descripción SEO", "seo_description", { kind: "area", rows: 2, counter: 155, help: "Texto que verán en Google bajo el título." }),
    f("Texto alternativo de la portada", "cover_alt", { help: "Describe la imagen para personas que no pueden verla." }),
    f("Pie de foto de la portada", "cover_caption")));

  const blocksBox = ceEl("div", { class: "ce-blocks", id: "ce-blocks" });
  const menuBtn = ceEl("button", { class: "btn-primary", type: "button", id: "ce-add", "aria-expanded": "false", "aria-controls": "ce-menu", text: "+ Añadir bloque", onclick: ceToggleMenu });
  const menu = ceEl("div", { class: "ce-menu", id: "ce-menu", hidden: true, role: "group", "aria-label": "Tipos de bloque" },
    Object.entries(CE_BLOCKS).map(([type, def]) => ceEl("button", { type: "button", onclick: () => ceAddBlock(type) }, def.name, ceEl("span", { text: def.desc }))));
  frag.push(ceEl("h4", { style: "font-size:13px;font-weight:600;margin-bottom:6px;color:var(--text)", text: "Contenido" }),
    ceEl("p", { class: "ce-help", id: "ce-blocks-note", style: "margin-bottom:10px" }),
    blocksBox, ceEl("div", { class: "ce-menu-wrap" },
      ceEl("div", { class: "ce-bar" }, menuBtn,
        ceEl("button", { class: "btn-edit", type: "button", id: "ce-import", text: "Importar Word", onclick: () => document.getElementById("ce-docx").click() }),
        ceEl("input", { type: "file", id: "ce-docx", hidden: true, accept: ".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document",
          "aria-label": "Archivo Word (.docx)", onchange: ev => { const f = ev.target.files[0]; ev.target.value = ""; if (f) ceImportDocx(f); } }),
        ceEl("span", { class: "ce-help", text: "Un archivo .docx de hasta 15 MB. Se lee en tu navegador: no se envía a ningún servidor." })),
      menu));
  panel.replaceChildren(...frag);
  ceRenderLocaleNote();
  ceRenderBlocks();
  // Drag to reorder; the arrow buttons stay for the keyboard. Without the
  // library (CDN blocked) the panel simply has no handles.
  if (window.Sortable) {
    Sortable.create(blocksBox, { handle: ".ce-drag", animation: 150, forceFallback: true, onEnd: ev => {
      if (ev.oldIndex === ev.newIndex) return;
      const arr = ceBlocksArr();
      arr.splice(ev.newIndex, 0, arr.splice(ev.oldIndex, 1)[0]);
      ceRenderBlocks();
      ceChanged();
      ceAnnounce(`Bloque movido a la posición ${ev.newIndex + 1} de ${arr.length}.`);
    } });
  }
}

function ceRenderLocaleNote() {
  const n = document.getElementById("ce-blocks-note");
  if (n) n.textContent = CE.item.type === "ebook"
    ? "En un eBook el contenido es opcional: sirve para la página de descarga. Con título y entradilla el idioma ya está completo."
    : "El texto del artículo se construye con bloques, en el orden en que los añadas. Un artículo necesita al menos un bloque.";
}

// ── Importar un Word (.docx) con mammoth ──
const CE_DOCX_MAX = 15 * 1024 * 1024;
const CE_MAMMOTH = { src: "https://cdn.jsdelivr.net/npm/mammoth@1.13.0/mammoth.browser.min.js",
  integrity: "sha384-8NWE3bZDrmRI4IePMoQaEoLhAQ1MmRMJkdNgnGiHRFanTqsFKr0TmK6aSZvFJ/PO" };
let ceMammothLoading = null;
// Loaded the first time someone imports: most visits never need its 400 KB.
function ceLoadMammoth() {
  if (window.mammoth) return Promise.resolve(window.mammoth);
  if (!ceMammothLoading) ceMammothLoading = new Promise((resolve, reject) => {
    const sc = ceEl("script", { src: CE_MAMMOTH.src, integrity: CE_MAMMOTH.integrity, crossorigin: "anonymous" });
    sc.onload = () => window.mammoth ? resolve(window.mammoth) : reject(new Error("mammoth"));
    sc.onerror = () => { sc.remove(); reject(new Error("mammoth")); };
    document.head.append(sc);
  }).catch(e => { ceMammothLoading = null; throw e; });
  return ceMammothLoading;
}

// The text of an inline node as the editor's marks: **bold** and [text](url).
// Only http, https and mailto links survive; any other keeps just its text.
function ceDocxInline(node) {
  let out = "";
  for (const n of node.childNodes) {
    if (n.nodeType === 3) { out += n.textContent; continue; }
    if (n.nodeType !== 1 || /^(UL|OL|IMG|TABLE)$/.test(n.tagName)) continue;
    const inner = n.tagName === "BR" ? " " : ceDocxInline(n);
    if (/^(STRONG|B)$/.test(n.tagName) && inner.trim()) out += `**${inner.trim()}**` + (/\s$/.test(inner) ? " " : "");
    else if (n.tagName === "A" && inner.trim() && /^(https?:|mailto:)/i.test(n.getAttribute("href") || "")) out += `[${inner.trim()}](${n.getAttribute("href")})`;
    else out += inner;
  }
  return out;
}
const ceDocxText = node => ceDocxInline(node).replace(/\s+/g, " ").trim();

// mammoth's HTML is read in an inert document (DOMParser): only text and hrefs are
// taken from it, and the HTML itself is never inserted anywhere.
function ceDocxBlocks(html) {
  const doc = new DOMParser().parseFromString(html, "text/html");
  const out = { title: "", blocks: [], images: doc.querySelectorAll("img").length, tables: doc.querySelectorAll("table").length };
  const add = (type, fields) => out.blocks.push({ ...ceNewBlock(type), ...fields });
  const listItems = list => {
    const items = [];
    for (const li of list.children) {
      const t = ceDocxText(li); if (t) items.push(t);
      for (const sub of li.children) if (/^(UL|OL)$/.test(sub.tagName)) items.push(...listItems(sub));
    }
    return items;
  };
  for (const el of doc.body.children) {
    const tag = el.tagName;
    if (tag === "TABLE") continue;
    if (tag === "UL" || tag === "OL") {
      const items = listItems(el);
      if (items.length) add("list", { style: tag === "OL" ? "number" : "bullet", items });
      continue;
    }
    const text = ceDocxText(el);
    if (!text) continue;
    if (tag === "H1" && el.classList.contains("doc-title") && !out.title) out.title = text;
    else if (/^H[1-6]$/.test(tag)) add("heading", { level: tag === "H1" || el.classList.contains("doc-title") ? 2 : 3, text });
    else if (tag === "BLOCKQUOTE") add("quote", { text });
    else add("paragraph", { text });
  }
  return out;
}

async function ceImportDocx(file) {
  const fail = why => ceShowMsg("error", "No se ha podido importar el Word.", [why], "No se ha podido importar el Word.");
  if (!/\.docx$/i.test(file.name)) return fail("El archivo tiene que ser un documento de Word con extensión .docx.");
  if (file.size > CE_DOCX_MAX) return fail("El archivo pesa más de 15 MB.");
  let mammoth;
  try { mammoth = await ceLoadMammoth(); }
  catch { return fail("No se ha podido cargar el lector de Word. Comprueba tu conexión y vuelve a intentarlo."); }
  let parsed;
  try {
    const res = await mammoth.convertToHtml({ arrayBuffer: await file.arrayBuffer() }, {
      styleMap: ["p[style-name='Title'] => h1.doc-title:fresh", "p[style-name='Quote'] => blockquote:fresh", "p[style-name='Intense Quote'] => blockquote:fresh"],
      // The picture itself is not imported: no need to carry its bytes along.
      convertImage: mammoth.images.imgElement(() => Promise.resolve({ src: "" })),
    });
    parsed = ceDocxBlocks(res.value);
  } catch {
    return fail("No se ha podido leer el archivo: parece que no es un documento de Word válido.");
  }
  if (!CE.item || !CE.loaded) return;
  const tr = CE.item.translations[CE.locale];
  const blocks = parsed.blocks;
  if (parsed.title) {
    if (tr.title.trim()) blocks.unshift({ ...ceNewBlock("heading"), level: 2, text: parsed.title });
    else tr.title = parsed.title;
  }
  if (!blocks.length && !parsed.title) return fail("El documento no tiene texto que importar.");
  tr.blocks.push(...blocks);
  ceSelectLocale(CE.locale);
  ceChanged();
  const skipped = [[parsed.images, "imagen", "imágenes"], [parsed.tables, "tabla", "tablas"]].filter(x => x[0])
    .map(([n, one, many]) => `${n} ${n === 1 ? one : many}`);
  const lost = parsed.images + parsed.tables;
  const notice = lost ? [`No se ${lost === 1 ? "ha" : "han"} importado ${skipped.join(" ni ")}: ${lost === 1 ? "añádela" : "añádelas"} a mano.`] : [];
  const n = blocks.length;
  ceShowMsg(notice.length ? "warn" : "ok", `Importados ${n} ${n === 1 ? "bloque" : "bloques"} de «${file.name}». Revisa el texto y guárdalo.`, notice,
    `Importados ${n} ${n === 1 ? "bloque" : "bloques"} de Word.`);
  ceAnnounce(`Importados ${n} bloques desde Word.`);
}

function ceCopyFromEs(loc) {
  const it = CE.item;
  if (ceTrHasContent(it.translations[loc]) && !confirm(`La pestaña ${CE_LOCALE_NAMES[loc]} ya tiene contenido. ¿Reemplazarlo por una copia del texto en español?`)) return;
  it.translations[loc] = JSON.parse(JSON.stringify(it.translations.es));
  ceSelectLocale(loc);
  ceTouch();
  ceAnnounce("Texto copiado desde español");
}

// ── Menú de bloques ──
function ceToggleMenu() {
  if (CE.menuOpen) ceCloseMenu(true); else {
    CE.menuOpen = true;
    document.getElementById("ce-menu").hidden = false;
    document.getElementById("ce-add").setAttribute("aria-expanded", "true");
    const b = document.querySelector("#ce-menu button"); if (b) b.focus();
  }
}
function ceCloseMenu(refocus) {
  CE.menuOpen = false;
  const m = document.getElementById("ce-menu"), a = document.getElementById("ce-add");
  if (m) m.hidden = true;
  if (a) { a.setAttribute("aria-expanded", "false"); if (refocus) a.focus(); }
}

function ceBlocksArr() { return CE.item.translations[CE.locale].blocks; }

function ceAddBlock(type) {
  const arr = ceBlocksArr();
  arr.push(ceNewBlock(type));
  ceCloseMenu(false);
  ceRenderBlocks();
  ceChanged();
  const card = document.getElementById("ce-blocks").lastElementChild;
  card.scrollIntoView({ block: "center" });
  const first = card.querySelector("input,textarea,select,button");
  if (first) first.focus();
  ceAnnounce(`Bloque añadido: ${CE_BLOCKS[type].name}. Posición ${arr.length} de ${arr.length}.`);
}

function ceMoveBlock(i, dir) {
  const arr = ceBlocksArr(), j = i + dir;
  if (j < 0 || j >= arr.length) return;
  [arr[i], arr[j]] = [arr[j], arr[i]];
  ceRenderBlocks();
  ceChanged();
  const card = document.getElementById("ce-blocks").children[j];
  const target = card.querySelector(`[data-act="${dir < 0 ? "up" : "down"}"]:not([disabled])`) || card.querySelector(`[data-act="${dir < 0 ? "down" : "up"}"]:not([disabled])`);
  if (target) target.focus();
  ceAnnounce(`Bloque movido a la posición ${j + 1} de ${arr.length}.`);
}

function ceDupBlock(i) {
  const arr = ceBlocksArr();
  arr.splice(i + 1, 0, JSON.parse(JSON.stringify(arr[i])));
  ceRenderBlocks();
  ceChanged();
  const t = document.getElementById("ce-blocks").children[i + 1].querySelector('[data-act="dup"]'); if (t) t.focus();
  ceAnnounce("Bloque duplicado.");
}

function ceDelBlock(i) {
  const arr = ceBlocksArr(), b = arr[i];
  if (ceBlockHasContent(b) && !confirm(`¿Eliminar el bloque «${CE_BLOCKS[b.type].name}»? Perderás su contenido.`)) return;
  arr.splice(i, 1);
  ceRenderBlocks();
  ceChanged();
  const kids = document.getElementById("ce-blocks").children;
  const next = kids[Math.min(i, kids.length - 1)];
  const t = next ? next.querySelector('[data-act="del"]') : document.getElementById("ce-add");
  if (t) t.focus();
  ceAnnounce("Bloque eliminado.");
}

function ceRenderBlocks() {
  const box = document.getElementById("ce-blocks");
  const arr = ceBlocksArr();
  if (!arr.length) {
    box.replaceChildren(ceEl("div", { class: "empty", style: "padding:20px 0", text: "Todavía no hay bloques. Añade el primero con «+ Añadir bloque»." }));
    return;
  }
  box.replaceChildren(...arr.map((b, i) => {
    const def = CE_BLOCKS[b.type];
    const iconBtn = (act, cls, glyph, label, fn, disabled) => ceEl("button", { class: "btn-icon " + cls, type: "button", "data-act": act, title: label,
      "aria-label": `${label}: ${def.name} (bloque ${i + 1})`, onclick: fn, disabled }, ceEl("span", { "aria-hidden": "true", text: glyph }));
    const card = ceEl("article", { class: "ce-block", "aria-label": `Bloque ${i + 1}: ${def.name}` },
      ceEl("div", { class: "ce-block-head" },
        window.Sortable ? ceEl("button", { class: "btn-icon ce-drag", type: "button", title: "Arrastra para mover",
          "aria-label": "Arrastrar para mover el bloque" }, ceEl("span", { "aria-hidden": "true", text: "⠿" })) : null,
        ceEl("span", { class: "ce-block-name", text: `${i + 1}. ${def.name}` }),
        ceEl("div", { class: "ce-block-actions" },
          iconBtn("up", "", "↑", "Subir", () => ceMoveBlock(i, -1), i === 0),
          iconBtn("down", "", "↓", "Bajar", () => ceMoveBlock(i, 1), i === arr.length - 1),
          iconBtn("dup", "", "⧉", "Duplicar", () => ceDupBlock(i)),
          iconBtn("del", "danger", "✕", "Eliminar", () => ceDelBlock(i)))));
    if (def.note) card.append(ceEl("p", { class: "ce-help", text: def.note }));
    for (const f of def.fields) card.append(ceBlockField(b, f));
    return card;
  }));
}

function ceBlockField(block, f) {
  if (f.kind === "level") {
    const id = ceUid("lv");
    const sel = ceEl("select", { class: "form-select", id },
      ceEl("option", { value: "2", text: "Subtítulo principal (nivel 2)", selected: block[f.k] === 2 }),
      ceEl("option", { value: "3", text: "Apartado (nivel 3)", selected: block[f.k] === 3 }));
    sel.addEventListener("change", () => { block[f.k] = Number(sel.value); ceChanged(); });
    return ceEl("div", { class: "form-group" }, ceEl("label", { class: "form-label", for: id, text: f.label }), sel);
  }
  if (f.kind === "style") {
    const id = ceUid("st");
    const sel = ceEl("select", { class: "form-select", id },
      ceEl("option", { value: "bullet", text: "Con viñetas", selected: block[f.k] === "bullet" }),
      ceEl("option", { value: "number", text: "Numerada", selected: block[f.k] === "number" }));
    sel.addEventListener("change", () => { block[f.k] = sel.value; ceChanged(); });
    return ceEl("div", { class: "form-group" }, ceEl("label", { class: "form-label", for: id, text: f.label }), sel);
  }
  if (f.kind === "media") return ceMediaField({ label: f.label, kind: "image", get: () => block[f.k], set: v => { block[f.k] = v; } });
  if (f.kind === "textlist") return ceListField(block, f);
  if (f.kind === "rows") return ceRowsField(block, f);
  return ceField({ label: f.label, kind: f.kind === "area" ? "area" : "line", rows: f.rows, type: f.type === "url" ? "url" : "text",
    value: block[f.k], help: f.marks ? CE_MARKS_HELP : undefined, onInput: v => { block[f.k] = v; ceChanged(); },
    attrs: f.kind === "short" ? { maxlength: 80 } : undefined });
}

function ceListField(block, f) {
  const wrap = ceEl("fieldset", { class: "ce-subrow" });
  const render = (focusIdx) => {
    const items = block[f.k];
    ceFill(wrap, ceEl("legend", { text: f.label }),
      f.marks ? ceEl("span", { class: "ce-help", text: CE_MARKS_HELP }) : null,
      ...items.map((val, i) => {
        const g = ceField({ label: `${f.itemName} ${i + 1}`, kind: "area", rows: 2, value: val, onInput: v => { block[f.k][i] = v; ceChanged(); } });
        return ceEl("div", { class: "ce-listrow" }, g,
          ceEl("button", { class: "btn-icon danger", type: "button", style: "margin-top:20px;width:32px;height:32px", title: "Quitar",
            "aria-label": `Quitar ${f.itemName.toLowerCase()} ${i + 1}`, onclick: () => { block[f.k].splice(i, 1); render(-1); ceChanged(); } }, ceEl("span", { "aria-hidden": "true", text: "✕" })));
      }),
      ceEl("div", {}, ceEl("button", { class: "btn-add-section", type: "button", "data-add": "1", text: f.addLabel, disabled: items.length >= 50,
        onclick: () => { block[f.k].push(""); render(block[f.k].length - 1); ceChanged(); } })));
    if (focusIdx >= 0) { const t = wrap.querySelectorAll("textarea")[focusIdx]; if (t) t.focus(); }
    else if (focusIdx === -1) { const t = wrap.querySelector("[data-add]"); if (t) t.focus(); }
  };
  render(-2);
  return wrap;
}

function ceRowsField(block, f) {
  const wrap = ceEl("fieldset", { class: "ce-subrow" });
  const render = (focusIdx) => {
    const rows = block[f.k];
    ceFill(wrap, ceEl("legend", { text: f.label }),
      ...rows.map((row, i) => ceEl("fieldset", { class: "ce-subrow" },
        ceEl("legend", { text: `${f.rowName} ${i + 1}` }),
        ...f.cols.map(c => ceField({ label: c.label, kind: c.kind === "area" ? "area" : "line", rows: c.rows, type: c.type === "url" ? "url" : "text",
          value: row[c.k], help: c.marks ? CE_MARKS_HELP : undefined, onInput: v => { row[c.k] = v; ceChanged(); },
          attrs: c.kind === "short" ? { maxlength: 80 } : undefined })),
        ceEl("div", {}, ceEl("button", { class: "btn-danger", type: "button", text: `Quitar ${f.rowName.toLowerCase()} ${i + 1}`,
          onclick: () => { block[f.k].splice(i, 1); render(-1); ceChanged(); } })))),
      ceEl("div", {}, ceEl("button", { class: "btn-add-section", type: "button", "data-add": "1", text: f.addLabel, disabled: f.max ? rows.length >= f.max : rows.length >= 50,
        onclick: () => { block[f.k].push(ceEmptyRow(f.cols)); render(block[f.k].length - 1); ceChanged(); } })),
      f.max ? ceEl("span", { class: "ce-help", text: `Máximo ${f.max}.` }) : null);
    if (focusIdx >= 0) { const t = wrap.querySelectorAll(".ce-subrow")[focusIdx]; const i = t && t.querySelector("input,textarea"); if (i) i.focus(); }
    else if (focusIdx === -1) { const t = wrap.querySelector("[data-add]:not([disabled])"); if (t) t.focus(); }
  };
  render(-2);
  return wrap;
}

// ── Subidor de imágenes y PDF ──
async function ceLoadPdfMeta() {
  const p = CE.item && CE.item.pdf_src;
  if (!p || !p.startsWith("/media/") || CE.mediaMeta[p]) return;
  try {
    const res = await ceFetch("media_list", { query: { kind: "pdf" } });
    for (const m of res.data || []) CE.mediaMeta[m.url] = m;
    if (CE.item && CE.item.pdf_src === p && CE.mediaMeta[p]) { const card = document.getElementById("ce-pdf-card"); if (card && card.refreshMedia) card.refreshMedia(); }
  } catch { /* sólo se pierde el nombre del archivo */ }
}

function ceMediaField({ label, kind, get, set, help }) {
  const wrap = ceEl("div", { class: "ce-media" });
  const isPdf = kind === "pdf";
  const input = ceEl("input", { type: "file", class: "sr-only", tabindex: "-1", "aria-hidden": "true",
    accept: isPdf ? "application/pdf,.pdf" : "image/jpeg,image/png,image/webp,image/gif,.jpg,.jpeg,.png,.webp,.gif" });
  const errEl = ceEl("p", { class: "ce-err", role: "alert", hidden: true });
  const progWrap = ceEl("div", { hidden: true },
    ceEl("div", { class: "ce-progress", role: "progressbar", "aria-label": "Progreso de la subida", "aria-valuemin": "0", "aria-valuemax": "100", "aria-valuenow": "0" }, ceEl("div")),
    ceEl("span", { class: "ce-help", text: "Subiendo…" }));
  const preview = ceEl("div", { class: "ce-media-preview" });
  const actions = ceEl("div", { class: "ce-media-actions" });
  let busy = false;

  const render = () => {
    const v = get();
    const meta = CE.mediaMeta[v];
    if (isPdf) {
      preview.replaceChildren(v
        ? ceEl("div", {}, ceEl("strong", { text: meta ? meta.name : v.split("/").pop() }),
          ceEl("div", { class: "ce-help", text: meta ? ceBytes(meta.size) : "PDF cargado" }))
        : ceEl("div", { class: "ce-help", text: "Todavía no hay ningún PDF." }));
    } else {
      preview.replaceChildren(v
        ? ceEl("img", { class: "ce-media-img", src: ceMediaSrc(v), alt: "Vista previa: " + label })
        : ceEl("div", { class: "ce-media-empty", text: "Sin imagen" }));
    }
    ceFill(actions, 
      ceEl("button", { class: "btn-edit", type: "button", disabled: busy, text: isPdf ? (v ? "Cambiar PDF" : "Subir PDF") : (v ? "Subir otra imagen" : "Subir imagen"), onclick: () => input.click() }),
      isPdf ? null : ceEl("button", { class: "btn-edit", type: "button", disabled: busy, text: "Elegir de la biblioteca", onclick: () => ceOpenLibrary(m => pick(m)) }),
      v ? ceEl("button", { class: "btn-edit", type: "button", disabled: busy, text: isPdf ? "Quitar PDF" : "Quitar imagen", onclick: () => { set(""); render(); ceChanged(); } }) : null);
  };
  const pick = (media) => { CE.mediaMeta[media.url] = media; set(media.url); errEl.hidden = true; render(); ceChanged(); };
  const setProgress = (p) => {
    const pct = Math.round(p * 100);
    const bar = progWrap.querySelector(".ce-progress");
    bar.setAttribute("aria-valuenow", String(pct));
    bar.firstChild.style.width = pct + "%";
    progWrap.querySelector("span").textContent = `Subiendo… ${pct} %`;
  };
  input.addEventListener("change", async () => {
    const file = input.files && input.files[0];
    input.value = "";
    if (!file) return;
    busy = true; CE.uploads++; errEl.hidden = true; progWrap.hidden = false; setProgress(0); render();
    try { pick(await ceUpload(file, kind, setProgress)); }
    catch (e) { errEl.textContent = (e.errors || ["No se ha podido subir el archivo."]).join(" "); errEl.hidden = false; }
    finally { busy = false; CE.uploads--; progWrap.hidden = true; render(); }
  });
  wrap.refreshMedia = render;
  wrap.append(ceEl("span", { class: "form-label", text: label }), preview, actions, progWrap, errEl, input,
    help ? ceEl("span", { class: "ce-help", text: help }) : null,
    ceEl("span", { class: "ce-help", text: isPdf ? "Formato PDF, máximo 40 MB." : "JPG, PNG, WebP o GIF, máximo 8 MB. Las imágenes muy anchas se reducen solas." }));
  render();
  // Para refrescar desde fuera (nombre del PDF).
  const card = wrap;
  queueMicrotask(() => { const c = wrap.closest(".ce-card"); if (c) c.refreshMedia = card.refreshMedia; });
  return wrap;
}

// ── Biblioteca de imágenes ──
async function ceOpenLibrary(onPick) {
  const grid = ceEl("div", { class: "ce-lib-grid" }, ceEl("div", { class: "empty", text: "Cargando imágenes…" }));
  const overlay = ceEl("div", { class: "modal-overlay ce-lib-overlay" });
  const modal = ceEl("div", { class: "modal", role: "dialog", "aria-modal": "true", "aria-labelledby": "ce-lib-title", style: "max-width:860px" },
    ceEl("div", { class: "modal-header" }, ceEl("span", { class: "modal-title", id: "ce-lib-title", text: "Biblioteca de imágenes" }),
      ceEl("button", { class: "btn-close", type: "button", "aria-label": "Cerrar la biblioteca", title: "Cerrar", onclick: () => close(), text: "✕" })),
    ceEl("div", { class: "modal-body" }, ceEl("p", { class: "ce-help", style: "margin-bottom:12px", text: "Elige una de las imágenes que ya se han subido." }), grid));
  overlay.append(modal);
  document.body.append(overlay);
  let layer;
  const close = () => { cePopLayer(layer); overlay.remove(); };
  layer = cePushLayer(overlay, modal, () => close());
  modal.querySelector("button").focus();
  try {
    const res = await ceFetch("media_list", { query: { kind: "image" } });
    const items = res.data || [];
    if (!items.length) { grid.replaceChildren(ceEl("div", { class: "empty", text: "Todavía no hay imágenes subidas. Sube la primera desde el editor." })); return; }
    grid.replaceChildren(...items.map(m => ceEl("button", { class: "ce-lib-item", type: "button", onclick: () => { close(); onPick(m); } },
      ceEl("img", { src: "api.php?action=media_raw&h=" + encodeURIComponent(m.hash) + "&_csrf=" + encodeURIComponent(CSRF), alt: "", loading: "lazy" }),
      ceEl("span", { text: `${m.name || "Imagen"}${m.width ? ` · ${m.width}×${m.height}` : ""}` }))));
    const first = grid.querySelector("button"); if (first) first.focus();
  } catch (e) { grid.replaceChildren(ceEl("div", { class: "ce-err", role: "alert", text: e.errors.join(" ") })); }
}

// ─── Historial de versiones ──────────────────────────────────────────────────
function ceVersionStamp(v) {
  const m = /(\d{2}:\d{2})/.exec(String(v.replaced_at).split(/[ T]/)[1] || "");
  return ceDate(v.replaced_at) + (m ? " " + m[1] : "");
}

async function ceRestoreVersion(v, close) {
  if (!confirm("¿Cargar esta versión en el editor? Sustituye lo que ves ahora y no se guarda hasta que pulses Guardar o Publicar.")) return;
  let res;
  try { res = await ceFetch("content_version_get", { query: { id: v.id } }); }
  catch (e) { alert(e.errors.join(" ")); return; }
  close();
  // The version brings the content; the item keeps the identity and status it has now.
  const keep = { id: CE.item.id, status: CE.item.status };
  CE.item = ceNormItem({ ...res.data, ...keep });
  ceBuild();
  ceTouch();
  ceShowMsg("ok", `Versión del ${ceVersionStamp(v)} cargada. Revisa el contenido y guárdalo para aplicarla.`, []);
}

async function ceOpenHistory() {
  // One version per row (not the library's multi-column grid, where rows overlapped).
  const list = ceEl("div", { class: "ce-hist-list" }, ceEl("div", { class: "empty", text: "Cargando versiones…" }));
  const overlay = ceEl("div", { class: "modal-overlay ce-lib-overlay" });
  const modal = ceEl("div", { class: "modal", role: "dialog", "aria-modal": "true", "aria-labelledby": "ce-hist-title", style: "max-width:640px" },
    ceEl("div", { class: "modal-header" }, ceEl("span", { class: "modal-title", id: "ce-hist-title", text: "Historial de versiones" }),
      ceEl("button", { class: "btn-close", type: "button", "aria-label": "Cerrar el historial", title: "Cerrar", onclick: () => close(), text: "✕" })),
    ceEl("div", { class: "modal-body" }, ceEl("p", { class: "ce-help", style: "margin-bottom:12px", text: "Cada vez que guardas se conserva la versión anterior. Se guardan las 30 últimas." }), list));
  overlay.append(modal);
  document.body.append(overlay);
  let layer;
  const close = () => { cePopLayer(layer); overlay.remove(); };
  layer = cePushLayer(overlay, modal, () => close());
  modal.querySelector("button").focus();
  try {
    const res = await ceFetch("content_versions", { query: { id: CE.item.id } });
    const versions = res.data || [];
    if (!versions.length) { list.replaceChildren(ceEl("div", { class: "empty", text: "Todavía no hay versiones anteriores: se crean al guardar cambios." })); return; }
    list.replaceChildren(...versions.map(v => ceEl("div", { class: "ce-version", style: "display:flex;gap:12px;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border, #e5e5e5)" },
      ceEl("div", {},
        ceEl("div", { text: [ceVersionStamp(v), v.status === "published" ? "Publicado" : "Borrador", v.saved_by].filter(Boolean).join(" · ") }),
        ceEl("div", { class: "ce-help", text: v.title || "Sin título" })),
      ceEl("button", { class: "btn-edit", type: "button", "data-version": String(v.id), text: "Restaurar", onclick: () => ceRestoreVersion(v, close) }))));
    const first = list.querySelector("button"); if (first) first.focus();
  } catch (e) { list.replaceChildren(ceEl("div", { class: "ce-err", role: "alert", text: e.errors.join(" ") })); }
}

// ─── Keep the open section across a reload ───────────────────────────────────
// Refreshing used to drop you back on the dashboard. While responses are coming
// in you refresh rather than navigate, so losing the section every time is the
// difference between watching a number and hunting for it.
//
// The section lives in the URL hash: it survives a reload, back and forward
// work, and two tabs can sit on different sections. replaceState keeps it out
// of the history stack, so Back still leaves the panel instead of walking the
// sections you visited.
document.querySelectorAll(".nav-item").forEach(el => {
  el.addEventListener("click", () => {
    history.replaceState(null, "", "#" + el.dataset.section);
  });
});

// Restore by clicking the nav item rather than re-opening the section here:
// both click handlers above already know how to open one, including the lazy
// grid init, and a copy of that logic would drift from them.
//
// This runs last on purpose — the handlers must be registered before the click.
(function restoreSectionFromHash() {
  const sec = location.hash.slice(1);
  // The hash is whatever is in the address bar: anything but a plain section
  // name is ignored, so a crafted value cannot throw inside querySelector and
  // take the whole panel down on load.
  if (!/^[a-z]+$/.test(sec) || sec === "dashboard") return;

  const el = document.querySelector('.nav-item[data-section="' + sec + '"]');
  if (el) el.click();
})();
</script>
</body>
</html>
