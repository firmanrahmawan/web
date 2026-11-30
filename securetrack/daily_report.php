<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $tanggal = $_POST['tanggal_laporan'];
        $user_id = $_SESSION['user_id'];
        $file    = '';

        if (!empty($_FILES['file_laporan']['name'])) {
            $file = time() . '_' . basename($_FILES['file_laporan']['name']);
            move_uploaded_file($_FILES['file_laporan']['tmp_name'], 'uploads/dokumen/' . $file);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO daily_report (tanggal_laporan, file_laporan, user_id) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssi", $tanggal, $file, $user_id);
        mysqli_stmt_execute($stmt);

    } elseif ($aksi === 'edit') {
        $id      = (int) $_POST['id'];
        $tanggal = $_POST['tanggal_laporan'];

        $stmt = mysqli_prepare($conn, "UPDATE daily_report SET tanggal_laporan = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $tanggal, $id);
        mysqli_stmt_execute($stmt);

        if (!empty($_FILES['file_laporan']['name'])) {
            $file = time() . '_' . basename($_FILES['file_laporan']['name']);
            move_uploaded_file($_FILES['file_laporan']['tmp_name'], 'uploads/dokumen/' . $file);
            $stmt_f = mysqli_prepare($conn, "UPDATE daily_report SET file_laporan = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_f, "si", $file, $id);
            mysqli_stmt_execute($stmt_f);
        }

    } elseif ($aksi === 'hapus') {
        $id   = (int) $_POST['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM daily_report WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
    }

    header("Location: daily_report.php");
    exit;
}

// Filter Tanggal
$tgl_filter = $_GET['tgl'] ?? '';
if ($tgl_filter !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM daily_report WHERE tanggal_laporan = ? ORDER BY tanggal_laporan DESC");
    mysqli_stmt_bind_param($stmt, "s", $tgl_filter);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, "SELECT * FROM daily_report ORDER BY tanggal_laporan DESC");
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Daily Report — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        th { color: var(--text-muted); font-weight: 600; }
        .btn-sm { padding: 6px 10px; border-radius: 6px; border: none; cursor: pointer; font-size: 12px; color: #fff; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .btn-green { background: #10b981; }
        .btn-yellow { background: #f59e0b; }
        .btn-red { background: #ef4444; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-shield-halved"></i>
            <div><h2>SECURE<span>TRACK</span></h2><small>Security Report & Investigation</small></div>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
            <li><a href="daily_report.php" class="active"><i class="fa-solid fa-calendar-day"></i> Daily Report</a></li>
            <li><a href="weekly_attendance.php"><i class="fa-solid fa-calendar-week"></i> Weekly Attendance Report</a></li>
            <li><a href="manhours_report.php"><i class="fa-solid fa-clock"></i> Manhours Report</a></li>
            <li><a href="laporan.php"><i class="fa-solid fa-file-shield"></i> Laporan Keamanan</a></li>
            <li><a href="investigasi.php"><i class="fa-solid fa-magnifying-glass"></i> Data Investigasi</a></li>
            <li><a href="demonstrasi.php"><i class="fa-solid fa-bullhorn"></i> Demonstration Data</a></li>
            <?php if ($_SESSION['role'] === 'Administrator'): ?>
                <li><a href="users.php"><i class="fa-solid fa-users-gear"></i> Manajemen Pengguna</a></li>
            <?php endif; ?>
            <li><a href="pengaturan.php"><i class="fa-solid fa-gear"></i> Pengaturan</a></li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h2>Daily Report</h2>
            <button type="button" class="btn-primary" onclick="document.getElementById('modalTambah').style.display='flex'">
                <i class="fa-solid fa-plus"></i> Upload Daily Report
            </button>
        </header>

        <div class="card">
            <form method="GET" style="display:flex; gap:10px; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border-color);">
                <i class="fa-regular fa-calendar" style="color:var(--accent-teal);"></i>
                <input type="date" name="tgl" value="<?= htmlspecialchars($tgl_filter) ?>" style="padding:7px 10px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-input); color:var(--text-main);">
                <button type="submit" class="btn-primary" style="padding:8px 16px;"><i class="fa-solid fa-filter"></i> Filter</button>
                <?php if ($tgl_filter !== ''): ?>
                    <a href="daily_report.php" class="btn-sm btn-red" style="padding:8px 12px;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Tanggal Laporan Harian</th>
                        <th>File Laporan</th>
                        <th>Waktu Upload</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><strong><?= date('d M Y', strtotime($row['tanggal_laporan'])) ?></strong></td>
                        <td>
                            <a href="uploads/dokumen/<?= rawurlencode($row['file_laporan']) ?>" target="_blank">
                                <i class="fa-solid fa-file-arrow-down"></i> <?= htmlspecialchars($row['file_laporan']) ?>
                            </a>
                        </td>
                        <td><small style="color:var(--text-muted);"><?= date('d M Y, H:i', strtotime($row['created_at'])) ?></small></td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="btn-sm btn-yellow"
                                    data-id="<?= $row['id'] ?>"
                                    data-tanggal="<?= $row['tanggal_laporan'] ?>"
                                    onclick="openEditModal(this)">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" onsubmit="return confirm('Hapus daily report ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn-sm btn-red"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL TAMBAH -->
    <div class="modal" id="modalTambah">
        <div class="modal-content">
            <div class="card-header">
                <h4>Upload Daily Report</h4>
                <button type="button" onclick="document.getElementById('modalTambah').style.display='none'" style="background:none; border:none; color:var(--text-main); font-size:18px; cursor:pointer;">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="tambah">
                <div class="form-group">
                    <label>Tanggal Laporan Harian</label>
                    <input type="date" name="tanggal_laporan" required>
                </div>
                <div class="form-group">
                    <label>Upload File Laporan (PDF / Excel / Word)</label>
                    <input type="file" name="file_laporan" required accept=".pdf,.doc,.docx,.xls,.xlsx">
                </div>
                <button type="submit" class="btn-primary" style="width:100%;">Simpan Daily Report</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <div class="modal" id="modalEdit">
        <div class="modal-content">
            <div class="card-header">
                <h4>Edit Daily Report</h4>
                <button type="button" onclick="document.getElementById('modalEdit').style.display='none'" style="background:none; border:none; color:var(--text-main); font-size:18px; cursor:pointer;">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Tanggal Laporan Harian</label>
                    <input type="date" name="tanggal_laporan" id="edit_tanggal" required>
                </div>
                <div class="form-group">
                    <label>Ganti File Laporan <small style="color:var(--text-muted); font-weight:normal;">(Kosongkan jika tidak diubah)</small></label>
                    <input type="file" name="file_laporan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                </div>
                <button type="submit" class="btn-primary" style="width:100%;">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        document.documentElement.setAttribute('data-theme', localStorage.getItem('securetrack_theme') || 'light');
        function openEditModal(btn) {
            document.getElementById('edit_id').value      = btn.getAttribute('data-id');
            document.getElementById('edit_tanggal').value = btn.getAttribute('data-tanggal');
            document.getElementById('modalEdit').style.display = 'flex';
        }
    </script>
</body>
</html>