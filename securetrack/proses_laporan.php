<?php
include 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode      = '#SR-' . date('Y') . '-' . rand(1000, 9999);
    $judul     = mysqli_real_escape_string($conn, $_POST['judul']);
    $lokasi    = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $kronologi = mysqli_real_escape_string($conn, $_POST['kronologi']);

    $foto_name = '';
    if (!empty($_FILES['foto']['name'])) {
        $foto_name = time() . '_' . basename($_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/foto/' . $foto_name);
    }

    $dokumen_name = '';
    if (!empty($_FILES['dokumen']['name'])) {
        $dokumen_name = time() . '_' . basename($_FILES['dokumen']['name']);
        move_uploaded_file($_FILES['dokumen']['tmp_name'], 'uploads/dokumen/' . $dokumen_name);
    }

    $tanggal_kejadian = mysqli_real_escape_string($conn, $_POST['tanggal_kejadian']);

    $query = "INSERT INTO laporan_keamanan (kode_laporan, judul, lokasi, tanggal_kejadian, kronologi, foto, dokumen, status, user_id)
          VALUES ('$kode', '$judul', '$lokasi', '$tanggal_kejadian', '$kronologi', '$foto_name', '$dokumen_name', 'Diproses', 1)";

    if (mysqli_query($conn, $query)) {
        header("Location: index.php?pesan=sukses");
        exit;
    } else {
        echo "Gagal menyimpan laporan: " . mysqli_error($conn);
    }
}
?>