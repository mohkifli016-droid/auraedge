<?php
session_start();
require_once '../config/auth_check.php';
checkRole(['mitra', 'super_admin']); 
require_once '../config/koneksi.php';

if (isset($_GET['action']) && isset($_GET['id']) && isset($_GET['unit_id'])) {
    
    $action = $_GET['action'];
    $trx_id = $_GET['id'];
    $unit_id = $_GET['unit_id'];
    $owner_id = $_SESSION['user_id'];

    if ($action == 'process') {
        // 1. Ubah status transaksi jadi 'Sedang Disewa'
        $stmt1 = $conn->prepare("UPDATE transactions SET status_trx = 'Sedang Disewa' WHERE id = ? AND owner_id = ?");
        $stmt1->bind_param("ii", $trx_id, $owner_id);
        $stmt1->execute();

        // 2. Kunci Unit PS agar tidak bisa dipesan orang lain di form
        $stmt2 = $conn->prepare("UPDATE consoles SET status_sewa = 'Disewa' WHERE unit_id = ?");
        $stmt2->bind_param("s", $unit_id);
        $stmt2->execute();

    } elseif ($action == 'complete') {
        // 1. Ubah status transaksi jadi 'Selesai' dan Pembayaran jadi 'Paid'
        $stmt1 = $conn->prepare("UPDATE transactions SET status_trx = 'Selesai', payment_status = 'Paid' WHERE id = ? AND owner_id = ?");
        $stmt1->bind_param("ii", $trx_id, $owner_id);
        $stmt1->execute();

        // 2. Buka kembali Unit PS agar bisa disewa orang lain
        $stmt2 = $conn->prepare("UPDATE consoles SET status_sewa = 'Tersedia' WHERE unit_id = ?");
        $stmt2->bind_param("s", $unit_id);
        $stmt2->execute();
    }

    // Kembalikan Mitra ke halaman orders
    header("Location: ../views/admin/orders.php?msg=success");
    exit();
} else {
    header("Location: ../views/admin/dashboard.php");
    exit();
}
?>