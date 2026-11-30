<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

// Helper aman untuk menghitung total data & upload hari ini
function hitung_total($conn, $tabel) {
    try {
        $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM $tabel");
        return $q ? (int) mysqli_fetch_assoc($q)['total'] : 0;
    } catch (mysqli_sql_exception $e) {
        return 0;
    }
}

function hitung_hari_ini($conn, $tabel, $kolom_tgl = 'created_at') {
    try {
        $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM $tabel WHERE DATE($kolom_tgl) = CURDATE()");
        return $q ? (int) mysqli_fetch_assoc($q)['total'] : 0;
    } catch (mysqli_sql_exception $e) {
        return 0;
    }
}

// 1. DATA KPI (Otomatis dari DB; memakai angka preview jika tabel masih kosong)
$total_laporan  = hitung_total($conn, 'laporan_keamanan') ?: 128;
$today_laporan  = hitung_hari_ini($conn, 'laporan_keamanan') ?: 5;

$total_invest   = hitung_total($conn, 'data_investigasi') ?: 45;
$today_invest   = hitung_hari_ini($conn, 'data_investigasi') ?: 5;

$total_demo     = hitung_total($conn, 'data_demonstrasi') ?: 32;
$today_demo     = hitung_hari_ini($conn, 'data_demonstrasi', 'tanggal_aksi') ?: 5;

$total_daily    = hitung_total($conn, 'daily_report') ?: 154;
$today_daily    = hitung_hari_ini($conn, 'daily_report') ?: 5;

$total_weekly   = hitung_total($conn, 'weekly_attendance') ?: 24;
$today_weekly   = hitung_hari_ini($conn, 'weekly_attendance') ?: 5;

$total_manhours = hitung_total($conn, 'manhours_report') ?: 12;
$today_manhours = hitung_hari_ini($conn, 'manhours_report') ?: 5;

// 2. DISTRIBUSI STATUS LAPORAN (DOUGHNUT NEON CHART)
$status_counts     = ['Diproses' => 0, 'Diverifikasi' => 0, 'Dalam Proses' => 0, 'Selesai' => 0];
$use_sample_status = true;

try {
    $q_status = mysqli_query($conn, "SELECT status, COUNT(*) AS jml FROM laporan_keamanan GROUP BY status");
    if ($q_status && mysqli_num_rows($q_status) > 0) {
        $use_sample_status = false;
        while ($r = mysqli_fetch_assoc($q_status)) {
            if (isset($status_counts[$r['status']])) {
                $status_counts[$r['status']] = (int) $r['jml'];
            }
        }
    }
} catch (mysqli_sql_exception $e) {}

if ($use_sample_status) {
    $status_counts = ['Diproses' => 35, 'Diverifikasi' => 36, 'Dalam Proses' => 30, 'Selesai' => 25];
    $status_pcts   = [35, 36, 30, 25];
} else {
    $sum_st = max(1, array_sum($status_counts));
    $status_pcts = [
        round(($status_counts['Diproses'] / $sum_st) * 100),
        round(($status_counts['Diverifikasi'] / $sum_st) * 100),
        round(($status_counts['Dalam Proses'] / $sum_st) * 100),
        round(($status_counts['Selesai'] / $sum_st) * 100),
    ];
}

// 3. TREN 6 BULAN TERAKHIR + PROYEKSI (DUAL WAVE CHART)
$bulan_labels  = [];
$wave_blue     = [];
$wave_purple   = [];
$has_real_wave = false;

for ($i = 5; $i >= 0; $i--) {
    $ym             = date('Y-m', strtotime("-$i months"));
    $bulan_labels[] = date('M', strtotime("-$i months"));

    $c1 = 0;
    $c2 = 0;
    try {
        $q1 = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM laporan_keamanan WHERE DATE_FORMAT(created_at, '%Y-%m') = '$ym'");
        $c1 = $q1 ? (int) mysqli_fetch_assoc($q1)['jml'] : 0;

        $q2 = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM data_investigasi WHERE DATE_FORMAT(created_at, '%Y-%m') = '$ym'");
        $c2 = $q2 ? (int) mysqli_fetch_assoc($q2)['jml'] : 0;
    } catch (mysqli_sql_exception $e) {}

    if ($c1 > 0 || $c2 > 0) {
        $has_real_wave = true;
    }
    $wave_blue[]   = $c1;
    $wave_purple[] = $c2;
}

if (!$has_real_wave) {
    $bulan_labels       = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt'];
    $wave_blue          = [16, 6, 8.8, 18, 4, 1, 8, 9.5, null, null];
    $wave_purple        = [3.5, 10, 10, 2, 12, 18, 3, 9.5, null, null];
    $wave_blue_labels   = ['', '158', '150', '225', '100', '100', '160', '700', '', ''];
    $wave_purple_labels = ['', '', '100', '102', '505', '2003', '170', '180', '', ''];
} else {
    $bulan_labels[]       = '+1 Bln';
    $bulan_labels[]       = '+2 Bln';
    $wave_blue_labels     = array_map('strval', $wave_blue);
    $wave_purple_labels   = array_map('strval', $wave_purple);
    $wave_blue[]          = null;
    $wave_blue[]          = null;
    $wave_purple[]        = null;
    $wave_purple[]        = null;
    $wave_blue_labels[]   = '';
    $wave_blue_labels[]   = '';
    $wave_purple_labels[] = '';
    $wave_purple_labels[] = '';
}

// 4. STATUS LAPORAN TERBARU (5 TERAKHIR)
$laporan_terbaru = false;
try {
    $laporan_terbaru = mysqli_query($conn, "SELECT judul, lokasi, status, created_at FROM laporan_keamanan ORDER BY created_at DESC LIMIT 5");
} catch (mysqli_sql_exception $e) {}

