<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

$modul = $_GET['modul'] ?? 'laporan';

if ($modul === 'investigasi') {
    $judul_lap = "LAPORAN Investigation Data KASUS";
    $query     = mysqli_query($conn, "SELECT kode_kasus, judul_kasus, investigator, ringkasan, status, created_at FROM data_investigasi ORDER BY created_at DESC");
    $headers   = ['No', 'Kode Kasus', 'Judul Kasus', 'Investigator', 'Ringkasan', 'Status', 'Tanggal'];
} elseif ($modul === 'demonstrasi') {
    $judul_lap = "LAPORAN DOKUMENTASI DEMONSTRASI";
    $query     = mysqli_query($conn, "SELECT kode_demo, nama_aksi, lokasi, estimasi_massa, status, tanggal_aksi FROM data_demonstrasi ORDER BY tanggal_aksi DESC");
    $headers   = ['No', 'Kode', 'Nama Aksi', 'Lokasi', 'Massa', 'Status', 'Tanggal Aksi'];
} else {
    $judul_lap = "REKAPITULASI Security Report";
    $query     = mysqli_query($conn, "SELECT kode_laporan, judul, lokasi, kronologi, status, created_at FROM laporan_keamanan ORDER BY created_at DESC");
    $headers   = ['No', 'Kode', 'Judul Laporan', 'Lokasi', 'Kronologi', 'Status', 'Tanggal'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $judul_lap ?> — SECURETRACK</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #1b2559; margin: 30px; }
        .kop { border-bottom: 3px solid #0d1b34; padding-bottom: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .kop h1 { margin: 0; font-size: 22px; color: #0d1b34; }
        .kop h1 span { color: #11999e; }
        .kop p { margin: 2px 0 0; font-size: 12px; color: #555; }
        .meta { font-size: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; vertical-align: top; }
        th { background: #0d1b34; color: #fff; }
        tr:nth-child(even) { background: #f8fafc; }
        .ttd { margin-top: 40px; text-align: right; font-size: 12px; }
        .no-print { margin-bottom: 16px; }
        .btn-print { background: #11999e; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button onclick="window.close()" style="padding:8px 14px; border-radius:6px; border:1px solid #ccc; cursor:pointer;">Tutup</button>
    </div>

    <div class="kop">
        <div>
            <h1>SECURE<span>TRACK</span></h1>
            <p>Security Report, Investigation & Demonstration Management System</p>
        </div>
        <div style="text-align:right;">
            <strong><?= $judul_lap ?></strong>
            <p>Dicetak: <?= date('d M Y, H:i') ?> WIB</p>
        </div>
    </div>

    <div class="meta">
        <span>Petugas Cetak: <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)</span>
        <span>Total Data: <strong><?= mysqli_num_rows($query) ?></strong></span>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($headers as $h): ?>
                    <th><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; while ($row = mysqli_fetch_row($query)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <?php foreach ($row as $col): ?>
                    <td><?= htmlspecialchars($col ?? '-') ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="ttd">
        <p>Jakarta, <?= date('d M Y') ?></p>
        <br><br><br>
        <p><strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong><br><?= htmlspecialchars($_SESSION['role']) ?></p>
    </div>
</body>
</html>