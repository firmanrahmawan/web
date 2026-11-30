<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

$modul = $_GET['modul'] ?? 'laporan';
$tanggal = date('Ymd_His');

// Tentukan query dan kolom berdasarkan modul
if ($modul === 'investigasi') {
    $judul_file = "Data_Investigasi_$tanggal.xls";
    $judul_lap  = "Investigation Data KASUS — SECURETRACK";
    $query      = mysqli_query($conn, "SELECT kode_kasus, judul_kasus, investigator, ringkasan, status, created_at FROM data_investigasi ORDER BY created_at DESC");
    $headers    = ['No', 'Kode Kasus', 'Judul Kasus', 'Investigator', 'Ringkasan', 'Status', 'Tanggal'];
} elseif ($modul === 'demonstrasi') {
    $judul_file = "Data_Demonstrasi_$tanggal.xls";
    $judul_lap  = "DOKUMENTASI Demonstration Data — SECURETRACK";
    $query      = mysqli_query($conn, "SELECT kode_demo, nama_aksi, lokasi, estimasi_massa, status, tanggal_aksi FROM data_demonstrasi ORDER BY tanggal_aksi DESC");
    $headers    = ['No', 'Kode Demo', 'Nama Aksi', 'Lokasi', 'Estimasi Massa', 'Status', 'Tanggal Aksi'];
} else {
    $judul_file = "Laporan_Keamanan_$tanggal.xls";
    $judul_lap  = "Security Report — SECURETRACK";
    $query      = mysqli_query($conn, "SELECT kode_laporan, judul, lokasi, kronologi, status, created_at FROM laporan_keamanan ORDER BY created_at DESC");
    $headers    = ['No', 'Kode Laporan', 'Judul', 'Lokasi', 'Kronologi', 'Status', 'Tanggal'];
}

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$judul_file\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<meta charset="UTF-8">
<h3><?= $judul_lap ?></h3>
<p>Dicetak oleh: <?= htmlspecialchars($_SESSION['nama_lengkap']) ?> | Tanggal: <?= date('d/m/Y H:i') ?></p>

<table border="1" cellpadding="6" cellspacing="0">
    <thead>
        <tr style="background-color: #0d1b34; color: #ffffff; font-weight: bold;">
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