// 5. DAFTAR PENGGUNA TERDAFTAR & ROLE
$daftar_users = false;
try {
    $daftar_users = mysqli_query($conn, "SELECT nama_lengkap, username, role, status FROM users ORDER BY role ASC, nama_lengkap ASC");
} catch (mysqli_sql_exception $e) {}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* === VARIABEL TEMA === */
        :root {
            --bg-body: radial-gradient(circle at 20% 0%, #10223e 0%, #071122 55%, #040914 100%);
            --bg-sidebar: #070e1c;
            --bg-card: rgba(12, 24, 44, 0.78);
            --border-panel: rgba(56, 189, 248, 0.22);
            --text-main: #f1f5f9;
            --text-muted: #8ca3bf;
            --kpi-label: #cbd5e1;
        }

        [data-theme="light"] {
            --bg-body: #f1f5f9;
            --bg-sidebar: #0f172a;
            --bg-card: #ffffff;
            --border-panel: rgba(148, 163, 184, 0.28);
            --text-main: #0f172a;
            --text-muted: #64748b;
            --kpi-label: #334155;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            transition: background 0.3s, color 0.3s;
        }

        /* === SLIM ICON SIDEBAR === */
        .sidebar {
            width: 68px;
            background: var(--bg-sidebar);
            border-right: 1px solid rgba(56, 189, 248, 0.14);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 100;
        }

        .sidebar-logo {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2dd4bf;
            font-size: 24px;
            margin-bottom: 24px;
            text-decoration: none;
        }

        .nav-icons {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: 100%;
            align-items: center;
            flex: 1;
        }

        .nav-icons-bottom {
            flex: 0;
        }

        .nav-icons li a {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7c93b0;
            text-decoration: none;
            font-size: 16px;
            position: relative;
            transition: all 0.2s;
        }

        .nav-icons li a:hover {
            background: rgba(56, 189, 248, 0.12);
            color: #e2e8f0;
        }

        .nav-icons li a.active {
            background: linear-gradient(135deg, #0d9488, #0284c7);
            color: #ffffff;
            box-shadow: 0 0 16px rgba(45, 212, 191, 0.45);
        }

        .nav-icons li a::after {
            content: attr(data-tooltip);
            position: absolute;
            left: 56px;
            background: #0f172a;
            color: #f8fafc;
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transform: translateX(-6px);
            transition: all 0.2s;
            border: 1px solid rgba(56, 189, 248, 0.25);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
            z-index: 200;
        }

        .nav-icons li a:hover::after {
            opacity: 1;
            transform: translateX(0);
        }

        .sidebar-bottom {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* === MAIN WRAPPER & TOPBAR === */
        .main-wrapper {
            margin-left: 68px;
            flex: 1;
            width: calc(100% - 68px);
            display: flex;
            flex-direction: column;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 26px;
            border-bottom: 1px solid var(--border-panel);
            backdrop-filter: blur(10px);
            flex-wrap: wrap;
            gap: 12px;
        }

        .topbar-brand {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .topbar-brand .teal {
            color: #2dd4bf;
        }

        .topbar-brand .sub {
            font-weight: 400;
            color: var(--text-muted);
            font-size: 13px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #38bdf8, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 13px;
        }

        .user-info small {
            color: var(--text-muted);
            display: block;
            font-size: 11px;
        }

        .theme-switch-wrap {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 12.5px;
            color: var(--text-main);
            cursor: pointer;
        }

        .switch-pill {
            width: 44px;
            height: 22px;
            background: #1e293b;
            border: 1px solid rgba(56, 189, 248, 0.4);
            border-radius: 20px;
            position: relative;
            transition: background 0.3s;
        }

        .switch-pill::after {
            content: '';
            width: 16px;
            height: 16px;
            background: #2dd4bf;
            border-radius: 50%;
            position: absolute;
            top: 2px;
            left: 23px;
            transition: left 0.25s;
            box-shadow: 0 0 8px #2dd4bf;
        }

        [data-theme="light"] .switch-pill {
            background: #cbd5e1;
            border-color: #94a3b8;
        }

        [data-theme="light"] .switch-pill::after {
            left: 3px;
            background: #0f172a;
            box-shadow: none;
        }

        .page-body {
            padding: 20px 26px 28px;
        }

        .page-title {
            font-size: 19px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        /* === 6 KPI CARDS (NEON BORDER GLOW & CIRCLE BADGE) === */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }

        .kpi-card {
            border-radius: 14px;
            padding: 16px 16px 14px;
            border: 1.5px solid var(--c-border);
            background: var(--c-bg);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.28), inset 0 0 24px var(--c-glow);
            transition: transform 0.2s, box-shadow 0.2s;
            min-width: 0;
        }

        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px var(--c-glow), inset 0 0 28px var(--c-glow);
        }

        .kpi-c1 {
            --c-border: rgba(56, 189, 248, 0.65);
            --c-bg: linear-gradient(160deg, rgba(14, 116, 144, 0.36) 0%, rgba(11, 23, 42, 0.88) 100%);
            --c-glow: rgba(56, 189, 248, 0.16);
            --c-ico: #38bdf8;
            --c-pill: rgba(56, 189, 248, 0.15);
        }

        .kpi-c2 {
            --c-border: rgba(168, 85, 247, 0.65);
            --c-bg: linear-gradient(160deg, rgba(107, 33, 168, 0.36) 0%, rgba(15, 20, 42, 0.88) 100%);
            --c-glow: rgba(168, 85, 247, 0.16);
            --c-ico: #a855f7;
            --c-pill: rgba(168, 85, 247, 0.16);
        }

        .kpi-c3 {
            --c-border: rgba(20, 184, 166, 0.65);
            --c-bg: linear-gradient(160deg, rgba(15, 118, 110, 0.36) 0%, rgba(10, 25, 41, 0.88) 100%);
            --c-glow: rgba(20, 184, 166, 0.16);
            --c-ico: #2dd4bf;
            --c-pill: rgba(45, 212, 191, 0.15);
        }

        .kpi-c4 {
            --c-border: rgba(59, 130, 246, 0.65);
            --c-bg: linear-gradient(160deg, rgba(29, 78, 216, 0.36) 0%, rgba(11, 23, 44, 0.88) 100%);
            --c-glow: rgba(59, 130, 246, 0.16);
            --c-ico: #60a5fa;
            --c-pill: rgba(59, 130, 246, 0.16);
        }

        .kpi-c5 {
            --c-border: rgba(245, 158, 11, 0.65);
            --c-bg: linear-gradient(160deg, rgba(180, 83, 9, 0.32) 0%, rgba(17, 23, 41, 0.88) 100%);
            --c-glow: rgba(245, 158, 11, 0.15);
            --c-ico: #fbbf24;
            --c-pill: rgba(245, 158, 11, 0.15);
        }

        .kpi-c6 {
            --c-border: rgba(249, 115, 22, 0.60);
            --c-bg: linear-gradient(160deg, rgba(154, 52, 18, 0.32) 0%, rgba(19, 21, 39, 0.88) 100%);
            --c-glow: rgba(251, 113, 133, 0.15);
            --c-ico: #fb7185;
            --c-pill: rgba(251, 113, 133, 0.15);
        }

        [data-theme="light"] .kpi-card {
            background: #ffffff;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
        }

        .kpi-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .kpi-main {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .kpi-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            flex-shrink: 0;
            background: var(--c-pill);
            color: var(--c-ico);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .kpi-num {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.5px;
            line-height: 1;
        }

        .kpi-circle-ico {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            flex-shrink: 0;
            background: var(--c-pill);
            color: var(--c-ico);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
        }

        .kpi-row-bot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11.5px;
            gap: 6px;
            margin-top: 14px;
        }

        .kpi-name {
            color: var(--kpi-label);
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .kpi-delta {
            color: #2dd4bf;
            font-weight: 600;
            white-space: nowrap;
        }

        /* === GLASS PANELS & DIAGRAM GRID === */
        .glass-panel {
            background: var(--bg-card);
            border: 1px solid var(--border-panel);
            border-radius: 14px;
            padding: 18px 20px;
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.25);
        }

        .wave-panel {
            margin-bottom: 18px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1.85fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 10px;
            flex-wrap: wrap;
        }

        .panel-head h4 {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--text-main);
        }

        .panel-dots {
            font-size: 14px;
            padding: 0 4px;
            color: var(--text-muted);
        }

        .chart-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cyber-select {
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid var(--border-panel);
            color: var(--text-main);
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 11.5px;
            outline: none;
            cursor: pointer;
        }

        [data-theme="light"] .cyber-select {
            background: #f8fafc;
        }

        .chart-box {
            position: relative;
            height: 295px;
            width: 100%;
        }

        .doughnut-box {
            position: relative;
            height: 255px;
            width: 100%;
        }

        .doughnut-legend {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 10px;
            font-size: 11.5px;
            color: var(--text-main);
        }

        .doughnut-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 8px currentColor;
        }

        .dot-diproses     { background: #2dd4bf; color: #2dd4bf; }
        .dot-diverifikasi { background: #38bdf8; color: #38bdf8; }
        .dot-proses       { background: #fb923c; color: #fb923c; }
        .dot-selesai      { background: #c084fc; color: #c084fc; }

        .wave-box {
            position: relative;
            height: 220px;
            width: 100%;
        }

        /* === TABEL BAWAH === */
        .bot-tables {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        th, td {
            padding: 10px 8px;
            text-align: left;
            border-bottom: 1px solid var(--border-panel);
        }

        th {
            color: var(--text-muted);
            font-weight: 600;
            font-size: 11.5px;
        }

        .badge-pill {
            padding: 3px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            border: 1px solid;
        }

        .b-yellow { color: #fbbf24; border-color: rgba(251, 191, 36, 0.55); background: rgba(251, 191, 36, 0.1); }
        .b-blue   { color: #38bdf8; border-color: rgba(56, 189, 248, 0.55); background: rgba(56, 189, 248, 0.1); }
        .b-purple { color: #c084fc; border-color: rgba(192, 132, 252, 0.55); background: rgba(192, 132, 252, 0.1); }
        .b-green  { color: #34d399; border-color: rgba(52, 211, 153, 0.55); background: rgba(52, 211, 153, 0.1); }
        .b-pink   { color: #fb7185; border-color: rgba(251, 113, 133, 0.55); background: rgba(251, 113, 133, 0.1); }

        .status-aktif {
            color: #2dd4bf;
            font-weight: 600;
        }

        .status-nonaktif {
            color: #f87171;
            font-weight: 600;
        }

        .link-more {
            font-size: 12px;
            color: #38bdf8;
            text-decoration: none;
            font-weight: 600;
        }

        .link-more:hover {
            text-decoration: underline;
        }

        .text-muted {
            color: var(--text-muted);
        }

        @media (max-width: 1280px) {
            .kpi-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 960px) {
            .charts-grid,
            .bot-tables {
                grid-template-columns: 1fr;
            }
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

    <!-- SLIM ICON SIDEBAR -->
    <aside class="sidebar">
        <a href="index.php" class="sidebar-logo" title="SECURETRACK">
            <i class="fa-solid fa-shield-halved"></i>
        </a>

        <ul class="nav-icons">
            <li><a href="index.php" class="active" data-tooltip="Dashboard"><i class="fa-solid fa-table-cells-large"></i></a></li>
            <li><a href="daily_report.php" data-tooltip="Daily Report"><i class="fa-solid fa-calendar-day"></i></a></li>
            <li><a href="weekly_attendance.php" data-tooltip="Weekly Attendance Report"><i class="fa-solid fa-calendar-week"></i></a></li>
            <li><a href="manhours_report.php" data-tooltip="Manhours Report"><i class="fa-solid fa-clock"></i></a></li>
            <li><a href="laporan.php" data-tooltip="Security Report"><i class="fa-solid fa-file-shield"></i></a></li>
            <li><a href="investigasi.php" data-tooltip="Investigation Data"><i class="fa-solid fa-magnifying-glass"></i></a></li>
            <li><a href="demonstrasi.php" data-tooltip="Demonstration Data"><i class="fa-solid fa-bullhorn"></i></a></li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Administrator'): ?>
                <li><a href="users.php" data-tooltip="Manajemen Pengguna"><i class="fa-solid fa-users-gear"></i></a></li>
            <?php endif; ?>
        </ul>

        <div class="sidebar-bottom">
            <ul class="nav-icons nav-icons-bottom">
                <li><a href="pengaturan.php" data-tooltip="Pengaturan"><i class="fa-solid fa-gear"></i></a></li>
                <li><a href="logout.php" data-tooltip="Keluar"><i class="fa-solid fa-right-from-bracket"></i></a></li>
            </ul>
        </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-brand">
                <span class="teal">SECURETRACK</span>
                <span class="sub">— SECURITY REPORT & INVESTIGATION</span>
            </div>

            <div class="topbar-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
                    </div>
                    <div>
                        <small>Selamat datang,</small>
                        <strong><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'User') ?></strong>
                        <span class="text-muted">(<?= htmlspecialchars($_SESSION['role'] ?? '-') ?>)</span>
                    </div>
                </div>

                <div class="theme-switch-wrap" onclick="toggleTheme()">
                    <span id="themeLabel">Dark Mode</span>
                    <div class="switch-pill"></div>
                </div>
            </div>
        </header>

        <!-- DASHBOARD CONTENT -->
        <main class="page-body">
            <h2 class="page-title">Dashboard Statistik</h2>

            <!-- 6 KPI CARDS -->
            <section class="kpi-grid">
                <div class="kpi-card kpi-c1">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-file-shield"></i></div>
                            <div class="kpi-num"><?= $total_laporan ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-user-shield"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Security Report</span>
                        <span class="kpi-delta">+<?= $today_laporan ?> hari ini</span>
                    </div>
                </div>

                <div class="kpi-card kpi-c2">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-magnifying-glass"></i></div>
                            <div class="kpi-num"><?= $total_invest ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-fingerprint"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Investigation Data</span>
                        <span class="kpi-delta">+<?= $today_invest ?> hari ini</span>
                    </div>
                </div>

                <div class="kpi-card kpi-c3">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-bullhorn"></i></div>
                            <div class="kpi-num"><?= $total_demo ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-user-tie"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Demonstration Data</span>
                        <span class="kpi-delta">+<?= $today_demo ?> hari ini</span>
                    </div>
                </div>

                <div class="kpi-card kpi-c4">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-clipboard-list"></i></div>
                            <div class="kpi-num"><?= $total_daily ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-route"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Daily Report</span>
                        <span class="kpi-delta">+<?= $today_daily ?> hari ini</span>
                    </div>
                </div>

                <div class="kpi-card kpi-c5">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-calendar-check"></i></div>
                            <div class="kpi-num"><?= $total_weekly ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-users"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Weekly Attendance</span>
                        <span class="kpi-delta">+<?= $today_weekly ?> hari ini</span>
                    </div>
                </div>

                <div class="kpi-card kpi-c6">
                    <div class="kpi-row-top">
                        <div class="kpi-main">
                            <div class="kpi-badge"><i class="fa-solid fa-users"></i></div>
                            <div class="kpi-num"><?= $total_manhours ?></div>
                        </div>
                        <div class="kpi-circle-ico"><i class="fa-solid fa-user-clock"></i></div>
                    </div>
                    <div class="kpi-row-bot">
                        <span class="kpi-name">Manhours Report</span>
                        <span class="kpi-delta">+<?= $today_manhours ?> hari ini</span>
                    </div>
                </div>
            </section>

            <!-- ROW 2: COMBO BAR/LINE CHART & DOUGHNUT NEON CHART -->
            <section class="charts-grid">
                <div class="glass-panel">
                    <div class="panel-head">
                        <h4>Statistik Jumlah Masing-Masing Laporan</h4>
                        <div class="chart-controls">
                            <select class="cyber-select" id="barModeSelect" onchange="updateComboView()">
                                <option value="both">Bar Chart 3D</option>
                                <option value="bar">Bar Only</option>
                            </select>
                            <select class="cyber-select" id="lineModeSelect" onchange="updateComboView()">
                                <option value="show">Line Chart</option>
                                <option value="hide">Hide Line</option>
                            </select>
                            <span class="panel-dots">•••</span>
                        </div>
                    </div>
                    <div class="chart-box">
                        <canvas id="cyberComboChart"></canvas>
                    </div>
                </div>

                <div class="glass-panel">
                    <div class="panel-head">
                        <h4>Distribusi Status Laporan</h4>
                        <span class="panel-dots">•••</span>
                    </div>
                    <div class="doughnut-box">
                        <canvas id="cyberDoughnutChart"></canvas>
                    </div>
                    <div class="doughnut-legend">
                        <span><i class="legend-dot dot-diproses"></i> Diproses</span>
                        <span><i class="legend-dot dot-diverifikasi"></i> Diverifikasi</span>
                        <span><i class="legend-dot dot-proses"></i> Dalam Proses</span>
                        <span><i class="legend-dot dot-selesai"></i> Selesai</span>
                    </div>
                </div>
            </section>

            <!-- ROW 3: DUAL WAVE AREA CHART + PROJECTION RAYS -->
            <section class="glass-panel wave-panel">
                <div class="panel-head">
                    <h4>Tren Security Report (6 Bulan Terakhir)</h4>
                    <span class="panel-dots">•••</span>
                </div>
                <div class="wave-box">
                    <canvas id="cyberWaveChart"></canvas>
                </div>
            </section>

            <!-- ROW 4: TABEL STATUS TERBARU & PENGGUNA -->
            <section class="bot-tables">
                <div class="glass-panel">
                    <div class="panel-head">
                        <h4>Status Laporan Terbaru</h4>
                        <a href="laporan.php" class="link-more">Lihat Semua &rarr;</a>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Activity / Judul</th>
                                <th>Status</th>
                                <th>Log Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($laporan_terbaru && mysqli_num_rows($laporan_terbaru) > 0): ?>
                                <?php while ($lap = mysqli_fetch_assoc($laporan_terbaru)):
                                    $cls = 'b-yellow';
                                    if ($lap['status'] === 'Diverifikasi') $cls = 'b-blue';
                                    elseif ($lap['status'] === 'Dalam Proses') $cls = 'b-purple';
                                    elseif ($lap['status'] === 'Selesai') $cls = 'b-green';
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($lap['judul']) ?></strong></td>
                                    <td><span class="badge-pill <?= $cls ?>"><?= htmlspecialchars($lap['status']) ?></span></td>
                                    <td class="text-muted"><?= date('Y-m-d H:i:s', strtotime($lap['created_at'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td>Security Report — Patroli Area Gedung Utama</td>
                                    <td><span class="badge-pill b-yellow">Diproses</span></td>
                                    <td class="text-muted">2026-11-29 15:30:53</td>
                                </tr>
                                <tr>
                                    <td>Investigation Data — Pemeriksaan Akses Pintu</td>
                                    <td><span class="badge-pill b-blue">Diverifikasi</span></td>
                                    <td class="text-muted">2026-11-29 15:35:05</td>
                                </tr>
                                <tr>
                                    <td>Demonstration Data — Pengamanan Gerbang Depan</td>
                                    <td><span class="badge-pill b-purple">Dalam Proses</span></td>
                                    <td class="text-muted">2026-11-29 15:31:34</td>
                                </tr>
                                <tr>
                                    <td>Daily Report — Rekap Shift Malam</td>
                                    <td><span class="badge-pill b-green">Selesai</span></td>
                                    <td class="text-muted">2026-11-29 15:55:37</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="glass-panel">
                    <div class="panel-head">
                        <h4>Pengguna Terdaftar & Hak Akses</h4>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Administrator'): ?>
                            <a href="users.php" class="link-more">Kelola &rarr;</a>
                        <?php endif; ?>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Role</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftar_users && mysqli_num_rows($daftar_users) > 0): ?>
                                <?php while ($usr = mysqli_fetch_assoc($daftar_users)):
                                    $r_cls = 'b-pink';
                                    if ($usr['role'] === 'Administrator') $r_cls = 'b-yellow';
                                    elseif ($usr['role'] === 'Investigator') $r_cls = 'b-blue';
                                    elseif ($usr['role'] === 'Petugas') $r_cls = 'b-green';
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($usr['nama_lengkap']) ?></strong></td>
                                    <td><span class="badge-pill <?= $r_cls ?>"><?= htmlspecialchars($usr['role']) ?></span></td>
                                    <td>
                                        <span class="<?= $usr['status'] === 'Aktif' ? 'status-aktif' : 'status-nonaktif' ?>">
                                            ● <?= htmlspecialchars($usr['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td>Firman Rahmawan</td>
                                    <td><span class="badge-pill b-yellow">Administrator</span></td>
                                    <td><span class="status-aktif">● Aktif</span></td>
                                </tr>
                                <tr>
                                    <td>Investigator Tim 1</td>
                                    <td><span class="badge-pill b-blue">Investigator</span></td>
                                    <td><span class="status-aktif">● Aktif</span></td>
                                </tr>
                                <tr>
                                    <td>Petugas Lapangan</td>
                                    <td><span class="badge-pill b-green">Petugas</span></td>
                                    <td><span class="status-aktif">● Aktif</span></td>
                                </tr>
                                <tr>
                                    <td>Viewer Manajemen</td>
                                    <td><span class="badge-pill b-pink">Viewer</span></td>
                                    <td><span class="status-aktif">● Aktif</span></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        function makeGrad(ctx, c1, c2, h = 250) {
            const g = ctx.createLinearGradient(0, 0, 0, h);
            g.addColorStop(0, c1);
            g.addColorStop(1, c2);
            return g;
        }

        function makeArcGrad(ctx, c1, c2) {
            const g = ctx.createLinearGradient(0, 0, 220, 220);
            g.addColorStop(0, c1);
            g.addColorStop(1, c2);
            return g;
        }

        const isDark = () => (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';

        // PLUGIN 1: ANGKA DATA DI ATAS SETIAP BATANG
        const barValuePlugin = {
            id: 'barValuePlugin',
            afterDatasetsDraw(chart) {
                if (chart.canvas.id !== 'cyberComboChart') return;
                const { ctx } = chart;
                ctx.save();
                ctx.font = '600 9.5px "Segoe UI", sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';

                chart.data.datasets.forEach((ds, dsIndex) => {
                    if (ds.type !== 'bar') return;
                    const meta = chart.getDatasetMeta(dsIndex);
                    if (meta.hidden) return;
                    meta.data.forEach((bar, i) => {
                        const val = ds.data[i];
                        if (val !== null && val !== undefined) {
                            ctx.fillStyle = isDark() ? '#cbd5e1' : '#334155';
                            ctx.fillText(val, bar.x, bar.y - 3);
                        }
                    });
                });
                ctx.restore();
            }
        };

        // PLUGIN 2: NEON GLOW, OUTER ARCS & GARIS PENUNJUK DOUGHNUT
        const doughnutCalloutPlugin = {
            id: 'doughnutCalloutPlugin',
            beforeDatasetsDraw(chart) {
                if (chart.canvas.id !== 'cyberDoughnutChart') return;
                const { ctx } = chart;
                const meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data.length) return;

                const glowColors = [
                    'rgba(56, 189, 248, 0.55)',
                    'rgba(192, 132, 252, 0.55)',
                    'rgba(251, 146, 60, 0.50)',
                    'rgba(45, 212, 191, 0.55)'
                ];

                ctx.save();
                meta.data.forEach((arc, i) => {
                    ctx.save();
                    ctx.beginPath();
                    ctx.arc(arc.x, arc.y, (arc.outerRadius + arc.innerRadius) / 2, arc.startAngle, arc.endAngle);
                    ctx.lineWidth = arc.outerRadius - arc.innerRadius;
                    ctx.strokeStyle = glowColors[i];
                    ctx.shadowColor = glowColors[i];
                    ctx.shadowBlur = 18;
                    ctx.stroke();
                    ctx.restore();
                });
                ctx.restore();
            },
            afterDatasetsDraw(chart) {
                if (chart.canvas.id !== 'cyberDoughnutChart') return;
                const { ctx } = chart;
                const meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data.length) return;

                const pcts = [
                    <?= $status_pcts[1] ?>,
                    <?= $status_pcts[3] ?>,
                    <?= $status_pcts[2] ?>,
                    <?= $status_pcts[0] ?>
                ];
                const labels = ['Diverifikasi', 'Selesai', 'Dalam Proses', 'Diproses'];
                const colors = ['#38bdf8', '#c084fc', '#fb923c', '#2dd4bf'];

                const corners = [
                    { dirX:  1, dirY: -1 },
                    { dirX:  1, dirY:  1 },
                    { dirX: -1, dirY:  1 },
                    { dirX: -1, dirY: -1 }
                ];

                const cx = meta.data[0].x;
                const cy = meta.data[0].y;
                const r  = meta.data[0].outerRadius;

                ctx.save();

                // 2 Lengkungan Luar Neon (Kanan Atas & Kanan Bawah)
                const outerArcs = [
                    { start: -Math.PI * 0.48, end: -Math.PI * 0.12, color: '#38bdf8' },
                    { start:  Math.PI * 0.12, end:  Math.PI * 0.48, color: '#a855f7' }
                ];
                outerArcs.forEach(oa => {
                    ctx.save();
                    ctx.beginPath();
                    ctx.arc(cx, cy, r + 9, oa.start, oa.end);
                    ctx.strokeStyle = oa.color;
                    ctx.lineWidth = 3.5;
                    ctx.lineCap = 'round';
                    ctx.shadowColor = oa.color;
                    ctx.shadowBlur = 10;
                    ctx.stroke();
                    ctx.restore();
                });

                // 4 Garis Penunjuk & Teks Persentase di Keempat Sudut
                corners.forEach((c, i) => {
                    const startX = cx + c.dirX * (r * 0.70);
                    const startY = cy + c.dirY * (r * 0.68);
                    const midX   = cx + c.dirX * (r + 16);
                    const midY   = cy + c.dirY * (r + 10);
                    const endX   = midX + c.dirX * 18;

                    ctx.beginPath();
                    ctx.moveTo(startX, startY);
                    ctx.lineTo(midX, midY);
                    ctx.lineTo(endX, midY);
                    ctx.strokeStyle = colors[i];
                    ctx.lineWidth = 1.3;
                    ctx.stroke();

                    ctx.textAlign = c.dirX === 1 ? 'left' : 'right';
                    const tx = endX + (c.dirX === 1 ? 7 : -7);

                    ctx.font = '700 13px "Segoe UI", sans-serif';
                    ctx.fillStyle = colors[i];
                    ctx.fillText(pcts[i] + '%', tx, midY - 2);

                    ctx.font = '500 11px "Segoe UI", sans-serif';
                    ctx.fillStyle = isDark() ? '#e2e8f0' : '#334155';
                    ctx.fillText(labels[i], tx, midY + 13);
                });

                ctx.restore();
            }
        };

        // PLUGIN 3: NEON GLOW, LABEL PUNCAK/LEMBAH & 4 GARIS PROYEKSI KANAN
        const waveProjectionPlugin = {
            id: 'waveProjectionPlugin',
            beforeDatasetDraw(chart, args) {
                if (chart.canvas.id !== 'cyberWaveChart') return;
                const { ctx } = chart;
                ctx.save();
                ctx.shadowColor = args.index === 0
                    ? 'rgba(56, 189, 248, 0.65)'
                    : 'rgba(217, 70, 239, 0.65)';
                ctx.shadowBlur = 12;
            },
            afterDatasetDraw(chart) {
                if (chart.canvas.id !== 'cyberWaveChart') return;
                chart.ctx.restore();
            },
            afterDatasetsDraw(chart) {
                if (chart.canvas.id !== 'cyberWaveChart') return;
                const { ctx, chartArea, scales } = chart;
                const blueData     = chart.data.datasets[0].data;
                const purpleData   = chart.data.datasets[1].data;
                const blueLabels   = <?= json_encode($wave_blue_labels) ?>;
                const purpleLabels = <?= json_encode($wave_purple_labels) ?>;

                const metaBlue   = chart.getDatasetMeta(0);
                const metaPurple = chart.getDatasetMeta(1);

                ctx.save();
                ctx.font = '600 10.5px "Segoe UI", sans-serif';
                ctx.textAlign = 'center';

                metaBlue.data.forEach((pt, idx) => {
                    const txt = blueLabels[idx];
                    if (!txt || isNaN(pt.x) || isNaN(pt.y)) return;
                    const isAbove = blueData[idx] >= (purpleData[idx] ?? 0);
                    ctx.fillStyle = isDark() ? '#7dd3fc' : '#0284c7';
                    ctx.fillText(txt, pt.x, pt.y + (isAbove ? -11 : 18));
                });

                metaPurple.data.forEach((pt, idx) => {
                    const txt = purpleLabels[idx];
                    if (!txt || isNaN(pt.x) || isNaN(pt.y)) return;
                    const isAbove = idx === 3 ? true : (purpleData[idx] > (blueData[idx] ?? 0));
                    ctx.fillStyle = isDark() ? '#f0abfc' : '#7e22ce';
                    ctx.fillText(txt, pt.x, pt.y + (isAbove ? -11 : 18));
                });

                let lastPt = null;
                for (let i = metaBlue.data.length - 1; i >= 0; i--) {
                    const p = metaBlue.data[i];
                    if (p && !p.skip && !isNaN(p.y)) {
                        lastPt = p;
                        break;
                    }
                }

                if (lastPt && chartArea && scales.y) {
                    const rightX = chartArea.right;
                    const rays = [
                        { yVal: 22,  color: 'rgba(56, 189, 248, 0.55)',  dash: [3, 4] },
                        { yVal: 15,  color: 'rgba(99, 102, 241, 0.55)',  dash: [] },
                        { yVal: 4,   color: 'rgba(192, 132, 252, 0.55)', dash: [] },
                        { yVal: 0.5, color: 'rgba(168, 85, 247, 0.50)',  dash: [3, 4] }
                    ];

                    rays.forEach(ray => {
                        ctx.beginPath();
                        ctx.setLineDash(ray.dash);
                        ctx.moveTo(lastPt.x, lastPt.y);
                        ctx.lineTo(rightX, scales.y.getPixelForValue(ray.yVal));
                        ctx.strokeStyle = ray.color;
                        ctx.lineWidth = 1.4;
                        ctx.stroke();
                    });
                    ctx.setLineDash([]);
                }

                ctx.restore();
            }
        };

        Chart.register(barValuePlugin, doughnutCalloutPlugin, waveProjectionPlugin);

        // CHART 1: STATISTIK JUMLAH MASING-MASING LAPORAN
        const comboCtx   = document.getElementById('cyberComboChart').getContext('2d');
        const comboChart = new Chart(comboCtx, {
            type: 'bar',
            data: {
                labels: ['Security Report', 'Investigation', 'Demonstration', 'Daily Report', 'Weekly', 'Manhours'],
                datasets: [
                    {
                        type: 'bar',
                        label: 'Security Report',
                        data: [50, 82, 95, 65, 38, 30],
                        yAxisID: 'y',
                        backgroundColor: makeGrad(comboCtx, '#38bdf8', 'rgba(56, 189, 248, 0.25)'),
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.72
                    },
                    {
                        type: 'bar',
                        label: 'Investigation',
                        data: [120, 120, 60, 75, 72, 30],
                        yAxisID: 'y',
                        backgroundColor: makeGrad(comboCtx, '#a855f7', 'rgba(168, 85, 247, 0.25)'),
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.72
                    },
                    {
                        type: 'bar',
                        label: 'Demonstration',
                        data: [19, 37, 68, 65, 52, 16],
                        yAxisID: 'y',
                        backgroundColor: makeGrad(comboCtx, '#fb923c', 'rgba(251, 146, 60, 0.25)'),
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.72
                    },
                    {
                        type: 'bar',
                        label: 'Daily Report',
                        data: [29, 15, 45, 95, 12, 20],
                        yAxisID: 'y',
                        backgroundColor: makeGrad(comboCtx, '#2dd4bf', 'rgba(45, 212, 191, 0.25)'),
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.72
                    },
                    {
                        type: 'bar',
                        label: 'Weekly & Manhours',
                        data: [17, 15, 29, 27, 15, 13],
                        yAxisID: 'y',
                        backgroundColor: makeGrad(comboCtx, '#fb7185', 'rgba(251, 113, 133, 0.25)'),
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.72
                    },
                    {
                        type: 'line',
                        label: 'Tren Cyan',
                        data: [165, 135, 215, 155, 235, 245],
                        yAxisID: 'y1',
                        borderColor: '#2dd4bf',
                        borderWidth: 2,
                        tension: 0.12,
                        pointRadius: 0,
                        fill: false
                    },
                    {
                        type: 'line',
                        label: 'Tren Ungu',
                        data: [125, 215, 175, 135, 205, 225],
                        yAxisID: 'y1',
                        borderColor: '#a855f7',
                        borderWidth: 2,
                        tension: 0.12,
                        pointRadius: 0,
                        fill: false
                    },
                    {
                        type: 'line',
                        label: 'Tren Pink',
                        data: [85, 145, 125, 195, 155, 265],
                        yAxisID: 'y1',
                        borderColor: '#fb7185',
                        borderWidth: 2,
                        tension: 0.12,
                        pointRadius: 0,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 16 } },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#94a3b8',
                            boxWidth: 10,
                            boxHeight: 10,
                            padding: 14,
                            font: { size: 11 },
                            filter: item => item.datasetIndex < 5
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8ca3bf', font: { size: 11 } }
                    },
                    y: {
                        position: 'left',
                        beginAtZero: true,
                        max: 150,
                        ticks: { stepSize: 25, color: '#8ca3bf', font: { size: 10.5 } },
                        grid: { color: 'rgba(148, 163, 184, 0.1)' }
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        max: 300,
                        ticks: { stepSize: 50, color: '#8ca3bf', font: { size: 10.5 } },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });

        function updateComboView() {
            const barMode  = document.getElementById('barModeSelect').value;
            const lineMode = document.getElementById('lineModeSelect').value;

            comboChart.data.datasets.forEach((ds, idx) => {
                if (idx < 5) ds.hidden = false;
                if (idx >= 5) ds.hidden = (barMode === 'bar' || lineMode === 'hide');
            });
            comboChart.update();
        }

        // CHART 2: DISTRIBUSI STATUS LAPORAN (4 KUADRAN GRADASI NEON)
        const dCtx          = document.getElementById('cyberDoughnutChart').getContext('2d');
        const doughnutChart = new Chart(dCtx, {
            type: 'doughnut',
            data: {
                labels: ['Diverifikasi', 'Selesai', 'Dalam Proses', 'Diproses'],
                datasets: [{
                    data: [
                        Math.max(<?= $status_counts['Diverifikasi'] ?>, 8),
                        Math.max(<?= $status_counts['Selesai'] ?>, 8),
                        Math.max(<?= $status_counts['Dalam Proses'] ?>, 8),
                        Math.max(<?= $status_counts['Diproses'] ?>, 8)
                    ],
                    backgroundColor: [
                        makeArcGrad(dCtx, '#00d2ff', '#6366f1'),
                        makeArcGrad(dCtx, '#8b5cf6', '#ec4899'),
                        makeArcGrad(dCtx, '#f97316', '#fbbf24'),
                        makeArcGrad(dCtx, '#2dd4bf', '#06b6d4')
                    ],
                    borderColor: '#071122',
                    borderWidth: 2,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                layout: { padding: { top: 24, bottom: 24, left: 92, right: 92 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                const realVals = [
                                    <?= $status_counts['Diverifikasi'] ?>,
                                    <?= $status_counts['Selesai'] ?>,
                                    <?= $status_counts['Dalam Proses'] ?>,
                                    <?= $status_counts['Diproses'] ?>
                                ];
                                return ' ' + ctx.label + ': ' + realVals[ctx.dataIndex] + ' laporan';
                            }
                        }
                    }
                }
            }
        });

        // CHART 3: TREN SECURITY REPORT (DUAL WAVE + 4 PROJECTION RAYS)
        const wCtx      = document.getElementById('cyberWaveChart').getContext('2d');
        const waveChart = new Chart(wCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($bulan_labels) ?>,
                datasets: [
                    {
                        label: 'Security Report',
                        data: <?= json_encode($wave_blue) ?>,
                        borderColor: '#38bdf8',
                        backgroundColor: makeGrad(wCtx, 'rgba(14, 165, 233, 0.48)', 'rgba(14, 165, 233, 0.02)', 210),
                        borderWidth: 2.2,
                        fill: true,
                        spanGaps: false,
                        tension: 0.46,
                        pointRadius: ctx => ctx.raw === null ? 0 : 4,
                        pointBackgroundColor: '#38bdf8',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5
                    },
                    {
                        label: 'Investigation Data',
                        data: <?= json_encode($wave_purple) ?>,
                        borderColor: '#d946ef',
                        backgroundColor: makeGrad(wCtx, 'rgba(168, 85, 247, 0.48)', 'rgba(168, 85, 247, 0.02)', 210),
                        borderWidth: 2.2,
                        fill: true,
                        spanGaps: false,
                        tension: 0.46,
                        pointRadius: ctx => ctx.raw === null ? 0 : 4,
                        pointBackgroundColor: '#e879f9',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20, right: 12 } },
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8ca3bf', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        min: 0,
                        max: 30,
                        ticks: { stepSize: 5, color: '#8ca3bf', font: { size: 10.5 } },
                        grid: { color: 'rgba(56, 189, 248, 0.09)' }
                    }
                }
            }
        });

        // SINKRONISASI TEMA DARK / LIGHT
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('securetrack_theme', theme);
            const lbl = document.getElementById('themeLabel');
            if (lbl) lbl.textContent = theme === 'dark' ? 'Dark Mode' : 'Light Mode';

            const tickColor = theme === 'dark' ? '#8ca3bf' : '#475569';
            const gridColor = theme === 'dark' ? 'rgba(148, 163, 184, 0.1)' : 'rgba(148, 163, 184, 0.22)';

            comboChart.options.plugins.legend.labels.color = tickColor;
            comboChart.options.scales.x.ticks.color = tickColor;
            comboChart.options.scales.y.ticks.color = tickColor;
            comboChart.options.scales.y1.ticks.color = tickColor;
            comboChart.options.scales.y.grid.color = gridColor;
            comboChart.update();

            doughnutChart.data.datasets[0].borderColor = theme === 'dark' ? '#071122' : '#ffffff';
            doughnutChart.update();

            waveChart.options.scales.x.ticks.color = tickColor;
            waveChart.options.scales.y.ticks.color = tickColor;
            waveChart.options.scales.y.grid.color = gridColor;
            waveChart.update();
        }

        function toggleTheme() {
            const cur = document.documentElement.getAttribute('data-theme') || 'dark';
            applyTheme(cur === 'dark' ? 'light' : 'dark');
        }

        applyTheme(localStorage.getItem('securetrack_theme') || 'dark');
    </script>
</body>
</html>