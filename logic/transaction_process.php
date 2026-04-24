<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/auth_check.php';
checkRole(['admin', 'super_admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $id = (int)$_POST['id'];
    $payment_status = $_POST['payment_status'];
    $status_trx = $_POST['status_trx'];
    $ktp_dititipkan = isset($_POST['ktp_dititipkan']) ? 1 : 0;
    $segel_fisik = $_POST['segel_fisik'];

    // 1. Ambil data transaksi lama untuk tahu Unit ID-nya
    $old_data = $conn->query("SELECT unit_id FROM transactions WHERE id = $id")->fetch_assoc();
    $unit_id = $old_data['unit_id'];

    // 2. Logika File Upload (Jika ada file baru yang diunggah)
    $ktp_filename = "";
    if (isset($_FILES['ktp_image']) && $_FILES['ktp_image']['error'] == 0) {
        $target_dir = "../uploads/ktp/";
        
        // Verifikasi MIME Type Ketat
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $_FILES['ktp_image']['tmp_name']);
        
        if (in_array($mime_type, ['image/jpeg', 'image/png'])) {
            $ext = pathinfo($_FILES['ktp_image']['name'], PATHINFO_EXTENSION);
            $ktp_filename = "KTP_" . uniqid() . "." . $ext;
            move_uploaded_file($_FILES['ktp_image']['tmp_name'], $target_dir . $ktp_filename);
            
            // Update nama file KTP di database
            $conn->query("UPDATE transactions SET ktp_image = '$ktp_filename' WHERE id = $id");
        }
    }

    // 3. Update Data Transaksi
    $stmt = $conn->prepare("UPDATE transactions SET 
                            payment_status = ?, 
                            status_trx = ?, 
                            ktp_dititipkan = ?, 
                            segel_fisik = ? 
                            WHERE id = ?");
    $stmt->bind_param("ssisi", $payment_status, $status_trx, $ktp_dititipkan, $segel_fisik, $id);
    $stmt->execute();

    // 4. LOGIKA OTOMATISASI STATUS UNIT (Inventory Sync)
    // Jika status Sewa menjadi 'Sedang Sewa', maka status unit di tabel consoles jadi 'Disewa'
    if ($status_trx == 'Sedang Sewa') {
        $conn->query("UPDATE consoles SET status_sewa = 'Disewa' WHERE unit_id = '$unit_id'");
    } 
    // Jika status Sewa menjadi 'Selesai', maka status unit di tabel consoles kembali 'Tersedia'
    elseif ($status_trx == 'Selesai') {
        $conn->query("UPDATE consoles SET status_sewa = 'Tersedia' WHERE unit_id = '$unit_id'");
    }

    header("Location: ../views/admin/transaction_detail.php?id=$id&msg=success");
    exit();
}