<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkRole($allowed_roles) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /auraedge/login.php");
        exit();
    }

    $user_role = $_SESSION['role'];
    if (!in_array($user_role, $allowed_roles)) {
        die("Akses Ditolak: Anda tidak memiliki izin ke halaman ini.");
    }
}
?>