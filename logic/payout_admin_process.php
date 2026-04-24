<?php
session_start();
require_once '../config/auth_check.php';
checkRole(['super_admin']); 
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['payout_id'])) {
    $payout_id = (int)$_POST['payout_id'];

    // Update status penarikan menjadi selesai dan catat waktu selesainya
    $stmt = $conn->prepare("UPDATE payouts SET status_payout = 'Selesai', tanggal_selesai = NOW() WHERE id = ?");
    $stmt->bind_param("i", $payout_id);
    
    if ($stmt->execute()) {
        header("Location: ../views/super_admin/payout_manage.php?msg=success");
    } else {
        die("Terjadi kesalahan sistem.");
    }
}