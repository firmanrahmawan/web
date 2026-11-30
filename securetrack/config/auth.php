<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function require_role(array $allowed_roles) {
    require_login();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        http_response_code(403);
        echo "<script>alert('Akses ditolak! Halaman ini khusus " . implode(', ', $allowed_roles) . ".'); window.location='index.php';</script>";
        exit;
    }
}
?>