<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_role(['Administrator']);

$users = mysqli_query($conn, "SELECT id, nama_lengkap, username, role, status, created_at FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        th { color: var(--text-muted); font-weight: 600; }

        .action-group { display: flex; gap: 6px; align-items: center; }
        .btn-sm { padding: 6px 10px; border-radius: 6px; border: none; cursor: pointer; font-size: 12px; color: #fff; display: inline-flex; align-items: center; justify-content: center; }
        .btn-edit { background: #f59e0b; }
        .btn-danger { background: #ef4444; }
        .btn-close { background: none; border: none; color: var(--text-main); font-size: 20px; cursor: pointer; }
        .btn-full { width: 100%; }

        .badge-aktif { background: #d1fae5; color: #047857; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-nonaktif { background: #fee2e2; color: #b91c1c; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .hint-text { color: var(--text-muted); font-weight: normal; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-shield-halved"></i>
            <div>
                <h2>SECURE<span>TRACK</span></h2>
                <small>Security Report & Investigation</small>
            </div>
        </div>

        <ul class="nav-menu">
            <li><a href="index.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
            <li><a href="daily_report.php"><i class="fa-solid fa-calendar-day"></i> Daily Report</a></li>
            <li><a href="weekly_attendance.php"><i class="fa-solid fa-calendar-week"></i> Weekly Attendance Report</a></li>
            <li><a href="manhours_report.php"><i class="fa-solid fa-clock"></i> Manhours Report</a></li>
            <li><a href="laporan.php"><i class="fa-solid fa-file-shield"></i> Laporan Keamanan</a></li>
            <li><a href="investigasi.php"><i class="fa-solid fa-magnifying-glass"></i> Data Investigasi</a></li>
            <li><a href="demonstrasi.php"><i class="fa-solid fa-bullhorn"></i> Data Demonstrasi</a></li>
            <li><a href="users.php" class="active"><i class="fa-solid fa-users-gear"></i> Manajemen Pengguna</a></li>
            <li><a href="pengaturan.php"><i class="fa-solid fa-gear"></i> Pengaturan</a></li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <header class="topbar">
            <h2>Manajemen Pengguna & Hak Akses</h2>
            <button type="button" class="btn-primary" onclick="openModal('addUserModal')">
                <i class="fa-solid fa-user-plus"></i> Tambah Pengguna
            </button>
        </header>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role (Hak Akses)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = mysqli_fetch_assoc($users)): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['role']) ?></td>
                        <td>
                            <span class="<?= $u['status'] === 'Aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                <?= htmlspecialchars($u['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button type="button" class="btn-sm btn-edit" title="Edit Pengguna"
                                    data-id="<?= $u['id'] ?>"
                                    data-nama="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES) ?>"
                                    data-username="<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>"
                                    data-role="<?= htmlspecialchars($u['role'], ENT_QUOTES) ?>"
                                    data-status="<?= htmlspecialchars($u['status'], ENT_QUOTES) ?>"
                                    onclick="openEditModal(this)">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form action="proses_user.php" method="POST" onsubmit="return confirm('Yakin ingin menghapus pengguna <?= htmlspecialchars($u['username'], ENT_QUOTES) ?>?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn-sm btn-danger" title="Hapus Pengguna">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL TAMBAH PENGGUNA -->
    <div class="modal" id="addUserModal">
        <div class="modal-content">
            <div class="card-header">
                <h4>Tambah Pengguna Baru</h4>
                <button type="button" class="btn-close" onclick="closeModal('addUserModal')">&times;</button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="Petugas">Petugas</option>
                        <option value="Investigator">Investigator</option>
                        <option value="Viewer">Viewer</option>
                        <option value="Administrator">Administrator</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-full">Simpan Pengguna</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT PENGGUNA -->
    <div class="modal" id="editUserModal">
        <div class="modal-content">
            <div class="card-header">
                <h4>Edit Data Pengguna</h4>
                <button type="button" class="btn-close" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="edit_nama" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="edit_username" required>
                </div>
                <div class="form-group">
                    <label>Password Baru <small class="hint-text">(Kosongkan jika tidak ingin diubah)</small></label>
                    <input type="password" name="password" id="edit_password" minlength="6" placeholder="Isi hanya jika ingin reset password">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="edit_role">
                        <option value="Administrator">Administrator</option>
                        <option value="Investigator">Investigator</option>
                        <option value="Petugas">Petugas</option>
                        <option value="Viewer">Viewer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status">
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-full">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        document.documentElement.setAttribute('data-theme', localStorage.getItem('securetrack_theme') || 'light');

        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function openEditModal(btn) {
            document.getElementById('edit_id').value       = btn.getAttribute('data-id');
            document.getElementById('edit_nama').value     = btn.getAttribute('data-nama');
            document.getElementById('edit_username').value = btn.getAttribute('data-username');
            document.getElementById('edit_role').value     = btn.getAttribute('data-role');
            document.getElementById('edit_status').value   = btn.getAttribute('data-status');
            document.getElementById('edit_password').value = '';
            openModal('editUserModal');
        }
    </script>
</body>
</html>