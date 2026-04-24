<?php
// Mulai sesi PHP untuk menyimpan status login
session_start();

// Panggil file koneksi database
// Karena posisi file ini di folder 'logic', kita naik satu tingkat ('../') untuk ke 'config'
require_once '../config/koneksi.php';

// ==============================================================================
// 1. LOGIKA LOGOUT (Menghapus Sesi)
// ==============================================================================
// Cek apakah ada parameter 'action=logout' di URL (misal: auth_process.php?action=logout)
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    // Hapus semua variabel sesi
    $_SESSION = array();
    
    // Hancurkan sesi sepenuhnya
    session_destroy();
    
    // Kembalikan ke halaman login dengan pesan sukses logout
    header("Location: ../views/auth/login.php?msg=logged_out");
    exit();
}


// ==============================================================================
// 2. LOGIKA LOGIN (Memverifikasi Kredensial)
// ==============================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Tangkap inputan dan hilangkan spasi berlebih di awal/akhir menggunakan trim()
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Validasi dasar: Pastikan tidak ada kolom yang kosong
    if (empty($username) || empty($password)) {
        header("Location: ../login.php?error=empty_fields");
        exit();
    }

    // SECURITY: Gunakan Prepared Statements (mysqli->prepare) untuk mencegah SQL INJECTION!
    // Jangan pernah memasukkan variabel langsung ke dalam string query SQL.
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    
    // Huruf "s" berarti tipe data yang di-bind adalah String
    $stmt->bind_param("s", $username);
    $stmt->execute();
    
    // Ambil hasil query
    $result = $stmt->get_result();

    // Cek apakah username ditemukan di tabel users
    if ($row = $result->fetch_assoc()) {
        
        // SECURITY: Verifikasi password menggunakan password_verify()
        // Ini akan mencocokkan password inputan dengan HASH password di database
        if (password_verify($password, $row['password'])) {
            
            // SECURITY: Mencegah serangan Session Fixation dengan membuat ID sesi baru
            session_regenerate_id(true);

            // Normalisasi role untuk menghindari error karena spasi atau huruf besar
            $user_role = strtolower(trim($row['role']));

            // Set data ke dalam Sesi PHP
            $_SESSION['user_id']  = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $user_role;

            // ROUTING: Arahkan pengguna berdasarkan Role (Hak Akses) mereka
            if ($user_role == 'super_admin') {
                header("Location: ../views/super_admin/reports.php");
                exit();
                
            // PERBAIKAN UTAMA: Tambahkan 'mitra' sebagai role yang sah untuk masuk dashboard
            } else if ($user_role == 'mitra' || $user_role == 'admin') {
                header("Location: ../views/admin/dashboard.php");
                exit();
                
            } else {
                // Jika entah bagaimana role lain mencoba login ke dashboard staf
                header("Location: ../index.php");
                exit();
            }

        } else {
            // Password Salah
            header("Location: ../login.php?error=wrong_password");
            exit();
        }
    } else {
        // Username tidak ditemukan
        header("Location: ../login.php?error=user_not_found");
        exit();
    }

    // Tutup statement
    $stmt->close();
} else {
    // Jika ada yang mencoba mengakses file ini langsung dari URL tanpa POST
    header("Location: ../login.php");
    exit();
}
?>