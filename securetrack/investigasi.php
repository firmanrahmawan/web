<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

// PROSES CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $kode                = '#IV-' . date('Y') . '-' . rand(1000, 9999);
        $judul_kasus         = trim($_POST['judul_kasus']);
        $investigator        = trim($_POST['investigator']);
        $tanggal_pelaksanaan = $_POST['tanggal_pelaksanaan'];
        $ringkasan           = trim($_POST['ringkasan']);

        $dok = '';
        if (!empty($_FILES['dokumentasi']['name'])) {
            $dok = time() . '_' . basename($_FILES['dokumentasi']['name']);
            move_uploaded_file($_FILES['dokumentasi']['tmp_name'], 'uploads/dokumen/' . $dok);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO data_investigasi (kode_kasus, judul_kasus, investigator, tanggal_pelaksanaan, ringkasan, dokumentasi, status) VALUES (?, ?, ?, ?, ?, ?, 'Dalam Proses')");
        mysqli_stmt_bind_param($stmt, "ssssss", $kode, $judul_kasus, $investigator, $tanggal_pelaksanaan, $ringkasan, $dok);
        mysqli_stmt_execute($stmt);

    } elseif ($aksi === 'edit') {
        $id                  = (int) $_POST['id'];
        $judul_kasus         = trim($_POST['judul_kasus']);
        $investigator        = trim($_POST['investigator']);
        $tanggal_pelaksanaan = $_POST['tanggal_pelaksanaan'];
        $ringkasan           = trim($_POST['ringkasan']);

        $stmt = mysqli_prepare($conn, "UPDATE data_investigasi SET judul_kasus = ?, investigator = ?, tanggal_pelaksanaan = ?, ringkasan = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $judul_kasus, $investigator, $tanggal_pelaksanaan, $ringkasan, $id);
        mysqli_stmt_execute($stmt);

        if (!empty($_FILES['dokumentasi']['name'])) {
            $dok = time() . '_' . basename($_FILES['dokumentasi']['name']);
            move_uploaded_file($_FILES['dokumentasi']['tmp_name'], 'uploads/dokumen/' . $dok);
            $stmt_d = mysqli_prepare($conn, "UPDATE data_investigasi SET dokumentasi = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_d, "si", $dok, $id);
            mysqli_stmt_execute($stmt_d);
        }

    } elseif ($aksi === 'update_status') {
        $id     = (int) $_POST['id'];
        $status = $_POST['status'];
        $stmt   = mysqli_prepare($conn, "UPDATE data_investigasi SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        mysqli_stmt_execute($stmt);

    } elseif ($aksi === 'hapus') {
        $id   = (int) $_POST['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM data_investigasi WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
    }

    header("Location: investigasi.php");
    exit;
}

// FILTER PENCARIAN & KALENDER
$cari        = trim($_GET['cari'] ?? '');
$tgl_mulai   = $_GET['tgl_mulai'] ?? '';
$tgl_selesai = $_GET['tgl_selesai'] ?? '';

$where  = [];
$params = [];
$types  = '';

if ($cari !== '') {
    $where[]  = "(judul_kasus LIKE ? OR kode_kasus LIKE ? OR investigator LIKE ?)";
    $like     = "%$cari%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types   .= 'sss';
}
if ($tgl_mulai !== '') {
    $where[]  = "DATE(tanggal_pelaksanaan) >= ?";
    $params[] = $tgl_mulai;
    $types   .= 's';
}
if ($tgl_selesai !== '') {
    $where[]  = "DATE(tanggal_pelaksanaan) <= ?";
    $params[] = $tgl_selesai;
    $types   .= 's';
}

$sql = "SELECT * FROM data_investigasi";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY tanggal_pelaksanaan DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, $sql);
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Investigation Data — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        th { color: var(--text-muted); font-weight: 600; }
        .btn-sm { padding: 6px 10px; border-radius: 6px; border: none; cursor: pointer; font-size: 12px; color: #fff; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .btn-blue { background: #3b82f6; }
        .btn-red { background: #ef4444; }
        .btn-yellow { background: #f59e0b; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <?php $page = basename($_SERVER['PHP_SELF']); ?>
    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-shield-halved"></i>
            <div>
                <h2>SECURE<span>TRACK</span></h2>
                <small>Security Report & Investigation</small>
            </div>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php" class="<?= $page === 'index.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> Dashboard</a></li>
            <li><a href="daily_report.php" class="<?= $page === 'daily_report.php' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-day"></i> Daily Report</a></li>
            <li><a href="weekly_attendance.php" class="<?= $page === 'weekly_attendance.php' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-week"></i> Weekly Attendance Report</a></li>
            <li><a href="manhours_report.php" class="<?= $page === 'manhours_report.php' ? 'active' : '' ?>"><i class="fa-solid fa-clock"></i> Manhours Report</a></li>
            <li><a href="laporan.php" class="<?= $page === 'laporan.php' ? 'active' : '' ?>"><i class="fa-solid fa-file-shield"></i> Security Report</a></li>
            <li><a href="investigasi.php" class="<?= $page === 'investigasi.php' ? 'active' : '' ?>"><i class="fa-solid fa-magnifying-glass"></i> Investigation Data</a></li>
            <li><a href="demonstrasi.php" class="<?= $page === 'demonstrasi.php' ? 'active' : '' ?>"><i class="fa-solid fa-bullhorn"></i> Demonstration Data</a></li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Administrator'): ?>
                <li><a href="users.php" class="<?= $page === 'users.php' ? 'active' : '' ?>"><i class="fa-solid fa-users-gear"></i> Manajemen Pengguna</a></li>
            <?php endif; ?>
            <li><a href="pengaturan.php" class="<?= $page === 'pengaturan.php' ? 'active' : '' ?>"><i class="fa-solid fa-gear"></i> Pengaturan</a></li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h2>Investigation Data Kasus</h2>
            <div style="display:flex; gap:10px; align-items:center;">
                <a href="export_excel.php?modul=investigasi" class="btn-primary" style="background:#10b981; text-decoration:none;">
                    <i class="fa-solid fa-file-excel"></i> Excel
                </a>
                <a href="export_pdf.php?modul=investigasi" target="_blank" class="btn-primary" style="background:#ef4444; text-decoration:none;">
                    <i class="fa-solid fa-file-pdf"></i> PDF
                </a>
                <button type="button" class="btn-primary" onclick="document.getElementById('modalTambah').style.display='flex'">
                    <i class="fa-solid fa-plus"></i> Tambah Kasus
                </button>
            </div>
        </header>

        <div class="card">
            <!-- FILTER PENCARIAN & KALENDER -->
            <form method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border-color);">
                <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari kode / judul kasus / investigator..." style="padding:8px 12px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-input); color:var(--text-main); flex:1; min-width:180px;">

                <div style="display:flex; align-items:center; gap:6px; font-size:13px;">
                    <i class="fa-regular fa-calendar" style="color:var(--accent-teal);"></i>
                    <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tgl_mulai) ?>" title="Dari Tanggal" style="padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-input); color:var(--text-main);">
                    <span>s/d</span>
                    <input type="date" name="tgl_selesai" value="<?= htmlspecialchars($tgl_selesai) ?>" title="Sampai Tanggal" style="padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-input); color:var(--text-main);">
                </div>

                <button type="submit" class="btn-primary" style="padding:8px 16px;"><i class="fa-solid fa-filter"></i> Filter</button>
                <?php if ($cari !== '' || $tgl_mulai !== '' || $tgl_selesai !== ''): ?>
                    <a href="investigasi.php" class="btn-sm btn-red" style="padding:8px 12px;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Tanggal Pelaksanaan</th>
                        <th>Judul & Ringkasan</th>
                        <th>Investigator</th>
                        <th>Berkas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($data)):
                        $tgl_tampil = $row['tanggal_pelaksanaan'] ?: $row['created_at'];
                        $tgl_input  = date('Y-m-d\TH:i', strtotime($tgl_tampil));
                    ?>
                    <tr>
                        <td>
                            <strong><?= date('d M Y', strtotime($tgl_tampil)) ?></strong><br>
                            <small style="color:var(--text-muted);"><?= date('H:i', strtotime($tgl_tampil)) ?> WIB</small>
                        </td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($row['judul_kasus']) ?></div>
                            <small style="color:var(--text-muted);"><?= htmlspecialchars(substr($row['ringkasan'] ?? '-', 0, 70)) ?>...</small>
                        </td>
                        <td><?= htmlspecialchars($row['investigator']) ?></td>
                        <td>
                            <?php if ($row['dokumentasi']): ?>
                                <a href="uploads/dokumen/<?= rawurlencode($row['file_laporan']) ?>" target="_blank">
                            <?php else: ?>
                                <small style="color:var(--text-muted);">-</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px;">
                                <input type="hidden" name="aksi" value="update_status">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <select name="status" style="padding:5px; border-radius:6px; background:var(--bg-input); color:var(--text-main); border:1px solid var(--border-color);">
                                    <?php foreach (['Terbuka', 'Dalam Proses', 'Selesai'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-sm btn-blue" title="Simpan Status"><i class="fa-solid fa-check"></i></button>
                            </form>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="btn-sm btn-yellow" title="Edit Kasus"
                                    data-id="<?= $row['id'] ?>"
                                    data-judul="<?= htmlspecialchars($row['judul_kasus'], ENT_QUOTES) ?>"
                                    data-investigator="<?= htmlspecialchars($row['investigator'], ENT_QUOTES) ?>"
                                    data-tanggal="<?= $tgl_input ?>"
                                    data-ringkasan="<?= htmlspecialchars($row['ringkasan'] ?? '', ENT_QUOTES) ?>"
                                    onclick="openEditModal(this)">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" onsubmit="return confirm('Hapus Investigation Data ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn-sm btn-red" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL TAMBAH INVESTIGASI -->
    <div class="modal" id="modalTambah">
        <div class="modal-content">
            <div class="card-header">
                <h4>Tambah Investigation Data</h4>
                <button type="button" onclick="document.getElementById('modalTambah').style.display='none'" style="background:none; border:none; color:var(--text-main); font-size:18px; cursor:pointer;">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="tambah">
                <div class="form-group">
                    <label>Judul Kasus</label>
                    <input type="text" name="judul_kasus" required placeholder="Contoh: Investigasi Dugaan Peretasan">
                </div>
                <div class="form-group">
                    <label>Nama Investigator / Tim</label>
                    <input type="text" name="investigator" required placeholder="Contoh: Tim Cyber Internal">
                </div>
                <div class="form-group">
                    <label>Tanggal & Waktu Pelaksanaan</label>
                    <input type="datetime-local" name="tanggal_pelaksanaan" required>
                </div>
                <div class="form-group">
                    <label>Ringkasan Kasus</label>
                    <textarea name="ringkasan" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Dokumentasi Kasus (Opsional)</label>
                    <input type="file" name="dokumentasi">
                </div>
                <button type="submit" class="btn-primary" style="width:100%;">Simpan Kasus</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT INVESTIGASI -->
    <div class="modal" id="modalEdit">
        <div class="modal-content">
            <div class="card-header">
                <h4>Edit Investigation Data</h4>
                <button type="button" onclick="document.getElementById('modalEdit').style.display='none'" style="background:none; border:none; color:var(--text-main); font-size:18px; cursor:pointer;">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Judul Kasus</label>
                    <input type="text" name="judul_kasus" id="edit_judul" required>
                </div>
                <div class="form-group">
                    <label>Nama Investigator / Tim</label>
                    <input type="text" name="investigator" id="edit_investigator" required>
                </div>
                <div class="form-group">
                    <label>Tanggal & Waktu Pelaksanaan</label>
                    <input type="datetime-local" name="tanggal_pelaksanaan" id="edit_tanggal" required>
                </div>
                <div class="form-group">
                    <label>Ringkasan Kasus</label>
                    <textarea name="ringkasan" id="edit_ringkasan" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Ganti Dokumentasi <small style="color:var(--text-muted); font-weight:normal;">(Kosongkan jika tidak diubah)</small></label>
                    <input type="file" name="dokumentasi">
                </div>
                <button type="submit" class="btn-primary" style="width:100%;">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        document.documentElement.setAttribute('data-theme', localStorage.getItem('securetrack_theme') || 'light');

        function openEditModal(btn) {
            document.getElementById('edit_id').value           = btn.getAttribute('data-id');
            document.getElementById('edit_judul').value        = btn.getAttribute('data-judul');
            document.getElementById('edit_investigator').value = btn.getAttribute('data-investigator');
            document.getElementById('edit_tanggal').value      = btn.getAttribute('data-tanggal');
            document.getElementById('edit_ringkasan').value    = btn.getAttribute('data-ringkasan');
            document.getElementById('modalEdit').style.display = 'flex';
        }
    </script>
</body>
</html>