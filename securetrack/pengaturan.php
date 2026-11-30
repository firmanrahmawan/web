<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_login();

$page    = basename($_SERVER['PHP_SELF']);
$success = '';
$error   = '';

// Simpan Pengaturan Umum Sistem
if (isset($_POST['simpan_pengaturan'])) {
    $_SESSION['app_name']       = trim($_POST['app_name'] ?? 'SECURETRACK');
    $_SESSION['default_theme']  = $_POST['default_theme'] ?? 'light';
    $_SESSION['notif_keamanan'] = isset($_POST['notif_keamanan']) ? 1 : 0;
    $success = 'Pengaturan umum sistem berhasil disimpan.';
}

// Proses Ganti Password Akun
if (isset($_POST['ubah_password'])) {
    $pass_lama  = $_POST['password_lama'] ?? '';
    $pass_baru  = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (strlen($pass_baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($pass_baru !== $konfirmasi) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } else {
        $uid  = (int) $_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);

        if ($user && password_verify($pass_lama, $user['password'])) {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            $upd  = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "si", $hash, $uid);
            mysqli_stmt_execute($upd);
            $success = 'Password akun berhasil diperbarui.';
        } else {
            $error = 'Password lama yang Anda masukkan salah.';
        }
    }
}

$app_name      = $_SESSION['app_name'] ?? 'SECURETRACK';
$default_theme = $_SESSION['default_theme'] ?? 'light';
$notif_aktif   = $_SESSION['notif_keamanan'] ?? 1;
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 20px;
        }
        .card-title {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 15.5px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }
        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            margin: 14px 0 18px;
            cursor: pointer;
        }
        .checkbox-row input {
            width: 16px;
            height: 16px;
            accent-color: #0d9488;
        }
        .btn-full {
            width: 100%;
            justify-content: center;
            padding: 11px;
        }
        .btn-blue {
            background: #2563eb;
        }
        .btn-blue:hover {
            background: #1d4ed8;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.35);
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        .theme-btn {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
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

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <header class="topbar">
            <h2>Pengaturan Sistem & Akun</h2>
            <button type="button" class="theme-btn" onclick="toggleTheme()" id="themeToggle">
                <i class="fa-solid fa-moon"></i> Dark Mode
            </button>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Pengaturan Umum Sistem -->
            <div class="card">
                <h4 class="card-title">
                    <i class="fa-solid fa-sliders" style="color:#14b8a6;"></i> Pengaturan Umum Sistem
                </h4>
                <form method="POST">
                    <div class="form-group">
                        <label>Nama Sistem / Aplikasi</label>
                        <input type="text" name="app_name" value="<?= htmlspecialchars($app_name) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Tema Default Sistem</label>
                        <select name="default_theme" id="selectDefaultTheme">
                            <option value="light" <?= $default_theme === 'light' ? 'selected' : '' ?>>Light Mode (Terang)</option>
                            <option value="dark" <?= $default_theme === 'dark' ? 'selected' : '' ?>>Dark Mode (Gelap)</option>
                        </select>
                    </div>

                    <label class="checkbox-row">
                        <input type="checkbox" name="notif_keamanan" <?= $notif_aktif ? 'checked' : '' ?>>
                        <span>Aktifkan notifikasi peringatan keamanan</span>
                    </label>

                    <button type="submit" name="simpan_pengaturan" class="btn-primary btn-full">
                        Simpan Pengaturan
                    </button>
                </form>
            </div>

            <!-- Keamanan Akun (Ganti Password) -->
            <div class="card">
                <h4 class="card-title">
                    <i class="fa-solid fa-key" style="color:#f59e0b;"></i> Keamanan Akun (Ganti Password)
                </h4>
                <form method="POST">
                    <div class="form-group">
                        <label>Username Anda</label>
                        <input type="text" value="<?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)" readonly>
                    </div>

                    <div class="form-group">
                        <label>Password Lama</label>
                        <input type="password" name="password_lama" required placeholder="Masukkan password saat ini">
                    </div>

                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="password_baru" required minlength="6" placeholder="Minimal 6 karakter">
                    </div>

                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password" required minlength="6" placeholder="Ulangi password baru">
                    </div>

                    <button type="submit" name="ubah_password" class="btn-primary btn-blue btn-full">
                        Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('securetrack_theme', theme);
            const btn = document.getElementById('themeToggle');
            if (btn) {
                btn.innerHTML = theme === 'dark'
                    ? '<i class="fa-solid fa-sun"></i> Light Mode'
                    : '<i class="fa-solid fa-moon"></i> Dark Mode';
            }
        }

        function toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        }

        <?php if (isset($_POST['simpan_pengaturan'])): ?>
            applyTheme('<?= $default_theme === 'dark' ? 'dark' : 'light' ?>');
        <?php else: ?>
            applyTheme(localStorage.getItem('securetrack_theme') || 'light');
        <?php endif; ?>
    </script>
</body>
</html>