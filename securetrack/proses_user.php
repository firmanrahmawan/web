<?php
include 'config/koneksi.php';
include 'config/auth.php';
require_role(['Administrator']);

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama = trim($_POST['nama_lengkap']);
    $user = trim($_POST['username']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role, status) VALUES (?, ?, ?, ?, 'Aktif')");
    mysqli_stmt_bind_param($stmt, "ssss", $nama, $user, $pass, $role);
    mysqli_stmt_execute($stmt);

} elseif ($aksi === 'update') {
    $id     = (int) $_POST['id'];
    $nama   = trim($_POST['nama_lengkap']);
    $user   = trim($_POST['username']);
    $role   = $_POST['role'];
    $status = $_POST['status'];
    $pass   = $_POST['password'] ?? '';

    $pass = $_POST['password'] ?? '';

    if ($pass !== '') {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, username = ?, password = ?, role = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssssi", $nama, $user, $hash, $role, $status, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, username = ?, role = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $user, $role, $status, $id);
    }
        mysqli_stmt_execute($stmt);

    if ($pass !== '') {
        // Jika password baru diisi, ikut update password
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, username = ?, password = ?, role = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssssi", $nama, $user, $hash, $role, $status, $id);
    } else {
        // Jika password dikosongkan, pertahankan password lama
        $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, username = ?, role = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $user, $role, $status, $id);
    }
    mysqli_stmt_execute($stmt);

    // Jika admin mengedit akunnya sendiri, langsung perbarui session
    if ($id === (int) $_SESSION['user_id']) {
        $_SESSION['nama_lengkap'] = $nama;
        $_SESSION['username']     = $user;
        $_SESSION['role']         = $role;
    }

} elseif ($aksi === 'hapus') {
    $id = (int) $_POST['id'];
    if ($id !== (int) $_SESSION['user_id']) {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
    }
}

header("Location: users.php");
exit;