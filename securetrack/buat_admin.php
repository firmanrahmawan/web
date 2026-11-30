<?php
include 'config/koneksi.php';

$nama = 'Firman Rahmawan';
$user = 'firmanrahmawan';
$pass = password_hash('administrator', PASSWORD_DEFAULT);
$role = 'Administrator';

// Hapus dulu kalau sebelumnya sempat ada error duplikat
mysqli_query($conn, "DELETE FROM users WHERE username = 'firmanrahmawan'");

$stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role, status) VALUES (?, ?, ?, ?, 'Aktif')");
mysqli_stmt_bind_param($stmt, "ssss", $nama, $user, $pass, $role);

if (mysqli_stmt_execute($stmt)) {
    echo "Berhasil! Akun <b>firmanrahmawan</b> (password: <b>administrator</b>) sudah masuk database. <a href='login.php'>Klik di sini untuk Login</a>";
} else {
    echo "Gagal: " . mysqli_error($conn);
}
?>