<?php
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['trx_id'])) {
    
    $trx_id = (int)$_POST['trx_id'];
    $unit_id = $_POST['unit_id'];
    $rating = (int)$_POST['rating'];
    $ulasan = htmlspecialchars(trim($_POST['ulasan']));

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO reviews (trx_id, unit_id, rating, ulasan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isis", $trx_id, $unit_id, $rating, $ulasan);
    
    if ($stmt->execute()) {
        // Kembalikan ke halaman portal dengan ID tersebut
        header("Location: ../views/user/lacak.php?id=" . $trx_id . "&msg=reviewed");
        exit();
    } else {
        die("Gagal menyimpan ulasan.");
    }
    $stmt->close();
} else {
    header("Location: ../views/user/lacak.php");
    exit();
}
?>