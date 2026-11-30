<?php
session_start();
include 'config/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap, username, password, role, status FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        if ($user['status'] !== 'Aktif') {
            $error = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.';
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['role']         = $user['role'];

            header("Location: index.php");
            exit;
        } else {
            $error = 'Password yang Anda masukkan salah.';
        }
    } else {
        $error = 'Username tidak ditemukan.';
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SECURETRACK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg-body: #f1f5f9;
            --bg-card: #ffffff;
            --bg-input: #f8fafc;
            --bg-input-focus: #ffffff;
            --text-main: #0f172a;
            --text-label: #1e293b;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --card-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            --accent: #0d9488;
            --accent-hover: #0f766e;
            --alert-bg: #fee2e2;
            --alert-text: #b91c1c;
        }

        [data-theme="dark"] {
            --bg-body: #0b1120;
            --bg-card: #131c31;
            --bg-input: #1e293b;
            --bg-input-focus: #0f172a;
            --text-main: #f8fafc;
            --text-label: #e2e8f0;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            --accent: #14b8a6;
            --accent-hover: #0d9488;
            --alert-bg: rgba(239, 68, 68, 0.15);
            --alert-text: #fca5a5;
        }

        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-body);
            color: var(--text-main);
            padding: 20px;
            transition: background 0.3s, color 0.3s;
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--bg-card);
            color: var(--text-main);
            border: 1px solid var(--border-color);
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: var(--card-shadow);
            transition: background 0.2s, border-color 0.2s;
        }
        .theme-toggle:hover { border-color: var(--accent); }

        .login-card {
            background: var(--bg-card);
            width: 100%;
            max-width: 390px;
            padding: 36px 32px;
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            transition: background 0.3s, border-color 0.3s;
        }

        .brand {
            text-align: center;
            margin-bottom: 26px;
        }
        .brand i {
            font-size: 42px;
            color: var(--accent);
            margin-bottom: 10px;
        }
        .brand h2 {
            margin: 0;
            font-size: 24px;
            color: var(--text-main);
            letter-spacing: 0.5px;
        }
        .brand h2 span { color: var(--accent); }
        .brand small { color: var(--text-muted); font-size: 13px; }

        .alert-error {
            background: var(--alert-bg);
            color: var(--alert-text);
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-label);
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--bg-input);
            color: var(--text-main);
            font-size: 14px;
            outline: none;
            transition: border 0.2s, background 0.2s;
        }
        .form-group input:focus {
            border-color: var(--accent);
            background: var(--bg-input-focus);
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 25px;
            background: var(--accent);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
            transition: background 0.2s;
        }
        .btn-login:hover { background: var(--accent-hover); }

        .forgot-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
        }
        .forgot-link a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }
        .forgot-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <button type="button" class="theme-toggle" onclick="toggleTheme()" id="themeBtn">
        <i class="fa-solid fa-moon"></i> Dark Mode
    </button>

    <div class="login-card">
        <div class="brand">
            <i class="fa-solid fa-shield-halved"></i>
            <h2>SECURE<span>TRACK</span></h2>
            <small>Masuk ke Security Report System</small>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required autofocus placeholder="Masukkan username">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>

            <button type="submit" class="btn-login">Masuk</button>
        </form>

        <div class="forgot-link">
            <a href="lupa_password.php">Lupa Password?</a>
        </div>
    </div>

    <script>
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('securetrack_theme', theme);
            const btn = document.getElementById('themeBtn');
            btn.innerHTML = theme === 'dark'
                ? '<i class="fa-solid fa-sun"></i> Light Mode'
                : '<i class="fa-solid fa-moon"></i> Dark Mode';
        }

        function toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        }

        applyTheme(localStorage.getItem('securetrack_theme') || 'light');
    </script>

</body>
</html>