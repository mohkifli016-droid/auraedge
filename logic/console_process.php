<?php
// 1. Panggil Session & Middleware Keamanan
session_start();
require_once '../config/auth_check.php';

// PERBAIKAN 1: Izinkan 'mitra' (bukan 'admin' lama)
checkRole(['mitra', 'super_admin']);

// 2. Panggil Koneksi Database
require_once '../config/koneksi.php';

// ==============================================================================
// BLOK 1: LOGIKA DELETE (HAPUS DATA via GET)
// ==============================================================================
// Sesuaikan dengan parameter dari tombol HTML: action=delete&unit_id=PS4-01
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['unit_id'])) {
    
    $unit_id = $_GET['unit_id'];
    $owner_id = $_SESSION['user_id']; // Ambil ID yang sedang login

    // PERBAIKAN 2: SECURITY! Pastikan yang dihapus HANYA milik Mitra itu sendiri
    $stmt = $conn->prepare("DELETE FROM consoles WHERE unit_id = ? AND owner_id = ?");
    $stmt->bind_param("si", $unit_id, $owner_id); // "s" = string (unit_id), "i" = integer (owner_id)
    
    if ($stmt->execute()) {
        header("Location: ../views/admin/consoles.php?msg=deleted");
    } else {
        header("Location: ../views/admin/consoles.php?error=delete_failed");
    }
    
    $stmt->close();
    exit();
}


// ==============================================================================
// BLOK 2: LOGIKA CREATE & UPDATE (TAMBAH & EDIT DATA via POST)
// ==============================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $action = $_POST['action'] ?? '';
    
    // SECURITY: Bersihkan inputan user dari XSS
    $unit_id     = htmlspecialchars(trim($_POST['unit_id']));
    $model       = htmlspecialchars(trim($_POST['model']));
    $list_game   = htmlspecialchars(trim($_POST['list_game']));
    
    // PERBAIKAN 3: Karena di form awal tidak ada input status, kita SET DEFAULT ke 'Tersedia'
    $status_sewa = isset($_POST['status_sewa']) ? htmlspecialchars(trim($_POST['status_sewa'])) : 'Tersedia';

    if ($action == 'add') {
        // AMBIL ID MITRA DARI SESI
        $owner_id = $_SESSION['user_id']; 

        // 1. Cek apakah Unit ID sudah dipakai 
        $check_stmt = $conn->prepare("SELECT unit_id FROM consoles WHERE unit_id = ?");
        $check_stmt->bind_param("s", $unit_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            header("Location: ../views/admin/consoles.php?error=duplicate_id");
            exit();
        }
        $check_stmt->close();

        // 2. Lakukan INSERT data baru beserta owner_id
        $stmt = $conn->prepare("INSERT INTO consoles (unit_id, model, status_sewa, list_game, owner_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $unit_id, $model, $status_sewa, $list_game, $owner_id);
        
        if ($stmt->execute()) {
            header("Location: ../views/admin/consoles.php?msg=added");
        } else {
            header("Location: ../views/admin/consoles.php?error=add_failed");
        }
        $stmt->close();
        exit();
        
    } elseif ($action == 'edit') {
        // Logika UPDATE data yang sudah ada berdasarkan Unit ID
        $owner_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("UPDATE consoles SET model = ?, status_sewa = ?, list_game = ? WHERE unit_id = ? AND owner_id = ?");
        $stmt->bind_param("ssssi", $model, $status_sewa, $list_game, $unit_id, $owner_id);
        
        if ($stmt->execute()) {
            header("Location: ../views/admin/consoles.php?msg=updated");
        } else {
            header("Location: ../views/admin/consoles.php?error=update_failed");
        }
        $stmt->close();
        exit();
    }
} else {
    // Jika file ini diakses langsung tanpa POST/GET yang valid
    header("Location: ../views/admin/consoles.php");
    exit();
}
?>