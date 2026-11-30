<?php
include 'config/koneksi.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username    = trim($_POST['username'] ?? '');
    $nama        = trim($_POST['nama_lengkap'] ?? '');
    $pass_baru   = $_POST['password_baru'] ?? '';
    $konfirmasi  = $_POST['konfirmasi_password'] ?? '';

    if (strlen($pass_baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($pass_baru !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek kecocokan Username & Nama Lengkap di database
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? AND LOWER(nama_lengkap) = LOWER(?) LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $username, $nama);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($res)) {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            $upd  = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($upd, "si", $hash, $user['id']);
            mysqli_stmt_execute($upd);

            $success = 'Password berhasil diperbarui! Silakan login dengan password baru.';
        } else {
            $error = 'Username atau Nama Lengkap tidak cocok dengan data yang terdaftar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            width: 100%;
            max-width: 400px;
            padding: 36px 32px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }
        .brand { text-align: center; margin-bottom: 24px; }
        .brand i { font-size: 40px; color: #0d9488; margin-bottom: 10px; }
        .brand h2 { margin: 0; font-size: 24px; color: #0f172a; letter-spacing: 0.5px; }
        .brand h2 span { color: #0d9488; }
        .brand small { color: #64748b; font-size: 13px; }

        .alert {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-error { background: #fee2e2; color: #b91c1c; }
        .alert-success { background: #d1fae5; color: #047857; }

        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 14px;
            outline: none;
            transition: border 0.2s;
        }
        .form-group input:focus { border-color: #0d9488; background: #fff; }

        .btn-submit {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 25px;
            background: #0d9488;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
            transition: background 0.2s;
        }
        .btn-submit:hover { background: #0f766e; }

        .back-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
        }
        .back-link a {
            color: #0d9488;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="card">
        <div class="brand">
            <i class="fa-solid fa-shield-halved"></i>
            <h2>SECURE<span>TRACK</span></h2>
            <small>Reset Password Akun</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan username terdaftar">
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Masukkan nama lengkap sesuai akun">
            </div>
            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="password_baru" required minlength="6" placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi_password" required minlength="6" placeholder="Ulangi password baru">
            </div>

            <button type="submit" class="btn-submit">Reset Password</button>
        </form>

        <div class="back-link">
            <a href="login.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Halaman Login</a>
        </div>
    </div>

</body>
</html>